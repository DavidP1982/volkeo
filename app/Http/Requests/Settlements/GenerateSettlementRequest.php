<?php

declare(strict_types=1);

namespace App\Http\Requests\Settlements;

use App\Domain\Settlements\Models\Settlement;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * Datos para generar un corte (COR-02): a quién y qué periodo.
 */
final class GenerateSettlementRequest extends FormRequest
{
    /** Periodo más largo que se acepta, en días. */
    public const int MAX_DAYS = 93;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', Settlement::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payee' => ['required', 'in:carrier,driver'],
            'carrier_id' => ['exclude_unless:payee,carrier', 'required', 'integer', $this->existsInTenant('carriers')],
            'driver_id' => ['exclude_unless:payee,driver', 'required', 'integer', $this->existsInTenant('drivers')],
            'period_from' => ['required', 'date_format:Y-m-d'],
            'period_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_from'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Limita el largo del periodo para que un corte sea revisable.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['period_from', 'period_to'])) {
                return;
            }

            $from = $this->date('period_from', 'Y-m-d');
            $to = $this->date('period_to', 'Y-m-d');

            if ($from !== null && $to !== null && $from->diffInDays($to) >= self::MAX_DAYS) {
                $validator->errors()->add('period_to', 'El periodo no puede pasar de '.self::MAX_DAYS.' días.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'payee' => 'a quién se le paga',
            'carrier_id' => 'el transportista',
            'driver_id' => 'el chofer',
            'period_from' => 'la fecha inicial',
            'period_to' => 'la fecha final',
            'notes' => 'las notas',
        ];
    }

    private function existsInTenant(string $table): Exists
    {
        return (new Exists($table, 'id'))->where('tenant_id', (int) app(TenantContext::class)->id());
    }
}
