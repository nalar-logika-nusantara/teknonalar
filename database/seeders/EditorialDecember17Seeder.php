<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use App\Services\ArticleFeed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EditorialDecember17Seeder extends Seeder
{
    public function run(): void
    {
        $stories = require __DIR__.'/articles/2026-12-17.php';

        DB::transaction(function () use ($stories) {
            $author = User::where('name', 'Redaksi TeknoNalar')->lockForUpdate()->sole();
            $now = now();

            foreach ($stories as $key => [$category, $title, $content]) {
                $image = "/editorial/dec17-{$key}.webp";
                if (!in_array($category, Article::CATEGORIES, true) || !is_file(public_path($image))) {
                    throw new \RuntimeException("Periksa kategori dan sampul untuk {$key}.");
                }

                // Respect earlier imports, editorial changes and soft deletions.
                if (Article::withTrashed()->where('image_url', $image)->orWhere('title', $title)->exists()) {
                    continue;
                }

                // A bulk editorial import must not queue a newsletter per story.
                DB::table('articles')->insert([
                    'user_id' => $author->id,
                    'title' => $title,
                    'content' => $content,
                    'category' => $category,
                    'image_url' => $image,
                    'status' => 'published',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        ArticleFeed::invalidate();
    }
}
