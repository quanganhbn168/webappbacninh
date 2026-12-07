<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The "Nội dung số" article category becomes "Phần mềm & WebApp"; the old address is not kept. */
return new class extends Migration
{
    public function up(): void
    {
        $category = DB::table('post_categories')->where('slug', 'noi-dung')->first();

        if (! $category || DB::table('slugs')->where('key', 'phan-mem-webapp')->exists()) {
            return;
        }

        DB::table('post_categories')->where('id', $category->id)->update(['name' => 'Phần mềm & WebApp', 'slug' => 'phan-mem-webapp']);
        DB::table('slugs')->where('key', 'noi-dung')->where('reference_type', 'App\\Models\\PostCategory')->update(['key' => 'phan-mem-webapp']);
    }

    public function down(): void {}
};
