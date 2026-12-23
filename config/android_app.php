<?php

return [

    /*
    | Customer Android app hosted on this site. The native app compares
    | version_code on launch and blocks use until a newer APK is installed.
    */
    'version_code' => (int) env('ANDROID_APP_VERSION_CODE', 18),

    'version_name' => (string) env('ANDROID_APP_VERSION_NAME', '2.2.1'),

    'apk_url' => env('ANDROID_APP_APK_URL', ''),

    'apk_path' => env('ANDROID_APP_APK_PATH', 'downloads/mdelight-customer.apk'),

    'force' => filter_var(env('ANDROID_APP_FORCE_UPDATE', true), FILTER_VALIDATE_BOOLEAN),

    'changelog' => (string) env(
        'ANDROID_APP_CHANGELOG',
        'Checkout now asks you to choose pickup or delivery, WhatsApp logo, clearer street address text, collapsible orders, plus order QR, live chat, and profile edit.'
    ),

];
