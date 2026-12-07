<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The groups of the services page move from fixed headings into a table edited in the admin. */
return new class extends Migration
{
    private const GROUPS = [
        ['thiet-ke-website', 'Thiết kế website', 'Chọn theo việc website cần làm: giới thiệu năng lực, bán hàng, thu lead hay làm lại bản cũ.', true, false],
        ['phan-mem-tang-truong', 'Phần mềm & tăng trưởng', 'Phần mềm theo quy trình riêng, quản lý khách hàng và đưa khách về website.', false, false],
        ['van-hanh-ha-tang', 'Vận hành & hạ tầng', 'Giữ website chạy ổn định, có nội dung mới và có người chịu trách nhiệm.', false, true],
    ];

    /** The seeded services of the second group, whatever their old section column says. */
    private const SOFTWARE_AND_GROWTH = ['phan-mem', 'crm-booking', 'seo-quang-cao', 'thue-website-tron-goi'];

    public function up(): void
    {
        Schema::create('service_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('shows_themes')->default(false);
            $table->boolean('with_hosting_card')->default(false);
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $ids = [];
        foreach (self::GROUPS as $order => [$slug, $name, $description, $showsThemes, $withHosting]) {
            $ids[$slug] = DB::table('service_groups')->insertGetId([
                'slug' => $slug, 'name' => $name, 'description' => $description,
                'shows_themes' => $showsThemes, 'with_hosting_card' => $withHosting,
                'order' => $order + 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (['services', 'operation_services'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignId('service_group_id')->nullable()->constrained()->restrictOnDelete();
            });
        }

        DB::table('operation_services')->update(['service_group_id' => $ids['van-hanh-ha-tang']]);
        DB::table('services')->where(fn ($query) => $query->where('section', 'general')->orWhereIn('slug', self::SOFTWARE_AND_GROWTH))
            ->update(['service_group_id' => $ids['phan-mem-tang-truong']]);
        DB::table('services')->whereNull('service_group_id')->update(['service_group_id' => $ids['thiet-ke-website']]);

        Schema::table('services', function (Blueprint $table): void {
            $table->dropIndex(['section']);
            $table->dropColumn('section');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->string('section', 20)->default('website')->index();
            $table->dropConstrainedForeignId('service_group_id');
        });
        Schema::table('operation_services', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('service_group_id');
        });
        Schema::dropIfExists('service_groups');
    }
};
