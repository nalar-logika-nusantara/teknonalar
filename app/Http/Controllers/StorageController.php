<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class StorageController extends Controller
{
    public function serve(string $path)
    {
        abort_unless(preg_match('~^(?:[\w-]+/)*[\w.-]+\.(?:jpe?g|png|webp|gif|mp4|mov|ogg|ogv|webm)$~iD', $path), 404);

        $file = Storage::disk('public')->path($path);
        // Older installations used the project-level Image directory for uploads.
        if (!is_file($file)) {
            $file = base_path('Image/'.$path);
        }
        abort_unless(is_file($file), 404);

        return response()->file($file, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
