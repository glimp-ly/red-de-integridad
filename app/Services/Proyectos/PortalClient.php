<?php

namespace App\Services\Proyectos;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PortalClient
{
    public function request(bool $acceptJson = true, array $options = [], ?int $timeout = null): PendingRequest
    {
        $request = $acceptJson
            ? Http::acceptJson()
            : Http::withHeaders(['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']);

        return $this->configureCommonOptions($request, $options, $timeout);
    }

    public function configurePoolRequest(
        PendingRequest $request,
        bool $acceptJson = true,
        array $options = [],
        ?int $timeout = null
    ): PendingRequest {
        $request = $acceptJson
            ? $request->acceptJson()
            : $request->withHeaders(['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']);

        return $this->configureCommonOptions($request, $options, $timeout);
    }

    private function configureCommonOptions(PendingRequest $request, array $options = [], ?int $timeout = null): PendingRequest
    {
        $proxy = isset($options['proxy']) && is_string($options['proxy']) ? trim($options['proxy']) : '';
        if ($proxy !== '') {
            $options['proxy'] = $proxy;
        } else {
            unset($options['proxy']);
        }

        $request = $request
            ->withUserAgent('Mozilla/5.0 (compatible; RedIntegridadLambayeque/1.0)')
            ->connectTimeout(isset($options['proxy']) ? 10 : 5)
            ->timeout($timeout ?? (int) config('proyectos.timeout', 12));

        $caBundle = config('proyectos.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '') {
            $options['verify'] = $caBundle;
        }

        if ($options !== []) {
            $request->withOptions($options);
        }

        return $request;
    }

    public function json(mixed $response): array
    {
        $response = $this->assertSuccessful($response);
        $data = $response->json();
        if (! is_array($data)) {
            $challenge = preg_match('/incapsula|captcha|access denied/i', $response->body()) === 1;
            throw new RuntimeException(
                $challenge ? 'El portal exige verificación de acceso.' : 'El portal cambió el formato de su respuesta.',
                $challenge ? 403 : 502,
            );
        }

        return $data;
    }

    public function html(mixed $response): string
    {
        $body = $this->assertSuccessful($response)->body();
        if (trim($body) === '') {
            throw new RuntimeException('El portal devolvió una respuesta vacía.', 502);
        }
        if (preg_match('/incapsula|request unsuccessful|access denied/i', $body) === 1 && ! str_contains($body, 'Consulta Amigable')) {
            throw new RuntimeException('El portal restringió la consulta automática.', 403);
        }

        return $body;
    }

    private function assertSuccessful(mixed $response): Response
    {
        if (! $response instanceof Response) {
            throw new RuntimeException('El portal no respondió dentro del plazo.', 504);
        }
        if (in_array($response->status(), [401, 403, 418, 429], true)) {
            throw new RuntimeException('El portal restringió la consulta automática.', 403);
        }
        if (! $response->successful()) {
            throw new RuntimeException('El portal respondió HTTP '.$response->status().'.', 502);
        }

        return $response;
    }
}
