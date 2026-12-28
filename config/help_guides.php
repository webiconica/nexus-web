<?php

return [
    'design-branding' => [
        'title'      => 'Logotipos, Paleta y Tipografía',
        'category'   => 'Diseño',
        'icon'       => 'fa-solid fa-palette',
        'module'     => null,
        'web_only'   => true,
        'routes'     => ['admin.settings.*'],
        'view'       => 'admin.help.guides.design-branding',
        'route_name' => 'admin.settings.index',
        'ai_summary' => 'En Configuración Global → Diseño → Logotipos se sube el logo principal (Header), logo del Footer y Favicon. En Paleta y Tipografía se pueden elegir colores manualmente, buscar fuentes en Google Fonts (Encabezados y Párrafos por separado) o activar la casilla "Tomar en cuenta paleta y tipografía del logotipo" para que la IA analice el logo y proponga colores y fuentes.',
    ],

    'turnstile' => [
        'title'      => 'Protección Anti-Spam (Turnstile)',
        'category'   => 'Seguridad',
        'icon'       => 'fa-solid fa-shield-halved',
        'module'     => null,
        'web_only'   => true,
        'routes'     => [],
        'view'       => 'admin.help.guides.turnstile',
        'route_name' => 'admin.settings.index',
        'ai_summary' => 'En Configuración Global → Negocio & Seguridad → Turnstile cada sitio debe colocar su propia Site Key y Secret Key gratuitas de Cloudflare (dash.cloudflare.com → Turnstile → Add Widget con su dominio). Al pegar la Site Key el código del widget se genera solo y protege todos los formularios.',
    ],

    'pages-builder' => [
        'title'      => 'Crear y Editar Páginas',
        'category'   => 'Sitio Web',
        'icon'       => 'fa-solid fa-file-lines',
        'module'     => null,
        'web_only'   => true,
        'routes'     => ['admin.pages.*'],
        'view'       => 'admin.help.guides.pages-builder',
        'route_name' => 'admin.pages.index',
        'ai_summary' => 'En Páginas puedes crear o editar secciones del sitio. La página con slug "inicio" es la portada principal. Con el Motor IA encendido puedes construir por módulos (Hero, Tarjetas, Precios, FAQ, Contacto o Módulo Libre); con IA apagada editas HTML en CodeMirror.',
    ],

    'crm-leads' => [
        'title'      => 'CRM, Embudo y Prospectos',
        'category'   => 'Operación',
        'icon'       => 'fa-solid fa-comments-dollar',
        'module'     => 'crm',
        'web_only'   => false,
        'routes'     => ['dashboard', 'admin.crm.*'],
        'view'       => 'admin.help.guides.crm-leads',
        'route_name' => 'admin.crm.index',
        'ai_summary' => 'En CRM & Prospectos ves todos los leads capturados por formularios, chatbot y webhooks. Puedes cambiar su etapa comercial, agregar notas internas, responder por WhatsApp y exportar a CSV.',
    ],

    'modules-store' => [
        'title'      => 'Módulos y Herramientas',
        'category'   => 'Sistema',
        'icon'       => 'fa-solid fa-puzzle-piece',
        'module'     => null,
        'web_only'   => false,
        'routes'     => ['admin.modules.*'],
        'view'       => 'admin.help.guides.modules-store',
        'route_name' => 'admin.modules.index',
        'ai_summary' => 'En Módulos y Add-ons puedes encender u ocultar secciones del menú (Blog, Catálogo, CRM, ChatBot) sin borrar tus datos, además de solicitar herramientas verticales especializadas.',
    ],
];