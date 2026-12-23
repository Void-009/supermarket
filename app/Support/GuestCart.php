<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GuestCart
{
    public static function token(Request $request): ?string
    {
        $token = trim((string) $request->header('X-Guest-Cart', $request->input('guest_cart', '')));

        if ($token === '' || strlen($token) < 16 || strlen($token) > 80) {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9._-]+$/', $token)) {
            return null;
        }

        return $token;
    }

    public static function sessionId(Request $request): ?string
    {
        $token = self::token($request);

        return $token ? 'app:'.$token : null;
    }

    public static function user(Request $request): ?User
    {
        $user = $request->user() ?? auth('sanctum')->user();

        return $user instanceof User ? $user : null;
    }

    public static function items(Request $request): Builder
    {
        $query = CartItem::query()->with('item.category');
        $user = self::user($request);

        if ($user) {
            return $query->forUser($user->id);
        }

        $sessionId = self::sessionId($request);
        if (! $sessionId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->forSession($sessionId);
    }

    public static function owns(Request $request, CartItem $cartItem): bool
    {
        $user = self::user($request);
        if ($user) {
            return (int) $cartItem->user_id === (int) $user->id;
        }

        $sessionId = self::sessionId($request);

        return $sessionId !== null && $cartItem->session_id === $sessionId && $cartItem->user_id === null;
    }

    public static function mergeIntoUser(Request $request, User $user): void
    {
        $sessionId = self::sessionId($request);
        if (! $sessionId) {
            return;
        }

        $guestItems = CartItem::forSession($sessionId)->get();
        foreach ($guestItems as $guestItem) {
            $existing = CartItem::forUser($user->id)->where('item_id', $guestItem->item_id)->first();
            if ($existing) {
                $existing->update([
                    'quantity' => min(99, $existing->quantity + $guestItem->quantity),
                ]);
                $guestItem->delete();
            } else {
                $guestItem->update([
                    'user_id' => $user->id,
                    'session_id' => null,
                ]);
            }
        }
    }

    public static function newOrderToken(): string
    {
        return Str::random(40);
    }
}
