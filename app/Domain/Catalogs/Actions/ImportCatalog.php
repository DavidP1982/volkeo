<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Enums\CatalogImportType;
use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Imports\CatalogImportFailed;
use App\Domain\Catalogs\Imports\CatalogImportResult;
use App\Domain\Catalogs\Imports\CatalogSheet;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Truck;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * Importa materiales, transportistas, choferes o camiones desde Excel (CAT-08).
 *
 * Es todo o nada: primero lee y valida todas las filas, y solo si ninguna
 * tiene errores guarda en una transacción. Así el usuario corrige el archivo
 * y lo vuelve a subir sin duplicar registros.
 *
 * Cada fila se busca por su llave (nombre, o número económico en camiones)
 * sin distinguir mayúsculas: si ya existe se actualiza y las celdas vacías
 * dejan el valor guardado; si no, se crea. Cada alta o cambio pasa por la
 * misma Action que la pantalla, así que queda en la bitácora igual.
 *
 * La cuenta bancaria del transportista no se importa: solo se captura en
 * pantalla, por quien ve los pagos.
 */
final readonly class ImportCatalog
{
    /** Renglones de datos permitidos por archivo. */
    public const int MAX_ROWS = 1000;

    /** Errores que se reportan como máximo, para no saturar la pantalla. */
    public const int MAX_ERRORS = 100;

    public function __construct(
        private AuditLogger $audit,
        private SaveMaterial $saveMaterial,
        private SaveCarrier $saveCarrier,
        private SaveDriver $saveDriver,
        private SaveTruck $saveTruck,
    ) {}

    /**
     * @param  User  $actor  Quien importa; ya se revisó que puede dar de alta en el catálogo.
     * @param  CatalogImportType  $type  Catálogo a importar.
     * @param  UploadedFile  $file  Archivo .xlsx ya validado por el Form Request.
     *
     * @throws CatalogImportFailed Si el archivo o alguna fila tiene errores; no se guarda nada.
     */
    public function handle(User $actor, CatalogImportType $type, UploadedFile $file): CatalogImportResult
    {
        $rows = $this->read($type, $file);
        $plan = $this->plan($type, $rows);

        $result = DB::transaction(function () use ($actor, $type, $plan): CatalogImportResult {
            $created = 0;
            $updated = 0;
            $unchanged = 0;

            foreach ($plan as ['model' => $model, 'data' => $data]) {
                if ($model !== null && ! (clone $model)->fill($data)->isDirty()) {
                    $unchanged++;

                    continue;
                }

                $this->save($actor, $type, $data, $model);
                $model === null ? $created++ : $updated++;
            }

            return new CatalogImportResult($created, $updated, $unchanged);
        });

        $this->audit->record(
            event: 'catalog_imported',
            description: 'Importó '.mb_strtolower($type->label()).' desde Excel: '.$result->summary(),
            causer: $actor,
            properties: [
                'catalog' => $type->value,
                'created' => $result->created,
                'updated' => $result->updated,
                'unchanged' => $result->unchanged,
            ],
            log: AuditLogger::CATALOGS,
        );

        return $result;
    }

    /**
     * Lee la primera hoja y la convierte en filas con los campos del catálogo.
     *
     * @return list<array{row: int, data: array<string, string|null>}>
     *
     * @throws CatalogImportFailed
     */
    private function read(CatalogImportType $type, UploadedFile $file): array
    {
        try {
            $sheets = Excel::toArray(new CatalogSheet(self::MAX_ROWS), $file, null, ExcelFormat::XLSX);
        } catch (Throwable) {
            throw CatalogImportFailed::file('No se pudo leer el archivo. Sube un archivo .xlsx hecho a partir de la plantilla.');
        }

        /** @var list<list<mixed>> $sheet */
        $sheet = array_values($sheets[0] ?? []);
        $header = array_shift($sheet) ?? [];

        $positions = [];
        foreach ($header as $index => $cell) {
            $slug = Str::slug($this->cell($cell) ?? '', '_');
            if ($slug !== '' && ! isset($positions[$slug])) {
                $positions[$slug] = $index;
            }
        }

        $fields = [];
        $missing = [];
        foreach ($type->columns() as $label => [$field, $required]) {
            $slug = Str::slug($label, '_');
            if (isset($positions[$slug])) {
                $fields[$field] = $positions[$slug];
            } elseif ($required) {
                $missing[] = $label;
            }
        }

        if ($missing !== []) {
            throw CatalogImportFailed::file('Faltan columnas en el encabezado: '.implode(', ', $missing).'. Descarga la plantilla para ver el formato.');
        }

        $rows = [];
        foreach ($sheet as $offset => $cells) {
            $data = [];
            foreach ($fields as $field => $index) {
                $data[$field] = $this->cell($cells[$index] ?? null);
            }

            if (array_filter($data, fn (?string $value): bool => $value !== null) !== []) {
                $rows[] = ['row' => $offset + 2, 'data' => $data];
            }
        }

        if ($rows === []) {
            throw CatalogImportFailed::file('El archivo no tiene renglones con datos.');
        }

        if (count($rows) > self::MAX_ROWS) {
            throw CatalogImportFailed::file('El archivo tiene más de '.number_format(self::MAX_ROWS).' renglones. Divídelo en varios archivos.');
        }

        return $rows;
    }

    /**
     * Valida cada fila y decide si crea o actualiza. No guarda nada.
     *
     * @param  list<array{row: int, data: array<string, string|null>}>  $rows
     * @return list<array{model: Model|null, data: array<string, mixed>}>
     *
     * @throws CatalogImportFailed Con todos los errores encontrados.
     */
    private function plan(CatalogImportType $type, array $rows): array
    {
        $keyField = array_values($type->columns())[0][0];
        $existing = $this->existing($type, $keyField);
        $carriers = $this->lookup(Carrier::class);
        $materials = $this->lookup(Material::class);
        $labels = $this->labels($type);

        // Placas y tags ya usados por camiones del cliente: id del dueño.
        $owners = $type === CatalogImportType::Trucks
            ? ['plate' => $this->owners('plate'), 'tag' => $this->owners('tag')]
            : ['plate' => [], 'tag' => []];

        $plan = [];
        $errors = [];
        $seenKeys = [];
        $seenUnique = ['plate' => [], 'tag' => []];

        foreach ($rows as ['row' => $row, 'data' => $data]) {
            $data = $this->normalize($type, $data);
            $rowErrors = [];
            $key = mb_strtolower((string) $data[$keyField]);
            $model = $key === '' ? null : ($existing[$key] ?? null);
            $creating = $model === null;

            if ($key !== '') {
                if (isset($seenKeys[$key])) {
                    $rowErrors[] = $labels[$keyField].' se repite en la fila '.$seenKeys[$key].'.';
                }
                $seenKeys[$key] ??= $row;
            }

            foreach (['carrier' => [$carriers, 'el transportista'], 'material' => [$materials, 'el material']] as $field => [$names, $what]) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }
                $name = $data[$field];
                unset($data[$field]);
                if ($name === null) {
                    continue;
                }
                $id = $names[mb_strtolower($name)] ?? null;
                if ($id === null) {
                    $rowErrors[] = 'No existe '.$what.' "'.$name.'". Dalo de alta primero o revisa cómo está escrito.';
                } else {
                    $data[$field.'_id'] = $id;
                }
            }

            if ($type === CatalogImportType::Trucks) {
                $ownId = $model?->getKey();
                foreach (['plate' => 'La placa', 'tag' => 'El tag'] as $field => $what) {
                    $value = $data[$field] ?? null;
                    if (! is_string($value)) {
                        continue;
                    }
                    $owner = $owners[$field][$value] ?? null;
                    if ($owner !== null && $owner !== $ownId) {
                        $rowErrors[] = $what.' '.$value.' ya es de otro camión.';
                    } elseif (isset($seenUnique[$field][$value])) {
                        $rowErrors[] = $what.' '.$value.' se repite en la fila '.$seenUnique[$field][$value].'.';
                    }
                    $seenUnique[$field][$value] ??= $row;
                }
            }

            if (! $creating) {
                $data = array_filter($data, fn (mixed $value): bool => $value !== null);
            } else {
                $data['is_active'] ??= true;
            }

            $validator = Validator::make($data, $this->rules($type, $creating), [], $labels);
            $rowErrors = [...$rowErrors, ...$validator->errors()->all()];

            if ($rowErrors !== []) {
                foreach ($rowErrors as $message) {
                    $errors[] = ['row' => $row, 'message' => $message];
                }

                continue;
            }

            // Al actualizar, la llave ya coincide (sin distinguir mayúsculas):
            // se conserva como está escrita en el sistema.
            if (! $creating) {
                unset($data[$keyField]);
            }

            $plan[] = ['model' => $model, 'data' => $data];
        }

        if ($errors !== []) {
            throw new CatalogImportFailed(array_slice($errors, 0, self::MAX_ERRORS));
        }

        return $plan;
    }

    /**
     * Limpia los valores como lo hacen los formularios de cada catálogo.
     *
     * @param  array<string, string|null>  $data
     * @return array<string, mixed>
     */
    private function normalize(CatalogImportType $type, array $data): array
    {
        $compact = fn (?string $value): ?string => $value === null ? null : strtoupper((string) preg_replace('/[\s\-]+/', '', $value));

        $active = array_key_exists('is_active', $data) ? ['is_active' => $this->boolean($data['is_active'])] : [];

        $normalized = match ($type) {
            CatalogImportType::Materials => [...$data, 'unit' => $this->unit($data['unit'] ?? null)],
            CatalogImportType::Carriers => [...$data, 'rfc' => isset($data['rfc']) ? strtoupper($data['rfc']) : null],
            CatalogImportType::Drivers => $data,
            CatalogImportType::Trucks => [
                ...$data,
                'economic_number' => isset($data['economic_number']) ? strtoupper($data['economic_number']) : null,
                'plate' => $compact($data['plate'] ?? null),
                'tag' => $compact($data['tag'] ?? null),
            ],
        };

        return [...$normalized, ...$active];
    }

    /**
     * Reglas de una fila; las mismas que en el formulario del catálogo.
     *
     * Al actualizar, los campos obligatorios pueden faltar (celda vacía = sin
     * cambio). La unicidad de llaves, placas y tags se revisa en plan().
     *
     * @return array<string, list<mixed>>
     */
    private function rules(CatalogImportType $type, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';
        $phone = ['nullable', 'string', 'regex:/^\+?\d{10,13}$/'];

        return match ($type) {
            CatalogImportType::Materials => [
                'name' => ['required', 'string', 'max:160'],
                'unit' => [$required, Rule::enum(MaterialUnit::class)],
                'density' => ['nullable', 'decimal:0,3', 'gt:0', 'max:10'],
                'is_active' => ['boolean'],
            ],
            CatalogImportType::Carriers => [
                'name' => ['required', 'string', 'max:160'],
                'legal_name' => ['nullable', 'string', 'max:200'],
                'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/'],
                'contact_name' => ['nullable', 'string', 'max:160'],
                'phone' => $phone,
                'email' => ['nullable', 'email', 'max:255'],
                'is_active' => ['boolean'],
            ],
            CatalogImportType::Drivers => [
                'name' => ['required', 'string', 'max:160'],
                'carrier_id' => ['nullable', 'integer'],
                'license_number' => ['nullable', 'string', 'max:30'],
                'phone' => $phone,
                'is_active' => ['boolean'],
            ],
            CatalogImportType::Trucks => [
                'economic_number' => ['required', 'string', 'max:30'],
                'plate' => [$required, 'string', 'regex:/^[A-Z0-9]{5,10}$/'],
                'capacity' => [$required, 'decimal:0,2', 'gt:0', 'max:200'],
                'capacity_adjustment' => ['nullable', 'decimal:0,2', 'min:-50', 'max:50'],
                'tag' => ['nullable', 'string', 'regex:/^[A-Z0-9]{4,40}$/'],
                'carrier_id' => ['nullable', 'integer'],
                'material_id' => ['nullable', 'integer'],
                'is_active' => ['boolean'],
            ],
        };
    }

    /**
     * Nombre de cada campo para los mensajes de error: el encabezado de su columna.
     *
     * @return array<string, string>
     */
    private function labels(CatalogImportType $type): array
    {
        $labels = [];
        foreach ($type->columns() as $label => [$field]) {
            $labels[$field] = $label;
        }

        return $labels;
    }

    /**
     * Registros existentes del cliente activo, por su llave en minúsculas.
     *
     * @return array<string, Model>
     */
    private function existing(CatalogImportType $type, string $keyField): array
    {
        $map = [];
        foreach ($type->modelClass()::query()->get() as $model) {
            $map[mb_strtolower((string) $model->getAttribute($keyField))] ??= $model;
        }

        return $map;
    }

    /**
     * Ids de transportistas o materiales del cliente activo por nombre en minúsculas.
     *
     * @param  class-string<Carrier|Material>  $class
     * @return array<string, int>
     */
    private function lookup(string $class): array
    {
        $map = [];
        foreach ($class::query()->get(['id', 'name']) as $model) {
            $map[mb_strtolower($model->name)] ??= $model->id;
        }

        return $map;
    }

    /**
     * Camión dueño de cada placa o tag, para no repetirlos.
     *
     * @return array<string, int>
     */
    private function owners(string $column): array
    {
        $map = [];
        foreach (Truck::query()->whereNotNull($column)->get(['id', $column]) as $truck) {
            $map[(string) $truck->getAttribute($column)] = $truck->id;
        }

        return $map;
    }

    /**
     * Guarda una fila con la Action del catálogo (alta o cambio y bitácora).
     *
     * @param  array<string, mixed>  $data
     */
    private function save(User $actor, CatalogImportType $type, array $data, ?Model $model): void
    {
        match ($type) {
            CatalogImportType::Materials => $this->saveMaterial->handle($actor, $data, $model instanceof Material ? $model : null),
            CatalogImportType::Carriers => $this->saveCarrier->handle($actor, $data, $model instanceof Carrier ? $model : null),
            CatalogImportType::Drivers => $this->saveDriver->handle($actor, $data, $model instanceof Driver ? $model : null),
            CatalogImportType::Trucks => $this->saveTruck->handle($actor, $data, null, $model instanceof Truck ? $model : null),
        };
    }

    /**
     * Texto de una celda: recortado, nulo si está vacía. Los enteros que
     * Excel guarda como 14.0 se leen como "14".
     */
    private function cell(mixed $value): ?string
    {
        if (is_float($value) && floor($value) === $value && abs($value) < 1e15) {
            $value = (int) $value;
        }

        if (is_bool($value)) {
            return $value ? 'sí' : 'no';
        }

        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * Sí/No en las formas comunes; lo demás se deja para que la regla lo rechace.
     */
    private function boolean(?string $value): bool|string|null
    {
        if ($value === null) {
            return null;
        }

        return match (mb_strtolower($value)) {
            'sí', 'si', 's', '1', 'true', 'verdadero', 'x', 'activo' => true,
            'no', 'n', '0', 'false', 'falso', 'inactivo' => false,
            default => $value,
        };
    }

    /**
     * Unidad en las formas comunes ("m³", "toneladas"); lo demás se deja para que la regla lo rechace.
     */
    private function unit(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match (str_replace(['³', ' ', '.'], ['3', '', ''], mb_strtolower($value))) {
            'm3', 'metroscubicos', 'metroscúbicos', 'metro', 'metros' => MaterialUnit::CubicMeters->value,
            't', 'ton', 'tons', 'tonelada', 'toneladas' => MaterialUnit::Tonnes->value,
            default => $value,
        };
    }
}
