<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelo de prueba que representa cualquier dato operativo de un cliente.
 *
 * Permite probar el aislamiento sin depender de módulos que aún no existen.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $label
 */
final class TenantOwnedRecord extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_owned_records';

    /** @var list<string> */
    protected $fillable = ['label', 'tenant_id'];

    /**
     * Crea la tabla temporal de pruebas.
     */
    public static function createTable(): void
    {
        Schema::create('tenant_owned_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->string('label');
            $table->timestamps();
        });
    }
}
