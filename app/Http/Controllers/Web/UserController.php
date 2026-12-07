<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Actions\LinkPortalUser;
use App\Domain\Identity\Actions\UpdateUserAccess;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Models\UserInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\InviteUserRequest;
use App\Http\Requests\Identity\LinkPortalUserRequest;
use App\Http\Requests\Identity\UpdateUserAccessRequest;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Usuarios del cliente (ACC-05, ROL-03): lista, invitaciones, roles y sitios.
 *
 * Los usuarios no usan BelongsToTenant (ver User), así que aquí se buscan
 * siempre con el tenant_id del cliente activo: un id de otro cliente da 404.
 */
final class UserController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    /**
     * Usuarios del cliente e invitaciones pendientes.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->where('tenant_id', $this->context->id())
            ->with('roles', 'sites')
            ->orderBy('name')
            ->get();

        $invitations = UserInvitation::query()
            ->where('tenant_id', $this->context->id())
            ->whereNull('accepted_at')
            ->orderByDesc('created_at')
            ->get();

        return view('users.index', [
            'users' => $users,
            'invitations' => $invitations,
            'siteNames' => Site::query()->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * Formulario de invitación.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.invite', $this->formData());
    }

    /**
     * Envía la invitación por correo; el enlace vence en 72 horas.
     */
    public function store(InviteUserRequest $request, InviteUser $invite): RedirectResponse
    {
        $tenant = $this->context->get();
        abort_if($tenant === null, 404);

        $invite->handle(
            $tenant,
            $request->string('email')->toString(),
            $request->string('name')->toString(),
            $request->role(),
            $this->actor($request),
            $request->siteIds(),
        );

        return redirect()->route('users.index')->with('status', 'Invitación enviada a '.$request->string('email')->toString().'.');
    }

    /**
     * Formulario de roles y sitios de un usuario.
     */
    public function edit(int $member): View
    {
        $user = $this->member($member);
        Gate::authorize('update', $user);

        return view('users.edit', [
            ...$this->formData(),
            'member' => $user,
            'memberRoles' => $user->getRoleNames()->all(),
            'memberSites' => $user->sites()->pluck('sites.id')->map(fn (mixed $id): int => (int) $id)->all(),
            'carriers' => Carrier::query()->orderBy('name')->pluck('name', 'id')->all(),
            'drivers' => Driver::query()->orderBy('name')->pluck('name', 'id')->all(),
            'memberCarrier' => Carrier::query()->where('user_id', $user->id)->value('id'),
            'memberDriver' => Driver::query()->where('user_id', $user->id)->value('id'),
        ]);
    }

    /**
     * Guarda roles y sitios.
     */
    public function update(UpdateUserAccessRequest $request, int $member, UpdateUserAccess $update): RedirectResponse
    {
        $user = $this->member($member);
        Gate::authorize('update', $user);

        $update->handle($this->actor($request), $user, $request->roles(), $request->siteIds());

        return redirect()->route('users.index')->with('status', 'Accesos de '.$user->name.' actualizados.');
    }

    /**
     * Liga el usuario a su transportista o chofer para el portal (COR-04).
     */
    public function updatePortal(LinkPortalUserRequest $request, int $member, LinkPortalUser $link): RedirectResponse
    {
        $user = $this->member($member);
        Gate::authorize('update', $user);

        $link->handle($this->actor($request), $user, $request->carrierId(), $request->driverId());

        return redirect()->route('users.edit', $user->id)->with('status', 'Portal de '.$user->name.' actualizado.');
    }

    /**
     * Vuelve a enviar una invitación pendiente con un enlace nuevo (el anterior deja de servir).
     */
    public function resendInvitation(Request $request, int $invitation, InviteUser $invite): RedirectResponse
    {
        Gate::authorize('create', User::class);
        $pending = $this->invitation($invitation);
        $tenant = $this->context->get();
        abort_if($tenant === null, 404);

        $invite->handle($tenant, $pending->email, $pending->name, $pending->role, $this->actor($request), $pending->site_ids ?? []);

        return redirect()->route('users.index')->with('status', 'Invitación reenviada a '.$pending->email.'.');
    }

    /**
     * Cancela una invitación pendiente: el enlace deja de servir.
     */
    public function cancelInvitation(Request $request, int $invitation, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('create', User::class);
        $pending = $this->invitation($invitation);
        $pending->delete();

        $audit->record(
            event: 'invitation_cancelled',
            description: 'Canceló la invitación de '.$pending->email,
            causer: $this->actor($request),
        );

        return redirect()->route('users.index')->with('status', 'Invitación cancelada.');
    }

    /**
     * Usuario del cliente activo o 404.
     */
    private function member(int $id): User
    {
        return User::query()->where('tenant_id', $this->context->id())->findOrFail($id);
    }

    /**
     * Invitación pendiente del cliente activo o 404.
     */
    private function invitation(int $id): UserInvitation
    {
        return UserInvitation::query()
            ->where('tenant_id', $this->context->id())
            ->whereNull('accepted_at')
            ->findOrFail($id);
    }

    /**
     * Roles y sitios para los formularios.
     *
     * @return array{roles: list<DefaultRole>, sites: array<int|string, mixed>, siteScoped: list<string>}
     */
    private function formData(): array
    {
        return [
            'roles' => DefaultRole::cases(),
            'sites' => Site::query()->orderBy('name')->pluck('name', 'id')->all(),
            'siteScoped' => array_map(fn (DefaultRole $role): string => $role->value, HaulVisibility::SITE_SCOPED),
        ];
    }
}
