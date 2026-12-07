<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sitios asignados a cada usuario (ROL-03) y sitios que recibirá una persona invitada.
 *
 * Residente, checador y consulta solo ven acarreos de sus sitios. La tabla
 * guarda tenant_id para poder revisar que usuario y sitio son del mismo cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['site_id', 'user_id']);
            $table->index(['tenant_id', 'user_id']);
        });

        Schema::table('user_invitations', function (Blueprint $table): void {
            $table->json('site_ids')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('user_invitations', function (Blueprint $table): void {
            $table->dropColumn('site_ids');
        });

        Schema::dropIfExists('site_user');
    }
};
