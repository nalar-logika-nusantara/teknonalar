<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ActivityLogService;
use App\Services\ArticleFeed;
use App\Services\ArticleImage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EditionController extends Controller
{
    private function settings(): array
    {
        $row = DB::table('editions')->find(1);
        $settings = json_decode($row->settings ?? '{}', true);
        // Re-check visibility even when the configuration has not changed.
        $settings['highlights'] = ArticleFeed::saved($settings['highlights'] ?? []);
        $settings['revision'] = $row->revision;

        return $settings + ['topics' => [], 'ads' => []];
    }

    public function show()
    {
        $settings = $this->settings();
        unset($settings['revision']);
        $now = now();
        $settings['ads'] = collect($settings['ads'])
            ->filter(fn ($ad) => $ad['enabled']
                && (empty($ad['start']) || Carbon::parse($ad['start'])->lte($now))
                && (empty($ad['end']) || Carbon::parse($ad['end'])->gt($now)))
            ->map(fn ($ad) => array_intersect_key($ad, array_flip(['slot', 'label', 'image', 'url'])))
            ->values();

        return response()->json($settings)->header('Cache-Control', 'no-store');
    }

    public function edit()
    {
        return response()->json($this->settings())->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'highlights' => ['present', 'array', 'list', 'max:5'],
            'highlights.*' => ['integer', 'distinct', Rule::exists(Article::class, 'id')
                ->where('status', 'published')->whereNull('deleted_at')],
            'topics' => ['present', 'array', 'list', 'max:16'],
            'topics.*' => ['required', 'string', 'max:28', 'distinct:ignore_case'],
            'ads' => ['present', 'array', 'list', 'max:3'],
            'ads.*' => ['array:slot,label,image,url,enabled,start,end'],
            'ads.*.slot' => ['required', 'distinct', Rule::in(['home', 'news', 'category'])],
            'ads.*.enabled' => ['required', 'boolean'],
            'ads.*.label' => ['required', 'string', 'max:90'],
            'ads.*.image' => ['required', 'string', 'max:2048', ArticleImage::validateUrl(...)],
            'ads.*.url' => ['required', 'url:https', 'max:2048'],
            'ads.*.start' => ['nullable', 'date_format:Y-m-d\TH:i:s.v\Z'],
            'ads.*.end' => ['nullable', 'date_format:Y-m-d\TH:i:s.v\Z'],
        ], [
            'highlights.*.exists' => 'Artikel sudah tidak tersedia. Muat ulang pilihan redaksi.',
            'ads.*.url.url' => 'Gunakan tautan tujuan HTTPS.',
            'topics.*.distinct' => 'Topik tidak boleh sama.',
        ]);
        foreach ($data['ads'] as $ad) {
            if (!empty($ad['start']) && !empty($ad['end']) && $ad['end'] <= $ad['start']) {
                return response()->json(['message' => 'Waktu selesai harus sesudah waktu mulai.'], 422);
            }
        }

        $revision = $data['revision'];
        unset($data['revision']);
        DB::transaction(function () use ($revision, $data) {
            $updated = DB::table('editions')->where('id', 1)->where('revision', $revision)->update([
                'revision' => $revision + 1,
                'settings' => json_encode($data, JSON_THROW_ON_ERROR),
            ]);
            abort_unless($updated, 409, 'Admin lain sudah menyimpan perubahan. Muat ulang sebelum menyunting lagi.');
            ActivityLogService::logGeneric('update', 'Edition', 1, null, [
                'highlights' => $data['highlights'], 'slots' => array_column($data['ads'], 'slot'),
            ], 'Memperbarui sorotan, topik, dan iklan');
        });

        return $this->edit();
    }
}
