<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Models\User;
use App\Support\Audit\AuditLogger;

/**
 * Guarda un plan o un paquete de créditos del catálogo comercial (MAS-02).
 * No se borran: se desactivan para que nadie más los contrate.
 */
final readonly class SaveCatalogItem
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  Plan|CreditPack  $item  Nuevo o existente.
     * @param  array<string, mixed>  $data  Validado por PlanRequest o CreditPackRequest.
     */
    public function handle(User $actor, Plan|CreditPack $item, array $data): Plan|CreditPack
    {
        $creating = ! $item->exists;
        $before = $creating ? [] : $item->only(array_keys($data));

        $item->fill($data)->save();

        $kind = $item instanceof Plan ? 'plan' : 'paquete';

        $this->audit->record(
            event: $creating ? 'catalog_item_created' : 'catalog_item_updated',
            description: ($creating ? 'Alta' : 'Cambio')." del {$kind} {$item->name}.",
            causer: $actor,
            subject: $item,
            properties: ['before' => $before, 'after' => $item->only(array_keys($data))],
            log: AuditLogger::BILLING,
        );

        return $item;
    }
}
