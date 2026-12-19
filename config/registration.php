<?php

return [

    /*
    | Successful customer registrations allowed per calendar day.
    | Each signup sends one verification email, so this also protects
    | the Brevo daily sending cap.
    */
    'daily_limit' => (int) env('REGISTER_DAILY_LIMIT', 50),

    'per_ip_per_hour' => (int) env('REGISTER_PER_IP_PER_HOUR', 3),

    'min_form_seconds' => (int) env('REGISTER_MIN_FORM_SECONDS', 3),

    'honeypot_field' => 'company_url',

    'blocked_email_domains' => [
        '1win.xyz',
        '1win.com',
        'gmil.com',
        'gamil.com',
        'gamail.com',
        'gmail.ru',
        'gmal.ru',
        'maiil.ru',
        'ynadex.ru',
        'gom.com',
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

];
