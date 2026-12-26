<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'gemini' => [
        'key'               => env('GEMINI_API_KEY', ''),
        'usd_to_mxn'        => (float) env('GEMINI_USD_TO_MXN', 20.00),
        // Factor sobre costo real de API (ej. 3.0 cubre comisión Stripe, IVA y margen)
        'markup_multiplier' => (float) env('GEMINI_MARKUP_MULTIPLIER', 3.0),
    ],

    'stripe' => [
        'key'            => env('STRIPE_KEY', ''),
        'secret'         => env('STRIPE_SECRET', ''),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
        'prices'         => [
            'presencia_anual' => env('STRIPE_PRICE_PRESENCIA_ANNUAL', ''),
            'comercial_anual' => env('STRIPE_PRICE_COMERCIAL_ANNUAL', ''),
            'monthly'         => env('STRIPE_PRICE_MONTHLY', ''),
            'annual'          => env('STRIPE_PRICE_ANNUAL', ''),
            'impulso'         => env('STRIPE_PRICE_PACK_IMPULSO', ''),
            'crecimiento'     => env('STRIPE_PRICE_PACK_CRECIMIENTO', ''),
            'escala'          => env('STRIPE_PRICE_PACK_ESCALA', ''),
        ],
    ],
    'support' => [
        'whatsapp' => env('SUPPORT_WHATSAPP_NUMBER', ''),
    ],
    'manual_billing' => [
        'bank_name'   => env('SPEI_BANK_NAME', ''),
        'beneficiary' => env('SPEI_BENEFICIARY', ''),
        'clabe'       => env('SPEI_CLABE', ''),
        'account'     => env('SPEI_ACCOUNT', ''),
        'whatsapp'    => env('SPEI_WHATSAPP', env('SUPPORT_WHATSAPP_NUMBER', '')),
        'email'       => env('SPEI_EMAIL', ''),
        'notes'       => env('SPEI_NOTES', 'Al confirmar tu transferencia activaremos tu cuenta de inmediato.'),
    ],

    'cwp' => [
        'url'             => rtrim((string) env('CWP_API_URL', ''), '/'),
        'key'             => (string) env('CWP_API_KEY', ''),
        'user'            => (string) env('CWP_ACCOUNT_USER', 'webiconi'),
        'server_ip'       => (string) env('CWP_SERVER_IP', ''),
        'domain_endpoint' => trim((string) env('CWP_DOMAIN_ENDPOINT', 'addondomain'), '/'),
        'domain_path'     => (string) env('CWP_DOMAIN_PATH', '/public_html'),
        'verify_ssl'      => (bool) env('CWP_VERIFY_SSL', false),
    ],

];
