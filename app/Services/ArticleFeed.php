<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class ArticleFeed
{
    public static function invalidate(): void
    {
        Cache::forever('articles.version', Str::uuid()->toString());
    }

    public static function page(int $page, string $category, string $term, string $sort = 'latest'): LengthAwarePaginator
    {
        $query = self::published();
        if ($sort === 'views') {
            $query->orderByDesc('views_count');
        }
        $query->latest()->orderByDesc('id');

        if ($category !== '') {
            $query->where('category', $category);
        }

        if (in_array(strtoupper($term), ['AI', 'AR', 'VR', 'IT', 'UI', 'UX', 'PC', 'OS', 'IP', 'IOT', 'CPU', 'GPU', 'RAM'], true)) {
            self::matchAcronym($query, strtolower($term));
        } elseif ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $query->where(fn (Builder $q) => $q
                ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("content LIKE ? ESCAPE '!'", [$pattern]));
        }

        $fetch = fn () => $query->paginate(10, ['*'], 'page', $page);
        // Bound cache size and avoid storing visitors' search terms.
        if ($sort !== 'latest' || $term !== '' || $page > 10) {
            return $fetch();
        }

        // Cache only scalar data. Build pagination URLs for the current request.
        $key = 'articles.data.'.Cache::get('articles.version', 'initial').'.'.md5($category).'.'.$page;
        [$items, $total, $perPage] = Cache::remember($key, 120, static function () use ($fetch) {
            $result = $fetch();
            return [$result->getCollection()->toArray(), $result->total(), $result->perPage()];
        });

        return new LengthAwarePaginator($items, $total, $perPage, $page, ['path' => request()->url()]);
    }

    // Match short technology terms as words, so "AI" does not match "selain".
    private static function matchAcronym(Builder $query, string $term): void
    {
        $driver = $query->getConnection()->getDriverName();
        $query->where(function (Builder $q) use ($driver, $term) {
            foreach (['title', 'content'] as $column) {
                if ($driver === 'sqlite') {
                    $q->orWhereRaw("lower(' ' || $column || ' ') GLOB ?", ["*[^a-z0-9_]{$term}[^a-z0-9_]*"]);
                } elseif ($driver === 'sqlsrv') {
                    $q->orWhereRaw("lower(concat(' ', $column, ' ')) LIKE ?", ["%[^a-z0-9_]{$term}[^a-z0-9_]%"]);
                } else {
                    $operator = $driver === 'pgsql' ? '~' : 'REGEXP';
                    $q->orWhereRaw("lower($column) $operator ?", ["(^|[^a-z0-9_]){$term}([^a-z0-9_]|$)"]);
                }
            }
        });
    }

    public static function saved(array $ids)
    {
        return self::published()->whereIn('id', $ids)->get()
            ->sortBy(fn (Article $article) => array_search($article->id, $ids))->values();
    }

    public static function popular(string $category = ''): array
    {
        $key = 'articles.popular.data.'.Cache::get('articles.version', 'initial').'.'.$category;
        return Cache::remember($key, 300, fn () => self::published()
            ->addSelect('weekly_views_count')
            ->when($category !== '', fn (Builder $query) => $query->where('category', $category))
            ->where('is_historically_popular', false)
            ->orderByDesc('weekly_views_count')->latest()->orderByDesc('id')
            ->limit(10)->get()->toArray());
    }

    private static function published(): Builder
    {
        return Article::query()->with('user:id,name')
            ->where('status', 'published')
            ->select(['id', 'title', 'category', 'image_url', 'user_id', 'created_at', 'views_count'])
            ->selectRaw('SUBSTR(content, 1, 190) AS excerpt');
    }
}
