<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Módulos Base (Se pueden encender/ocultar del menú y rutas públicas)
    |--------------------------------------------------------------------------
    */
    'blog' => [
        'name'            => 'Blog y Artículos SEO',
        'description'     => 'Publica noticias, guías y artículos optimizados para buscadores.',
        'icon'            => 'fa-solid fa-newspaper',
        'type'            => 'core',
        'plan_feature'    => null, // Sin comillas
        'default_enabled' => false,
        'public_routes'   => ['/blog'],
    ],

    'catalog' => [
        'name'            => 'Catálogo y Tienda WhatsApp',
        'description'     => 'Muestra productos, categorías, carrito de cotización y pedidos por WhatsApp.',
        'icon'            => 'fa-solid fa-bag-shopping',
        'type'            => 'core',
        'plan_feature'    => null, // Sin comillas
        'default_enabled' => false,
        'public_routes'   => ['/catalogo'],
    ],

    'crm' => [
        'name'            => 'CRM y Prospectos',
        'description'     => 'Gestiona leads de formularios, seguimiento comercial y respuestas por WhatsApp.',
        'icon'            => 'fa-solid fa-address-book',
        'type'            => 'core',
        'plan_feature'    => null,
        'default_enabled' => true,
        'public_routes'   => [],
    ],

    'chatbot' => [
        'name'            => 'ChatBot IA en Vivo',
        'description'     => 'Asistente conversacional flotante entrenado con la información de tu negocio.',
        'icon'            => 'fa-solid fa-robot',
        'type'            => 'core',
        'plan_feature'    => null,
        'default_enabled' => true,
        'public_routes'   => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Herramientas Verticales / Add-ons (Apagados por defecto, activación o compra)
    |--------------------------------------------------------------------------
    */
    'real_estate' => [
        'name'            => 'Inmobiliaria (Real Estate)',
        'description'     => 'Catálogo de propiedades en venta/renta con filtros de zona, recámaras, m², mapa y fichas PDF.',
        'icon'            => 'fa-solid fa-building',
        'type'            => 'addon',
        'plan_feature'    => null,
        'default_enabled' => false,
        'price_label'     => 'Gratis',
        'stripe_price_id' => env('STRIPE_ADDON_REAL_ESTATE'),
        'coming_soon'     => true,
    ],

    'car_rental' => [
        'name'            => 'Renta de Autos y Flotillas',
        'description'     => 'Inventario de vehículos, tarifas por día/semana, calendario de disponibilidad y reservaciones.',
        'icon'            => 'fa-solid fa-car',
        'type'            => 'addon',
        'plan_feature'    => null,
        'default_enabled' => false,
        'price_label'     => 'Gratis',
        'stripe_price_id' => env('STRIPE_ADDON_CAR_RENTAL'),
        'coming_soon'     => true,
    ],

    'appointments' => [
        'name'            => 'Agenda y Reservas de Citas',
        'description'     => 'Calendario de horarios disponibles, confirmación por WhatsApp y recordatorios automáticos.',
        'icon'            => 'fa-solid fa-calendar-check',
        'type'            => 'addon',
        'plan_feature'    => null,
        'default_enabled' => false,
        'price_label'     => 'Gratis',
        'stripe_price_id' => env('STRIPE_ADDON_APPOINTMENTS'),
        'coming_soon'     => true,
    ],
];