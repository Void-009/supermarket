<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AppVersionController extends Controller
{
    public function android(): JsonResponse
    {
        $apkUrl = trim((string) config('android_app.apk_url'));
        if ($apkUrl === '') {
            $path = ltrim((string) config('android_app.apk_path', 'downloads/mdelight-customer.apk'), '/');
            $apkUrl = url('/'.$path);
        }

        $versionCode = (int) config('android_app.version_code', 14);
        $separator = str_contains($apkUrl, '?') ? '&' : '?';
        $apkUrl .= $separator.'v='.$versionCode;

        return response()->json([
            'success' => true,
            'version_code' => $versionCode,
            'version_name' => (string) config('android_app.version_name', '2.1.7'),
            'apk_url' => $apkUrl,
            'force' => (bool) config('android_app.force', true),
            'changelog' => (string) config('android_app.changelog', ''),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('CDN-Cache-Control', 'no-store')
            ->header('Cloudflare-CDN-Cache-Control', 'no-store');
    }
}
