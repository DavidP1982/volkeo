<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Enums\CatalogImportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Subida de un archivo de Excel para importar un catálogo (CAT-08).
 *
 * Solo .xlsx de hasta 2 MB, validado por contenido (un .xlsx es un ZIP, y
 * algunas versiones de libmagic lo reportan así). Si no es una hoja de
 * cálculo real, la lectura en ImportCatalog lo rechaza. El archivo no se
 * guarda: se lee del temporal de la subida.
 */
final class CatalogImportRequest extends FormRequest
{
    /**
     * Solo quien puede dar de alta en ese catálogo.
     */
    public function authorize(): bool
    {
        $type = CatalogImportType::tryFrom($this->string('type')->toString());
        $user = $this->user();

        return $user !== null && ($type === null || $user->can('create', $type->modelClass()));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(CatalogImportType::class)],
            'file' => [
                'required',
                'file',
                'max:2048',
                'extensions:xlsx',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['type' => 'el catálogo', 'file' => 'el archivo'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.extensions' => 'El archivo debe ser de Excel (.xlsx).',
            'file.mimetypes' => 'El archivo debe ser de Excel (.xlsx).',
        ];
    }

    public function catalogType(): CatalogImportType
    {
        return CatalogImportType::from($this->string('type')->toString());
    }

    public function spreadsheet(): UploadedFile
    {
        $file = $this->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        return $file;
    }
}
