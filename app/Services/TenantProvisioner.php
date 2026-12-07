<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

class TenantProvisioner
{
    /**
     * Inicializa ajustes base, página de inicio y menú para un Tenant recién creado.
     */
    public static function provision(Tenant $tenant, string $contactEmail): void
    {
        $previousTenant = TenantContext::current();
        TenantContext::set($tenant);

        try {
            // 1. Configuraciones globales iniciales (Marca Blanca + Modelos IA vigentes)
            $defaultSettings = [
                'site_name'          => $tenant->name,
                'site_description'   => "Soluciones profesionales y atención personalizada en {$tenant->name}.",
                'contact_email'      => $contactEmail,
                'whatsapp_number'    => '',
                'head_scripts'       => '',
                'body_start_scripts' => '',
                'body_end_scripts'   => '',
                'ai_enabled'         => '1',
                'ai_default_model'   => 'gemini-3.8-flash',
                'chatbot_enabled'    => '1',
                'chatbot_model'      => 'gemini-3.5-flash-lite',
                'chatbot_name'       => "Asistente {$tenant->name}",
                'chatbot_welcome'    => "¡Hola! 👋 Bienvenido a {$tenant->name}. ¿En qué te podemos ayudar hoy?",
                'chatbot_context'    => "Eres el asistente comercial oficial de {$tenant->name}. Responde de forma amable, clara y profesional. Si el usuario desea cotizar o agendar, solicita su nombre y WhatsApp para que un asesor lo contacte.",
            ];

            foreach ($defaultSettings as $key => $value) {
                Setting::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'key' => $key],
                    ['value' => $value, 'type' => 'text']
                );
            }

            // 2. Si el plan incluye Sitio Web CMS (crm_only_mode = false), crear portada y menú inicial
            if (!$tenant->crm_only_mode) {
                Page::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'slug' => 'inicio'],
                    [
                        'title'            => 'Inicio',
                        'content'          => null, // En null renderiza tu welcome.blade.php base hasta que el cliente lo edite
                        'meta_title'       => "Inicio | {$tenant->name}",
                        'meta_description' => "Bienvenido al sitio web oficial de {$tenant->name}.",
                    ]
                );

                if (MenuItem::where('tenant_id', $tenant->id)->doesntExist()) {
                    $baseMenu = [
                        ['title' => 'Inicio', 'url' => '/', 'is_button' => false, 'sort_order' => 0],
                        ['title' => 'Nosotros', 'url' => '/#nosotros', 'is_button' => false, 'sort_order' => 1],
                        ['title' => 'Servicios', 'url' => '/#servicios', 'is_button' => false, 'sort_order' => 2],
                        ['title' => 'Blog', 'url' => '/blog', 'is_button' => false, 'sort_order' => 3],
                        ['title' => 'Contacto', 'url' => '/#contacto', 'is_button' => false, 'sort_order' => 4],
                        ['title' => 'Cotizar', 'url' => '/#contacto', 'is_button' => true, 'sort_order' => 5],
                    ];

                    foreach ($baseMenu as $item) {
                        MenuItem::create([
                            'tenant_id'  => $tenant->id,
                            'location'   => 'header',
                            'title'      => $item['title'],
                            'url'        => $item['url'],
                            'target'     => '_self',
                            'is_button'  => $item['is_button'],
                            'sort_order' => $item['sort_order'],
                        ]);
                    }
                }
            }

            Cache::forget("global_settings_tenant_{$tenant->id}");
            Cache::forget("header_menu_tree_tenant_{$tenant->id}");
            Cache::forget("header_menu_tree_tenant_{$tenant->id}_preview");
        } finally {
            TenantContext::set($previousTenant);
        }
    }
}