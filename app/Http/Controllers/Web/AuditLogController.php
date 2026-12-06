<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Identity\Authorization\Permission;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Bitácora de auditoría del cliente, para su administrador (AUD-01).
 */
final class AuditLogController extends Controller
{
    public function index(TenantContext $context): View
    {
        Gate::authorize(Permission::AuditView->value);

        $tenant = $context->get();
        abort_if($tenant === null, 403);

        $entries = AuditEntry::query()
            ->forTenant($tenant)
            ->with('causer')
            ->latest('id')
            ->paginate(50);

        return view('audit.index', [
            'entries' => $entries,
            'timezone' => $tenant->timezone,
        ]);
    }
}
