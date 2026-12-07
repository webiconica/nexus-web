<?php

namespace App\Http\Controllers;

use App\Services\TenantContext;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function index(): Response
    {
        $tenant = TenantContext::current();

        // Si el cliente está suspendido o solo contrató Chat + CRM (sin sitio web público)
        if (!$tenant || !$tenant->is_active || $tenant->crm_only_mode) {
            $content = "User-agent: *\nDisallow: /\n";

            return response($content, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $previewSlug = request()->route('tenantSlug')
            ?? (request()->is('s/*') ? request()->segment(2) : null);

        $sitemapUrl = $previewSlug
            ? url("/s/{$previewSlug}/sitemap.xml")
            : url('/sitemap.xml');

        $lines = [
            'User-agent: *',
            '',
            '# Permitir recursos visuales (CSS/JS compilados e imágenes) para renderizado correcto en Google',
            'Allow: /build/',
            'Allow: /storage/',
            'Allow: /',
            '',
            '# Bloquear rutas internas del panel, autenticación y endpoints API',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /profile',
            'Disallow: /api/',
            'Disallow: /webhooks/',
            '',
            '# Sitemap dinámico exclusivo de este dominio',
            "Sitemap: {$sitemapUrl}",
        ];

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}