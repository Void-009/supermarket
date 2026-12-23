<?php

return [

    /*
    | Customer Android app hosted on this site. The native app compares
    | version_code on launch and blocks use until a newer APK is installed.
    */
    'version_code' => (int) env('ANDROID_APP_VERSION_CODE', 13),

    'version_name' => (string) env('ANDROID_APP_VERSION_NAME', '2.1.6'),

    'apk_url' => env('ANDROID_APP_APK_URL', ''),

    'apk_path' => env('ANDROID_APP_APK_PATH', 'downloads/mdelight-customer.apk'),

    'force' => filter_var(env('ANDROID_APP_FORCE_UPDATE', true), FILTER_VALIDATE_BOOLEAN),

    'changelog' => (string) env(
        'ANDROID_APP_CHANGELOG',
        'Guest checkout, home collection animation, scan quantity controls, signup throttle message, and full search suggestions.'
    ),

];
