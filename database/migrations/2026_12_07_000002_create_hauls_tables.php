<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acarreos (CAP-01..04, ACA-01..03), sus fotos y su historial.
 *
 * - client_uuid lo genera el dispositivo: un reenvío con el mismo uuid
 *   devuelve el acarreo existente (regla 7 de CLAUDE.md).
 * - Camión, transportista, chofer y capacidad se copian al registrar: si el
 *   catálogo cambia después, el acarreo conserva lo que pasó en campo.
 * - Cantidades en DECIMAL y fechas en UTC (regla 8).
 * - Un acarreo nunca se borra; cada cambio queda en haul_events (regla 6).
 * - settlement_id se ligará a la tabla de cortes cuando exista (COR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hauls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('client_uuid');
            $table->timestamp('occurred_at');
            $table->string('source', 10);
            $table->foreignId('site_id')->constrained('sites');
            $table->foreignId('route_id')->nullable()->constrained('routes');
            $table->foreignId('truck_id')->nullable()->constrained('trucks');
            $table->string('truck_tag', 40)->nullable();
            $table->foreignId('carrier_id')->nullable()->constrained('carriers');
            $table->foreignId('driver_id')->nullable()->constrained('drivers');
            $table->foreignId('material_id')->nullable()->constrained('materials');
            $table->string('direction', 10)->nullable();
            $table->decimal('capacity', 8, 2)->nullable();
            $table->decimal('fill_percentage', 5, 2);
            $table->decimal('volume', 10, 2)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('location_accuracy')->nullable();
            $table->boolean('inside_geofence')->nullable();
            $table->json('flags')->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('device_id')->nullable()->constrained('devices');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('status', 12);
            $table->unsignedBigInteger('settlement_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'client_uuid']);
            $table->index(['tenant_id', 'occurred_at']);
            $table->index(['tenant_id', 'status', 'occurred_at']);
            $table->index(['tenant_id', 'truck_id', 'occurred_at']);
            $table->index(['tenant_id', 'site_id', 'occurred_at']);
            $table->index(['tenant_id', 'settlement_id']);
        });

        Schema::create('haul_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('haul_id')->constrained('hauls');
            $table->string('path');
            $table->char('sha256', 64);
            $table->unsignedInteger('size');
            $table->string('mime', 30);
            $table->timestamps();

            $table->unique(['haul_id', 'sha256']);
            $table->index('tenant_id');
        });

        Schema::create('haul_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('haul_id')->constrained('hauls');
            $table->string('action', 20);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('device_id')->nullable()->constrained('devices');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'haul_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('haul_events');
        Schema::dropIfExists('haul_photos');
        Schema::dropIfExists('hauls');
    }
};
