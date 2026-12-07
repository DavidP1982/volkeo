<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cortes de pago a transportistas y choferes (COR-02).
 *
 * - settlements guarda los totales y quién movió cada estatus; las columnas
 *   de revisión, autorización y pago se usan en COR-03.
 * - settlement_lines congela la tarifa y el importe de cada acarreo, para que
 *   un cambio posterior de tarifa no altere un corte ya hecho (ADR 0009).
 * - hauls.settlement_id queda ligado a settlements: un acarreo solo está en
 *   un corte vigente a la vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('carrier_id')->nullable()->constrained('carriers');
            $table->foreignId('driver_id')->nullable()->constrained('drivers');
            $table->date('period_from');
            $table->date('period_to');
            $table->string('status', 20);
            $table->unsignedInteger('trips');
            $table->decimal('volume', 14, 3);
            $table->decimal('gross_amount', 14, 2);
            $table->decimal('deductions_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2);
            $table->string('notes', 500)->nullable();
            $table->foreignId('generated_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('authorized_by')->nullable()->constrained('users');
            $table->timestamp('authorized_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('settlement_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('settlement_id')->constrained('settlements');
            $table->foreignId('haul_id')->constrained('hauls');
            $table->foreignId('rate_id')->constrained('rates');
            $table->string('unit', 10);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('quantity', 12, 3);
            $table->decimal('volume', 12, 3)->nullable();
            $table->decimal('amount', 14, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'haul_id']);
        });

        Schema::create('settlement_deductions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('settlement_id')->constrained('settlements');
            $table->string('concept', 120);
            $table->decimal('amount', 14, 2);
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::table('hauls', function (Blueprint $table): void {
            $table->foreign('settlement_id')->references('id')->on('settlements');
        });
    }

    public function down(): void
    {
        Schema::table('hauls', function (Blueprint $table): void {
            $table->dropForeign(['settlement_id']);
        });
        Schema::dropIfExists('settlement_deductions');
        Schema::dropIfExists('settlement_lines');
        Schema::dropIfExists('settlements');
    }
};
