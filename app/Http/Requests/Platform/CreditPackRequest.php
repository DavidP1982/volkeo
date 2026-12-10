<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Billing\Models\CreditPack;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta o cambio de un paquete de créditos (MAS-02). El precio de Stripe se
 * fija al crear; el importe debe ser igual al de Stripe porque con él se
 * revisa cada compra.
 */
final class CreditPackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('platform.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pack = $this->route('pack');
        $creating = ! $pack instanceof CreditPack;

        return [
            'name' => ['required', 'string', 'max:100'],
            'stripe_price_id' => $creating
                ? ['required', 'string', 'starts_with:price_', 'max:255', Rule::unique(CreditPack::class, 'stripe_price_id')]
                : ['prohibited'],
            'price' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'currency' => ['required', Rule::in(['mxn'])],
            'credits' => ['required', 'integer', 'min:1', 'max:10000000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'el nombre',
            'stripe_price_id' => 'el precio de Stripe',
            'price' => 'el precio',
            'credits' => 'los créditos',
        ];
    }

    /**
     * Datos listos para guardar.
     *
     * @return array<string, mixed>
     */
    public function catalogData(): array
    {
        return [...$this->safe()->except('is_active'), 'is_active' => $this->boolean('is_active')];
    }
}
