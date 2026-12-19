<?php

namespace App\Http\Controllers;

use App\Services\ArticleImage;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['file' => ['required', ...ArticleImage::RULES]]);

        return response()->json([
            'url' => ArticleImage::store($request->file('file'), 'file'),
            'message' => 'Gambar berhasil diunggah.',
        ]);
    }
}
