<?php

return [

    /*
    | Successful customer registrations allowed per calendar day.
    | Each signup sends one verification email, so this also protects
    | the Brevo daily sending cap.
    */
    'daily_limit' => (int) env('REGISTER_DAILY_LIMIT', 50),

    // Successful accounts from one IP. Failed retries do not consume this cap.
    'per_ip_per_hour' => (int) env('REGISTER_PER_IP_PER_HOUR', 3),

    // Request attempts, including validation mistakes, from one IP.
    'attempts_per_ip_per_hour' => (int) env('REGISTER_ATTEMPTS_PER_IP_PER_HOUR', 10),

    // Native app signup has no Turnstile widget, so it still has a cap, but a
    // first-time customer can retry after a typo without being locked out.
    'native_attempts_per_ip_per_hour' => (int) env('REGISTER_NATIVE_ATTEMPTS_PER_IP_PER_HOUR', 15),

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
