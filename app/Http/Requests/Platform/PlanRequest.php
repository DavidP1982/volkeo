<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Billing\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta o cambio de un plan (MAS-02). El precio de Stripe se fija al crear:
 * cambiarlo dejaría suscripciones sin plan en el catálogo.
 */
final class PlanRequest extends FormRequest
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
        $plan = $this->route('plan');
        $creating = ! $plan instanceof Plan;

        return [
            'name' => ['required', 'string', 'max:100'],
            'stripe_price_id' => $creating
                ? ['required', 'string', 'starts_with:price_', 'max:255', Rule::unique(Plan::class, 'stripe_price_id')]
                : ['prohibited'],
            'interval' => ['required', Rule::in(['month', 'year'])],
            'price' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'currency' => ['required', Rule::in(['mxn'])],
            'hauls_included' => ['required', 'integer', 'min:0', 'max:10000000'],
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
            'interval' => 'el periodo',
            'price' => 'el precio',
            'hauls_included' => 'los acarreos incluidos',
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
