<?php

namespace App\Support;

class PublicImage
{
    /**
     * Public URL for a file on the public disk. Pass a width to serve a
     * cached WebP thumbnail instead of the original photo.
     */
    public static function url(?string $path, ?int $width = null): ?string
    {
        if ($path !== null && (preg_match('#^https?://#i', trim($path)) || str_starts_with(trim($path), '//'))) {
            return trim($path);
        }

        $relative = self::relative($path);
        if ($relative === null) {
            return null;
        }

        if ($width) {
            $thumb = self::ensureThumb($relative, $width);
            if ($thumb) {
                return asset('storage/'.$thumb);
            }
        }

        return asset('storage/'.$relative);
    }

    /**
     * Build the common storefront sizes after an upload so the next page
     * view does not have to resize a large photo.
     *
     * @param  list<int>  $widths
     */
    public static function warm(?string $path, array $widths = [192, 320, 480]): void
    {
        $relative = self::relative($path);
        if ($relative === null) {
            return;
        }

        foreach ($widths as $width) {
            self::ensureThumb($relative, (int) $width);
        }
    }

    public static function relative(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $path = trim(str_replace('\\', '/', $path));
        if ($path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
            return null;
        }

        $path = preg_replace('#^/?storage/#', '', $path) ?? $path;
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0") || str_contains($path, ':')) {
            return null;
        }

        return $path;
    }

    public static function ensureThumb(string $relative, int $width): ?string
    {
        $width = max(32, min(1600, $width));
        $source = storage_path('app/public/'.$relative);
        if (! is_file($source)) {
            return null;
        }

        $mtime = (int) filemtime($source);
        $thumb = 'thumbs/'.$width.'/'.sha1($relative.'|'.$mtime.'|'.$width).'.webp';
        $dest = storage_path('app/public/'.$thumb);

        if (is_file($dest) && filesize($dest) > 0) {
            return $thumb;
        }

        if (! self::writeThumb($source, $dest, $width)) {
            return null;
        }

        return is_file($dest) ? $thumb : null;
    }

    private static function writeThumb(string $source, string $dest, int $width): bool
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatetruecolor')) {
            return false;
        }

        $info = @getimagesize($source);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return false;
        }

        $src = self::readImage($source, (int) ($info[2] ?? 0));
        if (! $src) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW < 1 || $srcH < 1) {
            imagedestroy($src);

            return false;
        }

        $scale = min(1, $width / $srcW);
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));
        $dst = imagecreatetruecolor($dstW, $dstH);
        if (! $dst) {
            imagedestroy($src);

            return false;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        $dir = dirname($dest);
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            imagedestroy($src);
            imagedestroy($dst);

            return false;
        }

        $tmp = $dest.'.'.bin2hex(random_bytes(4)).'.tmp';
        $ok = imagewebp($dst, $tmp, 70);
        imagedestroy($src);
        imagedestroy($dst);

        if (! $ok || ! is_file($tmp)) {
            @unlink($tmp);

            return false;
        }

        if (! @rename($tmp, $dest)) {
            $copied = @copy($tmp, $dest);
            @unlink($tmp);

            return $copied && is_file($dest);
        }

        return true;
    }

    /**
     * @return \GdImage|resource|false
     */
    private static function readImage(string $source, int $type)
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_GIF => @imagecreatefromgif($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };
    }
}
