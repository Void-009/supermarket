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

        return response()->json([
            'success' => true,
            'version_code' => (int) config('android_app.version_code', 13),
            'version_name' => (string) config('android_app.version_name', '2.1.6'),
            'apk_url' => $apkUrl,
            'force' => (bool) config('android_app.force', true),
            'changelog' => (string) config('android_app.changelog', ''),
        ]);
    }
}
