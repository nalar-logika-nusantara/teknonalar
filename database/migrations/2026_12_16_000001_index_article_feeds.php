<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->index(['status', 'deleted_at', 'created_at', 'id'], 'articles_latest');
            $table->index(['status', 'deleted_at', 'category', 'created_at', 'id'], 'articles_category');
            $table->index(['status', 'deleted_at', 'is_historically_popular', 'weekly_views_count'], 'articles_weekly');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('articles_latest');
            $table->dropIndex('articles_category');
            $table->dropIndex('articles_weekly');
        });
    }
};
