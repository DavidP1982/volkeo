<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel;

use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * Filtros del panel (PAN-01): periodo y sitio. Todo es opcional; por
 * omisión, del primer día del mes a hoy.
 */
final class PanelRequest extends FormRequest
{
    /** Periodo más largo, en días. */
    public const int MAX_DAYS = 366;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'site_id' => ['nullable', 'integer', (new Exists('sites', 'id'))->where('tenant_id', (int) app(TenantContext::class)->id())],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            [$from, $to] = $this->period('UTC');
            if (CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) >= self::MAX_DAYS) {
                $validator->errors()->add('to', 'El periodo no puede pasar de '.self::MAX_DAYS.' días.');
            }
        }];
    }

    /**
     * Periodo pedido o, por omisión, del día 1 del mes a hoy en la zona del cliente.
     *
     * @return array{0: string, 1: string}
     */
    public function period(string $timezone): array
    {
        $today = now($timezone);
        $from = $this->filled('from') ? $this->string('from')->toString() : $today->copy()->startOfMonth()->toDateString();
        $to = $this->filled('to') ? $this->string('to')->toString() : $today->toDateString();

        return [$from, $to];
    }

    public function siteId(): ?int
    {
        return $this->filled('site_id') ? $this->integer('site_id') : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['from' => 'la fecha inicial', 'to' => 'la fecha final', 'site_id' => 'el sitio'];
    }
}
