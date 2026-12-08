<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    | PayPal (API REST v2 · Orders). Con PAYPAL_MODE=sandbox los pagos usan
    | cuentas de prueba de developer.paypal.com y no mueven dinero real.
    | Si PAYPAL_CLIENT_ID / PAYPAL_CLIENT_SECRET están vacíos, el checkout
    | funciona en «modo simulación» sin conectarse a PayPal.
    */
    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'secret' => env('PAYPAL_CLIENT_SECRET'),
        'currency' => env('PAYPAL_CURRENCY', 'MXN'),
    ],

    /*
    | Dirección que llevan los QR de autenticidad. Si se deja vacía se usa la
    | dirección con la que se abrió el panel. Para escanear con el celular en
    | la misma red Wi-Fi usa la IP de la PC, p. ej. http://192.168.1.20:8082
    */
    'verificacion' => [
        'url' => env('VERIFICACION_URL'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
