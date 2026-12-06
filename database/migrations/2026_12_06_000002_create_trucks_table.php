<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Camiones (CAT-03) con su QR firmado (CAT-04).
 *
 * qr_version permite invalidar un QR impreso (por robo o daño): al
 * regenerarlo sube la versión y el QR anterior deja de ser válido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trucks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('economic_number', 30);
            $table->string('plate', 15);
            $table->decimal('capacity', 8, 2);
            $table->decimal('capacity_adjustment', 8, 2)->nullable();
            $table->string('tag', 40)->nullable();
            $table->unsignedInteger('qr_version')->default(1);
            $table->string('photo_path')->nullable();
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'economic_number']);
            $table->unique(['tenant_id', 'plate']);
            $table->unique(['tenant_id', 'tag']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trucks');
    }
};
