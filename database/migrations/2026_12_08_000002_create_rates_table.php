<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tarifas de acarreo (COR-01).
 *
 * Cada dimensión (ruta, sitio, transportista, material) es opcional: vacía
 * significa "cualquiera". La tarifa más específica vigente en la fecha del
 * acarreo es la que se aplica (ver RateResolver). Precio en DECIMAL, MXN.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes');
            $table->foreignId('site_id')->nullable()->constrained('sites');
            $table->foreignId('carrier_id')->nullable()->constrained('carriers');
            $table->foreignId('material_id')->nullable()->constrained('materials');
            $table->string('unit', 10);
            $table->decimal('price', 12, 2);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'valid_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
