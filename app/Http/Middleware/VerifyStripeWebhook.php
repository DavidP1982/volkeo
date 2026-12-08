<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Exige la firma de Stripe en el webhook (COM-03).
 *
 * Cashier solo la revisa si hay secreto configurado; aquí, sin secreto, el
 * webhook se rechaza: nadie debe poder activar un plan o sumar créditos con
 * una petición inventada.
 */
final class VerifyStripeWebhook
{
    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws AccessDeniedHttpException Sin secreto configurado o con firma inválida.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('cashier.webhook.secret');

        if (! is_string($secret) || $secret === '') {
            throw new AccessDeniedHttpException('El webhook de Stripe no está configurado.');
        }

        try {
            WebhookSignature::verifyHeader(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
                (int) config('cashier.webhook.tolerance', 300),
            );
        } catch (SignatureVerificationException $exception) {
            throw new AccessDeniedHttpException('Firma de Stripe inválida.', $exception);
        }

        return $next($request);
    }
}
