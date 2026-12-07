<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Services\TenantContext;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $tenant = TenantContext::current();

        // Si el inquilino no existe, está suspendido o solo contrató CRM sin sitio web
        if (!$tenant || !$tenant->is_active || $tenant->crm_only_mode) {
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>',
                200,
                ['Content-Type' => 'application/xml; charset=UTF-8']
            );
        }

        $previewSlug = request()->route('tenantSlug')
            ?? (request()->is('s/*') ? request()->segment(2) : null);

        $baseUrl = $previewSlug
            ? rtrim(url("/s/{$previewSlug}"), '/')
            : rtrim(url('/'), '/');

        // Ambas consultas están aisladas automáticamente por tenant_id gracias a BelongsToTenant
        $pages = Page::orderBy('id')->get();
        $posts = Post::where('is_published', true)
            ->orderByDesc('published_at')
            ->get();

        $urls = [];

        // 1. Portada principal del tenant
        $homePage = $pages->firstWhere('slug', 'inicio');
        $urls[] = [
            'loc'        => $baseUrl . '/',
            'lastmod'    => ($homePage?->updated_at ?? $tenant->updated_at ?? now())->toAtomString(),
            'changefreq' => 'daily',
            'priority'   => '1.0',
        ];

        // 2. Páginas dinámicas del tenant (excluyendo 'inicio' para evitar duplicados)
        foreach ($pages as $page) {
            if ($page->slug === 'inicio') {
                continue;
            }

            $urls[] = [
                'loc'        => $baseUrl . '/' . ltrim($page->slug, '/'),
                'lastmod'    => ($page->updated_at ?? now())->toAtomString(),
                'changefreq' => 'weekly',
                'priority'   => '0.8',
            ];
        }

        // 3. Índice del blog del tenant (si tiene al menos 1 artículo publicado)
        if ($posts->isNotEmpty()) {
            $urls[] = [
                'loc'        => $baseUrl . '/blog',
                'lastmod'    => ($posts->first()->published_at ?? $posts->first()->updated_at ?? now())->toAtomString(),
                'changefreq' => 'daily',
                'priority'   => '0.8',
            ];
        }

        // 4. Entradas de blog publicadas del tenant
        foreach ($posts as $post) {
            $urls[] = [
                'loc'        => $baseUrl . '/blog/' . ltrim($post->slug, '/'),
                'lastmod'    => ($post->updated_at ?? $post->published_at ?? now())->toAtomString(),
                'changefreq' => 'monthly',
                'priority'   => '0.7',
            ];
        }

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}