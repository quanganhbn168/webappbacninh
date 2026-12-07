<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Price groups used to be the PricingGroup enum, so a new group meant a code change.
 * They are now rows the admin edits; existing plans keep their group.
 */
return new class extends Migration
{
    /** @var array<int, array{0: string, 1: string, 2: bool}> slug, name, shown as a tab of /bang-gia */
    private const GROUPS = [
        ['website', 'Thiết kế Website & WaaS', true],
        ['software', 'CRM & Phần mềm', true],
        ['hosting', 'Hosting / Domain / Email', true],
        ['care', 'Hạ tầng & Bảo trì', true],
        ['addon', 'Dịch vụ bổ sung', false],
        ['hosting_addon', 'Add-on Hosting (trang Hosting)', false],
    ];

    public function up(): void
    {
        Schema::create('pricing_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('name');
            $table->boolean('is_tab')->default(false);
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach (self::GROUPS as $order => [$slug, $name, $isTab]) {
            DB::table('pricing_groups')->insert([
                'slug' => $slug, 'name' => $name, 'is_tab' => $isTab, 'order' => $order + 1,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->foreignId('pricing_group_id')->nullable()->after('id')->constrained('pricing_groups')->restrictOnDelete();
        });

        DB::table('pricing_groups')->get()->each(
            fn (object $group) => DB::table('pricing_plans')->where('group', $group->slug)->update(['pricing_group_id' => $group->id])
        );

        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->dropIndex(['group']);
            $table->dropColumn('group');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->string('group', 30)->nullable()->index()->after('id');
        });

        DB::table('pricing_groups')->get()->each(
            fn (object $group) => DB::table('pricing_plans')->where('pricing_group_id', $group->id)->update(['group' => $group->slug])
        );

        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pricing_group_id');
        });

        Schema::dropIfExists('pricing_groups');
    }
};
