<?php

namespace App\Http\Controllers;

use App\Models\DevicePushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DevicePushTokenController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|min:20|max:4096',
            'platform' => 'required|in:android,ios',
        ]);

        $hash = DevicePushToken::hashToken($validated['token']);

        DevicePushToken::updateOrCreate(
            ['token_hash' => $hash],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'token' => $validated['token'],
            ]
        );

        return response()->json(['success' => true, 'message' => 'Device registered for notifications']);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|min:20|max:4096',
        ]);

        DevicePushToken::where('token_hash', DevicePushToken::hashToken($validated['token']))
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json(['success' => true, 'message' => 'Device notifications disabled']);
    }
}
