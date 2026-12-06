<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dispositivos de captura (CAP-05): celulares con la app del checador y
 * arcos o postes autónomos.
 *
 * - uuid: identificador público que el dispositivo manda en X-Device-Id.
 * - pairing_code_hash: HMAC del código de vinculación; el código en claro
 *   solo se muestra una vez en el panel.
 * - secret: llave HMAC del dispositivo, cifrada con APP_KEY. No puede
 *   guardarse como hash porque el servidor la necesita para verificar
 *   las firmas (ver docs/adr/0007-dispositivos.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('name', 120);
            $table->foreignId('site_id')->constrained('sites');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10);
            $table->string('pairing_code_hash', 64)->nullable()->unique();
            $table->timestamp('pairing_expires_at')->nullable();
            $table->text('secret')->nullable();
            $table->timestamp('paired_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('app_version', 40)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
