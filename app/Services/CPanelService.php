<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CPanelService
{
    protected $host;
    protected $user;
    protected $token;

    public function __construct()
    {
        $this->host = rtrim(env('CPANEL_HOST'), '/'); // ej: https://cpanel.dominio.com:2083
        $this->user = env('CPANEL_USER');
        $this->token = env('CPANEL_TOKEN');
    }

    /**
     * Crear una cuenta de correo en cPanel.
     *
     * @param string $email El correo completo (ej: usuario@dominio.com)
     * @param string $password La contraseña para el correo
     * @param int $quota Cuota en MB (0 = ilimitado)
     * @return array Resultado de la operación ['success' => bool, 'message' => string]
     */
    public function createEmailAccount($email, $password, $quota = 250)
    {
        if (!$this->host || !$this->user || !$this->token) {
            return ['success' => false, 'message' => 'Falta configuración de cPanel en .env'];
        }

        // Extraer dominio y usuario del correo
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return ['success' => false, 'message' => 'Formato de correo inválido'];
        }
        $emailUser = $parts[0];
        $domain = $parts[1];

        // Endpoint UAPI para crear correo con parámetros en query string
        // Documentación: https://api.docs.cpanel.net/openapi/cpanel/operation/add_pop/
        $endpoint = "{$this->host}/execute/Email/add_pop";

        try {
            // Usar GET con query parameters como indica la documentación de cPanel
            $response = Http::withoutVerifying()->withHeaders([
                'Authorization' => "cpanel {$this->user}:{$this->token}"
            ])->get($endpoint, [
                'email'    => $emailUser,
                'password' => $password,
                'quota'    => $quota,
                'domain'   => $domain
            ]);

            // Log respuesta bruta para debugging
            $rawBody = $response->body();
            Log::info('cPanel RAW Response', [
                'endpoint' => $endpoint,
                'email' => $email,
                'status_code' => $response->status(),
                'raw_body' => substr($rawBody, 0, 500)
            ]);

            // Verificar si la respuesta es HTML (indica página de login / auth fallido)
            if (str_starts_with(trim($rawBody), '<!DOCTYPE') || str_starts_with(trim($rawBody), '<html')) {
                Log::error('cPanel devolvió HTML en lugar de JSON - posible error de autenticación');
                return [
                    'success' => false, 
                    'message' => 'Error de autenticación con cPanel. Verifica que el token de API sea válido y tenga permisos para Email.'
                ];
            }

            // Verificar error 403 - Acceso denegado
            if ($response->status() === 403) {
                Log::error('cPanel devolvió 403 Access Denied - token sin permisos o con restricción de IP');
                return [
                    'success' => false, 
                    'message' => 'Acceso denegado a cPanel. El token puede tener restricción de IP o el hosting no permite esta API.'
                ];
            }

            $data = $response->json();

            // Log para debugging - ver respuesta completa de cPanel
            Log::info('cPanel createEmail Response', [
                'endpoint' => $endpoint,
                'email' => $email,
                'domain' => $domain,
                'status_code' => $response->status(),
                'response' => $data
            ]);

            if ($response->successful() && isset($data['status']) && $data['status'] === 1) {
                return ['success' => true, 'message' => 'Cuenta de correo creada correctamente.'];
            } else {
                // Intentar obtener el error de diferentes lugares en la respuesta
                $error = $data['errors'][0] 
                    ?? $data['cpanelresult']['error'] 
                    ?? $data['error'] 
                    ?? json_encode($data);
                return ['success' => false, 'message' => "Error cPanel: $error"];
            }

        } catch (\Exception $e) {
            Log::error('Error conectando a cPanel: ' . $e->getMessage());
                return ['success' => false, 'message' => 'Error de conexión con cPanel.'];
        }
    }

    /**
     * Verificar si una cuenta de correo ya existe en cPanel.
     *
     * @param string $email El correo completo (ej: usuario@dominio.com)
     * @return array ['exists' => bool, 'message' => string]
     */
    public function emailExists($email)
    {
        if (!$this->host || !$this->user || !$this->token) {
            return ['exists' => false, 'message' => 'Falta configuración de cPanel en .env'];
        }

        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return ['exists' => false, 'message' => 'Formato de correo inválido'];
        }
        $domain = $parts[1];

        // Endpoint UAPI para listar correos
        $endpoint = "{$this->host}/execute/Email/list_pops";

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'Authorization' => "cpanel {$this->user}:{$this->token}"
            ])->get($endpoint, [
                'domain' => $domain
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['data'])) {
                foreach ($data['data'] as $account) {
                    if (isset($account['email']) && strtolower($account['email']) === strtolower($email)) {
                        return ['exists' => true, 'message' => 'El correo ya existe en cPanel.'];
                    }
                }
                return ['exists' => false, 'message' => 'El correo no existe en cPanel.'];
            }

            return ['exists' => false, 'message' => 'No se pudo verificar en cPanel.'];

        } catch (\Exception $e) {
            Log::error('Error verificando correo en cPanel: ' . $e->getMessage());
            return ['exists' => false, 'message' => 'Error de conexión con cPanel.'];
        }
    }

    /**
     * Eliminar una cuenta de correo en cPanel.
     *
     * @param string $email El correo completo (ej: usuario@dominio.com)
     * @return array Resultado de la operación ['success' => bool, 'message' => string]
     */
    public function deleteEmailAccount($email)
    {
        if (!$this->host || !$this->user || !$this->token) {
            return ['success' => false, 'message' => 'Falta configuración de cPanel en .env'];
        }

        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return ['success' => false, 'message' => 'Formato de correo inválido'];
        }
        $emailUser = $parts[0];
        $domain = $parts[1];

        // Endpoint UAPI para eliminar correo
        // Documentación: https://api.docs.cpanel.net/openapi/cpanel/operation/delete_pop/
        $endpoint = "{$this->host}/execute/Email/delete_pop";

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'Authorization' => "cpanel {$this->user}:{$this->token}"
            ])->post($endpoint, [
                'email'  => $emailUser,
                'domain' => $domain
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['status']) && $data['status'] === 1) {
                return ['success' => true, 'message' => 'Cuenta de correo eliminada correctamente.'];
            } else {
                $error = $data['errors'][0] ?? 'Error desconocido de cPanel';
                return ['success' => false, 'message' => "Error cPanel: $error"];
            }

        } catch (\Exception $e) {
            Log::error('Error eliminando correo en cPanel: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error de conexión con cPanel.'];
        }
    }
}
