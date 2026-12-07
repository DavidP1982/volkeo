<?php

declare(strict_types=1);

namespace App\Http\Requests\Settlements;

use App\Domain\Settlements\Models\Settlement;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Descuento a un corte en borrador (COR-02).
 */
final class SettlementDeductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $settlement = $this->route('settlement');
        $user = $this->user();

        return $settlement instanceof Settlement && $user !== null && $user->can('update', $settlement);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'concept' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:99999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['concept' => 'el concepto', 'amount' => 'el monto'];
    }
}
