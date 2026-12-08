<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use App\Domain\Billing\Support\SatCatalog;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos fiscales del cliente para su CFDI 4.0 (COM-05). Deben coincidir con
 * su constancia de situación fiscal o el SAT rechaza la factura.
 */
final class FiscalDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = app(TenantContext::class)->get();

        return $tenant instanceof Tenant && ($this->user()?->can('manageBilling', $tenant) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'legal_name' => mb_strtoupper(trim($this->string('legal_name')->toString())),
            'rfc' => mb_strtoupper(preg_replace('/\s+/', '', $this->string('rfc')->toString()) ?? ''),
            'tax_zip_code' => trim($this->string('tax_zip_code')->toString()),
            'billing_email' => mb_strtolower(trim($this->string('billing_email')->toString())),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'legal_name' => ['required', 'string', 'max:254'],
            // Persona moral (12) o física (13): letras, fecha AAMMDD y homoclave.
            'rfc' => ['required', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u'],
            'fiscal_regime' => ['required', 'string', Rule::in(array_map('strval', array_keys(SatCatalog::fiscalRegimes())))],
            'tax_zip_code' => ['required', 'string', 'regex:/^\d{5}$/'],
            'cfdi_use' => ['required', 'string', Rule::in(array_keys(SatCatalog::cfdiUses()))],
            'billing_email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'legal_name' => 'la razón social',
            'rfc' => 'el RFC',
            'fiscal_regime' => 'el régimen fiscal',
            'tax_zip_code' => 'el código postal',
            'cfdi_use' => 'el uso del CFDI',
            'billing_email' => 'el correo de facturación',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rfc.regex' => 'El RFC no tiene un formato válido.',
            'tax_zip_code.regex' => 'El código postal debe tener 5 dígitos.',
        ];
    }
}
