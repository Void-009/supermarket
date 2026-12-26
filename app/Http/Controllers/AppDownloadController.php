<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AppDownloadController extends Controller
{
    public function show(): View
    {
        $apkPath = ltrim((string) config('android_app.apk_path', 'downloads/mdelight-customer.apk'), '/');
        $configuredUrl = trim((string) config('android_app.apk_url'));
        $apkUrl = $configuredUrl !== '' ? $configuredUrl : url('/'.$apkPath);
        $versionCode = (int) config('android_app.version_code', 14);
        $separator = str_contains($apkUrl, '?') ? '&' : '?';
        $apkUrl .= $separator.'v='.$versionCode;

        return view('pages.app-download', [
            'apkUrl' => $apkUrl,
            'apkAvailable' => $configuredUrl !== '' || is_file(public_path($apkPath)),
            'versionName' => (string) config('android_app.version_name', '2.1.6'),
            'changelog' => (string) config('android_app.changelog', ''),
        ]);
    }
}
