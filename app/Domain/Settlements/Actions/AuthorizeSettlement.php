<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Support\SettlementLock;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Autoriza un corte revisado (COR-03).
 *
 * Separación de funciones (fase 0): quien generó el corte no lo autoriza. La
 * única excepción es un cliente con un solo administrador, que entonces debe
 * confirmar con su código de autenticación en dos pasos. Un corte autorizado
 * ya no se edita: si está mal, se cancela y se genera otro.
 */
final readonly class AuthorizeSettlement
{
    public function __construct(
        private AuditLogger $audit,
        private TenantContext $context,
        private TwoFactorAuthenticationProvider $twoFactor,
    ) {}

    /**
     * Indica si el usuario necesita confirmar con 2FA para autorizar este corte.
     */
    public function needsTwoFactor(User $actor, Settlement $settlement): bool
    {
        return $settlement->generated_by === $actor->id && $this->adminCount() <= 1;
    }

    /**
     * @param  string|null  $code  Código de 2FA; solo se usa en la excepción de un solo administrador.
     *
     * @throws ValidationException Si no está revisado, si lo generó el mismo usuario
     *                             habiendo otro administrador, o si el código no es válido.
     */
    public function handle(User $actor, Settlement $settlement, ?string $code = null): Settlement
    {
        return DB::transaction(function () use ($actor, $settlement, $code): Settlement {
            $settlement = SettlementLock::acquire($settlement, [SettlementStatus::Reviewed], 'Solo se autoriza un corte revisado.');
            $selfAuthorized = $settlement->generated_by === $actor->id;

            if ($selfAuthorized && $this->adminCount() > 1) {
                throw ValidationException::withMessages([
                    'settlement' => 'Quien genera un corte no puede autorizarlo. Pide a otro administrador que lo autorice.',
                ]);
            }

            if ($selfAuthorized && ! $this->validCode($actor, $code)) {
                throw ValidationException::withMessages([
                    'code' => 'Eres el único administrador y generaste este corte: confirma con un código válido de tu app de autenticación.',
                ]);
            }

            $settlement->status = SettlementStatus::Authorized;
            $settlement->authorized_by = $actor->id;
            $settlement->authorized_at = now()->toImmutable();
            $settlement->save();

            $this->audit->record(
                event: 'settlement_authorized',
                description: "Autorizó el corte {$settlement->folio()} de {$settlement->payeeName()} por \${$settlement->net_amount}",
                causer: $actor,
                subject: $settlement,
                properties: ['net_amount' => $settlement->net_amount, 'self_authorized_with_2fa' => $selfAuthorized],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }

    private function adminCount(): int
    {
        return User::query()
            ->where('tenant_id', $this->context->id())
            ->role(DefaultRole::Admin->value)
            ->count();
    }

    private function validCode(User $actor, ?string $code): bool
    {
        $secret = $actor->getAttribute('two_factor_secret');

        if ($code === null || $code === '' || ! is_string($secret) || $secret === '') {
            return false;
        }

        return $this->twoFactor->verify((string) decrypt($secret), $code);
    }
}
