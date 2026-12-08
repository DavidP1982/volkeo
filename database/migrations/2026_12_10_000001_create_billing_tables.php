<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cobro con Stripe (COM-03): el cliente (tenant) es el "billable" de Cashier,
 * catálogo de planes y paquetes de créditos, y movimientos de créditos.
 *
 * Las tablas subscriptions y subscription_items son las de Laravel Cashier,
 * con tenant_id en lugar de user_id porque quien paga es el cliente. Ver ADR 0011.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('stripe_id')->nullable()->index()->after('trial_ends_at');
            $table->string('pm_type')->nullable()->after('stripe_id');
            $table->string('pm_last_four', 4)->nullable()->after('pm_type');
            // Saldo de créditos; cada movimiento queda en credit_ledger con el saldo resultante.
            $table->integer('credit_balance')->default(0)->after('pm_last_four');
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->string('type');
            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->integer('quantity')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'stripe_status']);
        });

        Schema::create('subscription_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_id')->unique();
            $table->string('stripe_product');
            $table->string('stripe_price');
            $table->string('meter_id')->nullable();
            $table->integer('quantity')->nullable();
            $table->string('meter_event_name')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'stripe_price']);
        });

        // Catálogo comercial de la plataforma (no pertenece a un cliente).
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('stripe_price_id')->unique();
            $table->string('interval', 10); // month | year
            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('mxn');
            $table->unsignedInteger('hauls_included');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('credit_packs', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('stripe_price_id')->unique();
            $table->unsignedInteger('credits');
            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('mxn');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('credit_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->string('type', 20); // purchase | consumption | refund | adjustment
            $table->integer('quantity');
            $table->integer('balance');
            // Evita registrar dos veces el mismo pago o el mismo cargo de un acarreo.
            $table->string('reference', 255)->nullable();
            $table->foreignId('haul_id')->nullable()->constrained();
            $table->foreignId('credit_pack_id')->nullable()->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['tenant_id', 'type', 'reference']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'haul_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_ledger');
        Schema::dropIfExists('credit_packs');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropIndex(['stripe_id']);
            $table->dropColumn(['stripe_id', 'pm_type', 'pm_last_four', 'credit_balance']);
        });
    }
};
