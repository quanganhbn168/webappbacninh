<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Articles are no longer scored; the stored score goes, the rest of `data` and the editing dates stay. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->whereNotNull('data')->update(['data' => DB::raw("JSON_REMOVE(data, '$.seo_score')")]);
    }

    public function down(): void
    {
        // The scores cannot be brought back.
    }
};
