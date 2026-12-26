<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class CwpDomainService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $cwpUser;
    protected string $serverIp;
    protected string $domainEndpoint;
    protected string $domainPath;
    protected bool $verifySsl;

    public function __construct()
    {
        $cfg = (array) config('services.cwp', []);

        $this->baseUrl        = rtrim((string) ($cfg['url'] ?? ''), '/');
        $this->apiKey         = (string) ($cfg['key'] ?? '');
        $this->cwpUser        = (string) ($cfg['user'] ?? 'webiconi');
        $this->serverIp       = trim((string) ($cfg['server_ip'] ?? ''));
        $this->domainEndpoint = trim((string) ($cfg['domain_endpoint'] ?? 'admindomains'), '/');
        $this->domainPath     = (string) ($cfg['domain_path'] ?? '/public_html');
        $this->verifySsl      = (bool) ($cfg['verify_ssl'] ?? false);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiKey !== '' && $this->cwpUser !== '';
    }

    /**
     * Normaliza y valida un dominio personalizado (ej. "https://www.MiNegocio.com/" -> "minegocio.com").
     */
    public static function normalizeDomain(string $raw): string
    {
        $clean = strtolower(trim($raw));
        $clean = preg_replace('#^https?://#', '', $clean);
        $clean = preg_replace('#^www\.#', '', $clean);
        $clean = explode('/', $clean)[0];
        $clean = explode(':', $clean)[0];

        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $clean)) {
            throw new InvalidArgumentException('El formato del dominio no es válido (ej. minegocio.com).');
        }

        return $clean;
    }

    /**
     * Registra el dominio en CWP bajo la cuenta webiconi apuntando a /public_html.
     */
    public function addDomain(Tenant $tenant, string $rawDomain): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'Falta configurar CWP_API_URL y CWP_API_KEY en .env.'];
        }

        $domain = self::normalizeDomain($rawDomain);

        try {
            $response = Http::timeout(20)
                ->withOptions(['verify' => $this->verifySsl])
                ->asForm()
                ->post("{$this->baseUrl}/v1/{$this->domainEndpoint}", [
                    'key'     => $this->apiKey,
                    'action'  => 'add',
                    'user'    => $this->cwpUser,
                    'type'    => 'domain',
                    'name'    => $domain,
                    'domain'  => $domain,
                    'path'    => $this->domainPath, // Relativo a /home/webiconi -> /home/webiconi/public_html
                    'autossl' => 0,                 // El SSL se solicita en paso 2 cuando el DNS apunte al servidor
                ]);

            $json   = $response->json() ?? [];
            $status = strtolower((string) ($json['status'] ?? ''));
            $msg    = (string) ($json['msj'] ?? $json['message'] ?? $response->body());

            // CWP suele devolver status = "OK" o mensaje indicando que ya existe
            $alreadyExists = str_contains(strtolower($msg), 'exist');

            if ($response->successful() && ($status === 'ok' || $alreadyExists)) {
                $dnsReady = $this->isDnsPointingHere($domain);

                $tenant->update([
                    'custom_domain'     => $domain,
                    'cwp_domain_status' => 'connected',
                    'cwp_ssl_status'    => $dnsReady ? 'none' : 'pending_dns',
                    'cwp_last_error'    => null,
                    'cwp_synced_at'     => now(),
                ]);

                return [
                    'ok'        => true,
                    'domain'    => $domain,
                    'dns_ready' => $dnsReady,
                    'message'   => $dnsReady
                        ? "Dominio {$domain} agregado en CWP apuntando a /home/{$this->cwpUser}{$this->domainPath}. Ya puedes activar HTTPS (SSL)."
                        : "Dominio {$domain} agregado en CWP apuntando a /home/{$this->cwpUser}{$this->domainPath}. Apunta el registro A a tu servidor y luego activa SSL.",
                ];
            }

            $tenant->update([
                'cwp_domain_status' => 'error',
                'cwp_last_error'    => mb_substr($msg, 0, 250),
            ]);

            Log::warning("CWP addDomain falló para {$domain}: {$msg}");

            return ['ok' => false, 'message' => "CWP respondió: {$msg}"];
        } catch (\Throwable $e) {
            Log::error("Error conectando con CWP API ({$domain}): " . $e->getMessage());

            $tenant->update([
                'cwp_domain_status' => 'error',
                'cwp_last_error'    => mb_substr($e->getMessage(), 0, 250),
            ]);

            return ['ok' => false, 'message' => 'No se pudo conectar con la API de CWP: ' . $e->getMessage()];
        }
    }

    /**
     * Comprueba si el registro DNS A del dominio ya apunta a la IP del servidor CWP.
     */
    public function isDnsPointingHere(string $domain): bool
    {
        if ($this->serverIp === '') {
            return false;
        }

        $records = @dns_get_record($domain, DNS_A);
        if (!is_array($records)) {
            return false;
        }

        foreach ($records as $record) {
            if (($record['ip'] ?? '') === $this->serverIp) {
                return true;
            }
        }

        return false;
    }

    /**
     * Solicita a CWP emitir el certificado Let's Encrypt (AutoSSL) para el dominio ya apuntado.
     */
    public function issueAutoSsl(Tenant $tenant): array
    {
        $domain = (string) $tenant->custom_domain;
        if ($domain === '' || !$this->isConfigured()) {
            return ['ok' => false, 'message' => 'El sitio no tiene dominio configurado o falta CWP_API_KEY.'];
        }

        if ($this->serverIp !== '' && !$this->isDnsPointingHere($domain)) {
            $tenant->update([
                'cwp_ssl_status' => 'pending_dns',
                'cwp_last_error' => "El registro A de {$domain} aún no apunta a {$this->serverIp}.",
            ]);

            return [
                'ok'      => false,
                'message' => "Aún no detectamos el registro A de {$domain} apuntando a {$this->serverIp}. Espera la propagación DNS e intenta de nuevo.",
            ];
        }

        try {
            $response = Http::timeout(30)
                ->withOptions(['verify' => $this->verifySsl])
                ->asForm()
                ->post("{$this->baseUrl}/v1/autossl", [
                    'key'    => $this->apiKey,
                    'action' => 'add',
                    'user'   => $this->cwpUser,
                    'name'   => $domain,
                ]);

            $json   = $response->json() ?? [];
            $status = strtolower((string) ($json['status'] ?? ''));
            $msg    = (string) ($json['msj'] ?? $json['message'] ?? $response->body());

            if ($response->successful() && $status === 'ok') {
                $tenant->update([
                    'cwp_ssl_status' => 'active',
                    'cwp_last_error' => null,
                    'cwp_synced_at'  => now(),
                ]);

                return ['ok' => true, 'message' => "Certificado SSL activado para {$domain}."];
            }

            $tenant->update([
                'cwp_ssl_status' => 'error',
                'cwp_last_error' => mb_substr($msg, 0, 250),
            ]);

            return ['ok' => false, 'message' => "CWP AutoSSL respondió: {$msg}"];
        } catch (\Throwable $e) {
            Log::error("Error CWP AutoSSL ({$domain}): " . $e->getMessage());

            return ['ok' => false, 'message' => 'Error solicitando SSL en CWP: ' . $e->getMessage()];
        }
    }
}