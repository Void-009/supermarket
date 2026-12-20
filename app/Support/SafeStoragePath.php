<?php

namespace App\Support;

class SafeStoragePath
{
    public static function isSafe(?string $path): bool
    {
        if ($path === null || $path === '') {
            return true;
        }

        $path = str_replace('\\', '/', $path);

        if (str_contains($path, '..') || str_contains($path, "\0") || str_contains($path, ':') || str_starts_with($path, '/')) {
            return false;
        }

        return (bool) preg_match('/^[A-Za-z0-9._\/-]+$/', $path);
    }

    /**
     * @return array<int, mixed>
     */
    public static function rules(): array
    {
        return [
            'nullable',
            'string',
            'max:500',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! self::isSafe(is_string($value) ? $value : null)) {
                    $fail('The image path is invalid.');
                }
            },
        ];
    }
}
