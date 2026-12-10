<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suspensión de un cliente por MASTER (MAS-01): cuándo, por qué y a qué
 * estatus regresa al reactivarlo (prueba o activo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->timestamp('suspended_at')->nullable()->after('status');
            $table->string('suspension_reason', 255)->nullable()->after('suspended_at');
            $table->string('status_before_suspension', 20)->nullable()->after('suspension_reason');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['suspended_at', 'suspension_reason', 'status_before_suspension']);
        });
    }
};
