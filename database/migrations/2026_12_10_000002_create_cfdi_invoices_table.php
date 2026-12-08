<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Factura CFDI por cada pago (COM-05): datos fiscales del cliente y una fila
 * por pago confirmado por Stripe, con su estado de timbrado en Facturama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            // Receptor del CFDI 4.0: nombre (legal_name) y RFC ya existen.
            $table->string('fiscal_regime', 3)->nullable()->after('rfc');
            $table->string('tax_zip_code', 5)->nullable()->after('fiscal_regime');
            $table->string('cfdi_use', 4)->nullable()->after('tax_zip_code');
            $table->string('billing_email')->nullable()->after('cfdi_use');
        });

        Schema::create('cfdi_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            // Factura de Stripe pagada (in_...): un CFDI por pago, nunca dos.
            $table->string('stripe_invoice_id')->unique();
            $table->string('concept', 255);
            $table->decimal('total', 12, 2);
            $table->string('currency', 3);
            $table->string('status', 20); // pending | issued | failed
            $table->string('facturama_id')->nullable();
            $table->string('uuid', 36)->nullable();
            $table->string('serie', 25)->nullable();
            $table->string('folio', 40)->nullable();
            // Receptor con el que se timbró (RFC, nombre, régimen, CP, uso).
            $table->json('receiver')->nullable();
            $table->string('error', 1000)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('paid_at');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdi_invoices');

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['fiscal_regime', 'tax_zip_code', 'cfdi_use', 'billing_email']);
        });
    }
};
