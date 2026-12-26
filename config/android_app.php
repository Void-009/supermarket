<?php

return [

    /*
    | Customer Android app hosted on this site. The native app compares
    | version_code on launch and blocks use until a newer APK is installed.
    */
    'version_code' => (int) env('ANDROID_APP_VERSION_CODE', 21),

    'version_name' => (string) env('ANDROID_APP_VERSION_NAME', '2.2.4'),

    'apk_url' => env('ANDROID_APP_APK_URL', ''),

    'apk_path' => env('ANDROID_APP_APK_PATH', 'downloads/mdelight-customer.apk'),

    'force' => filter_var(env('ANDROID_APP_FORCE_UPDATE', true), FILTER_VALIDATE_BOOLEAN),

    'changelog' => (string) env(
        'ANDROID_APP_CHANGELOG',
        'Choose item variations when scanning or shopping, then add the selected pack to the cart.'
    ),

];
