<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

use App\Domain\Billing\Exceptions\FacturamaException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente mínimo de la API Web de Facturama (COM-05): timbrar, descargar y
 * enviar por correo un CFDI 4.0. El emisor es la cuenta de Facturama.
 *
 * Credenciales en services.facturama (solo variables de entorno). Por omisión
 * apunta al sandbox; producción se elige con FACTURAMA_BASE_URL.
 */
final class FacturamaClient
{
    /**
     * Indica si hay credenciales y lugar de expedición para timbrar.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.facturama.user'))
            && filled(config('services.facturama.password'))
            && filled(config('services.facturama.expedition_place'));
    }

    /**
     * Timbra un CFDI.
     *
     * @param  array<string, mixed>  $payload  Cuerpo de POST /3/cfdis.
     * @return array<string, mixed> CFDI timbrado (Id, Serie, Folio, Complement.TaxStamp.Uuid...).
     *
     * @throws FacturamaException
     */
    public function createCfdi(array $payload): array
    {
        $response = $this->send(fn (PendingRequest $http): Response => $http->post('/3/cfdis', $payload));

        /** @var array<string, mixed> */
        return (array) $response->json();
    }

    /**
     * Descarga el PDF o el XML de un CFDI emitido.
     *
     * @param  'pdf'|'xml'  $format
     *
     * @throws FacturamaException
     */
    public function download(string $facturamaId, string $format): string
    {
        $response = $this->send(fn (PendingRequest $http): Response => $http->get('/cfdi/'.$format.'/issued/'.rawurlencode($facturamaId)));
        $content = base64_decode((string) $response->json('Content'), true);

        if ($content === false || $content === '') {
            throw new FacturamaException('Facturama no regresó el archivo.');
        }

        return $content;
    }

    /**
     * Pide a Facturama que envíe el CFDI por correo al cliente.
     *
     * @throws FacturamaException
     */
    public function sendByEmail(string $facturamaId, string $email): void
    {
        $this->send(fn (PendingRequest $http): Response => $http->post('/Cfdi?'.http_build_query([
            'CfdiType' => 'issued',
            'CfdiId' => $facturamaId,
            'Email' => $email,
            'Subject' => 'Factura de Volkeo',
        ])));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws FacturamaException
     */
    private function send(callable $call): Response
    {
        if (! $this->isConfigured()) {
            throw new FacturamaException('La facturación electrónica aún no está configurada.');
        }

        $http = Http::baseUrl((string) config('services.facturama.base_url'))
            ->withBasicAuth((string) config('services.facturama.user'), (string) config('services.facturama.password'))
            ->acceptJson()
            ->timeout((int) config('services.facturama.timeout', 20));

        try {
            $response = $call($http);
        } catch (ConnectionException $exception) {
            throw new FacturamaException('Facturama no respondió. Se puede reintentar.', 0, $exception);
        }

        if ($response->failed()) {
            throw new FacturamaException($this->errorMessage($response));
        }

        return $response;
    }

    /**
     * Junta el mensaje y los errores de validación que regresa Facturama.
     */
    private function errorMessage(Response $response): string
    {
        $messages = [];
        $message = $response->json('Message');

        if (is_string($message) && $message !== '') {
            $messages[] = $message;
        }

        $modelState = $response->json('ModelState');

        if (is_array($modelState)) {
            array_walk_recursive($modelState, function (mixed $value) use (&$messages): void {
                if (is_string($value) && $value !== '') {
                    $messages[] = $value;
                }
            });
        }

        $text = $messages === [] ? 'Facturama respondió con error '.$response->status().'.' : implode(' ', array_unique($messages));

        return mb_substr($text, 0, 1000);
    }
}
