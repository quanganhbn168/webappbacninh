<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/** The packaged products have no public page any more, so the table and its admin permissions go. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('products');
        DB::table('permissions')->where('name', 'like', '%:Product')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** The removed products are not restored. */
    public function down(): void {}
};
