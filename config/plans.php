<?php

return [
    'presencia_anual' => [
        'code'                 => 'presencia_anual',
        'name'                 => 'Plan Presencia (Sin IA)',
        'price_mxn'            => 649.00,
        'billing_cycle'        => 'annual',
        'allowed_cycles'       => ['annual'], // Solo anual
        'stripe_price_key'     => 'presencia_anual',
        'self_service'         => false, // Solo asignación por Super Admin
        'includes_ai'          => false,
        'monthly_ai_grant_mxn' => 0.00,
        'annual_ai_bonus_mxn'  => 0.00,
        'trial_days'           => 0,
        'trial_ai_grant_mxn'   => 0.00,
        'allow_ai_topups'      => true, // Puede comprar Bolsas IA aparte
        'max_pages'            => 5,
        'features'             => [
            'blog'    => false,
            'catalog' => false,
            'chatbot' => true, // Solo si compra Bolsa IA o usa BYOK
        ],
    ],

    'comercial_anual' => [
        'code'                 => 'comercial_anual',
        'name'                 => 'Plan Comercial (Sin IA)',
        'price_mxn'            => 999.00,
        'billing_cycle'        => 'annual',
        'allowed_cycles'       => ['annual'], // Solo anual
        'stripe_price_key'     => 'comercial_anual',
        'self_service'         => false, // Solo asignación por Super Admin
        'includes_ai'          => false,
        'monthly_ai_grant_mxn' => 0.00,
        'annual_ai_bonus_mxn'  => 0.00,
        'trial_days'           => 0,
        'trial_ai_grant_mxn'   => 0.00,
        'allow_ai_topups'      => true,
        'max_pages'            => null, // Ilimitadas
        'features'             => [
            'blog'    => true,
            'catalog' => true,
            'chatbot' => true,
        ],
    ],

    'ia_mensual' => [
        'code'                 => 'ia_mensual',
        'name'                 => 'Plan IA Mensual',
        'price_mxn'            => 350.00,
        'billing_cycle'        => 'monthly',
        'allowed_cycles'       => ['monthly'],
        'stripe_price_key'     => 'monthly',
        'self_service'         => true, // Visible para clientes en autoservicio
        'includes_ai'          => true,
        'monthly_ai_grant_mxn' => 50.00,
        'annual_ai_bonus_mxn'  => 0.00,
        'trial_days'           => 30,
        'trial_ai_grant_mxn'   => 10.00,
        'allow_ai_topups'      => true,
        'max_pages'            => null,
        'features'             => [
            'blog'    => true,
            'catalog' => true,
            'chatbot' => true,
        ],
    ],

    'ia_anual' => [
        'code'                 => 'ia_anual',
        'name'                 => 'Plan IA Anual',
        'price_mxn'            => 3500.00,
        'billing_cycle'        => 'annual',
        'allowed_cycles'       => ['annual'],
        'stripe_price_key'     => 'annual',
        'self_service'         => true, // Visible para clientes en autoservicio
        'includes_ai'          => true,
        'monthly_ai_grant_mxn' => 50.00,
        'annual_ai_bonus_mxn'  => 150.00,
        'trial_days'           => 30,
        'trial_ai_grant_mxn'   => 10.00,
        'allow_ai_topups'      => true,
        'max_pages'            => null,
        'features'             => [
            'blog'    => true,
            'catalog' => true,
            'chatbot' => true,
        ],
    ],

    'internal' => [
        'code'                 => 'internal',
        'name'                 => 'Cuenta Interna',
        'price_mxn'            => 0.00,
        'billing_cycle'        => 'annual',
        'allowed_cycles'       => ['annual'],
        'stripe_price_key'     => null,
        'self_service'         => false,
        'includes_ai'          => true,
        'monthly_ai_grant_mxn' => 0.00,
        'annual_ai_bonus_mxn'  => 0.00,
        'trial_days'           => 0,
        'trial_ai_grant_mxn'   => 0.00,
        'allow_ai_topups'      => true,
        'max_pages'            => null,
        'features'             => [
            'blog'    => true,
            'catalog' => true,
            'chatbot' => true,
        ],
    ],
];