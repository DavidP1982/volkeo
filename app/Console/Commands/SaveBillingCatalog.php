<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Da de alta o actualiza un plan o un paquete de créditos (COM-03), mientras
 * llega la pantalla de MASTER (MAS-02). El precio se crea antes en Stripe y
 * aquí se liga por su id (price_...). El importe debe ser el mismo que en
 * Stripe: con él se revisa cada pago de créditos.
 */
final class SaveBillingCatalog extends Command
{
    /** @var string */
    protected $signature = 'volkeo:catalogo-cobro
        {tipo : plan o paquete}
        {stripe_price_id : Id del precio en Stripe (price_...)}
        {nombre : Nombre visible}
        {precio : Importe con IVA, por ejemplo 1499.00}
        {cantidad : Acarreos incluidos al mes (plan) o créditos (paquete)}
        {--periodo=month : month o year (solo planes)}
        {--moneda=mxn}
        {--inactivo : Ocultarlo para nuevas contrataciones}';

    /** @var string */
    protected $description = 'Da de alta o actualiza un plan o paquete de créditos ligado a un precio de Stripe';

    public function handle(): int
    {
        $data = [
            'tipo' => $this->argument('tipo'),
            'stripe_price_id' => $this->argument('stripe_price_id'),
            'nombre' => $this->argument('nombre'),
            'precio' => $this->argument('precio'),
            'cantidad' => $this->argument('cantidad'),
            'periodo' => $this->option('periodo'),
            'moneda' => strtolower((string) $this->option('moneda')),
        ];

        $validator = Validator::make($data, [
            'tipo' => ['required', 'in:plan,paquete'],
            'stripe_price_id' => ['required', 'string', 'starts_with:price_', 'max:255'],
            'nombre' => ['required', 'string', 'max:100'],
            'precio' => ['required', 'decimal:0,2', 'gt:0'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'periodo' => ['required', 'in:month,year'],
            'moneda' => ['required', 'string', 'size:3'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $common = [
            'name' => (string) $data['nombre'],
            'price' => (string) $data['precio'],
            'currency' => $data['moneda'],
            'is_active' => ! $this->option('inactivo'),
        ];

        if ($data['tipo'] === 'plan') {
            Plan::query()->updateOrCreate(
                ['stripe_price_id' => (string) $data['stripe_price_id']],
                $common + ['interval' => (string) $data['periodo'], 'hauls_included' => (int) $data['cantidad']],
            );
        } else {
            CreditPack::query()->updateOrCreate(
                ['stripe_price_id' => (string) $data['stripe_price_id']],
                $common + ['credits' => (int) $data['cantidad']],
            );
        }

        $this->info('Guardado.');

        return self::SUCCESS;
    }
}
