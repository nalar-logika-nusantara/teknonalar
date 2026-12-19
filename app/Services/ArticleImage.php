<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ArticleImage
{
    public const RULES = ['file', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120', 'dimensions:max_width=12000,max_height=12000'];

    public static function store(UploadedFile $file, string $field = 'image_file'): string
    {
        $disk = Storage::disk('public');
        $directory = $field === 'file' ? 'uploads' : 'article_images';
        $path = $disk->putFile($directory, $file);
        if (!$path) {
            throw ValidationException::withMessages([$field => 'Gambar gagal disimpan. Coba unggah kembali.']);
        }

        // Keep the full-resolution original even when a thumbnail cannot be made.
        try {
            self::makePreview($file, $path);
        } catch (\Throwable $e) {
            report($e);
        }

        return '/storage/'.$path;
    }

    private static function makePreview(UploadedFile $file, string $path): void
    {
        if (!function_exists('imagewebp') || !in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
            return;
        }
        [$width, $height] = getimagesize($file->getRealPath());
        if ($width <= 840 || $height > $width * 3 || $width * $height > 12000000) {
            return;
        }
        if ($file->getMimeType() === 'image/jpeg') {
            // Re-encoding a rotated photo would discard its EXIF orientation.
            if (!function_exists('exif_read_data') || (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) !== 1) {
                return;
            }
        }
        $source = imagecreatefromstring($file->get());
        $targetHeight = max(1, (int) round(840 * $height / $width));
        $target = imagecreatetruecolor(840, $targetHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, 840, $targetHeight, $width, $height);
        $buffer = fopen('php://temp', 'w+b');
        try {
            if (imagewebp($target, $buffer, 82) && ftell($buffer) > 0 && ftell($buffer) < $file->getSize()) {
                rewind($buffer);
                Storage::disk('public')->put($path.'.sm.webp', $buffer);
            }
        } finally {
            if (is_resource($buffer)) {
                fclose($buffer);
            }
        }
    }

    public static function discard(string $url): void
    {
        $path = Str::after($url, '/storage/');
        Storage::disk('public')->delete([$path, $path.'.sm.webp']);
    }

    public static function preview(?string $url): ?string
    {
        if ($url && preg_match('~^/storage/(article_images|uploads)/[\w-]+\.(?:jpe?g|png)$~iD', $url)) {
            $path = Str::after($url, '/storage/').'.sm.webp';
            if (Storage::disk('public')->exists($path)) {
                return '/storage/'.$path;
            }
        }
        return null;
    }

    public static function validateUrl(string $attribute, mixed $value, \Closure $fail): void
    {
        if (is_string($value) && preg_match('~^/storage/(?:uploads|article_images|articles)/(?:[\w-]+/)*[\w-]+\.(?:jpe?g|gif|png|webp)$~iD', $value)) {
            if (Storage::disk('public')->exists(Str::after($value, '/storage/'))) {
                return;
            }
        } elseif (is_string($value) && str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL)) {
            return;
        }
        $fail('Gunakan tautan HTTPS yang valid atau unggah gambar dari perangkat.');
    }
}
