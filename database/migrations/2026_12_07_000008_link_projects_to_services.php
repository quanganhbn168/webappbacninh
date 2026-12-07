<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A project says which services it shows off, so the service pages can list it.
 * The services page now cards every active service, so the per-service card switch goes.
 */
return new class extends Migration
{
    private const LINKS = [
        'website-doanh-nghiep-san-xuat' => ['website-doanh-nghiep'],
        'website-ban-hang-thuong-mai' => ['website-ban-hang'],
        'website-du-lich-va-tour' => ['website-doanh-nghiep'],
        'website-trung-tam-giao-duc' => ['website-doanh-nghiep'],
        'landing-page-chien-dich' => ['landing-page', 'seo-quang-cao'],
        'he-thong-quan-ly-khach-hang' => ['crm-booking', 'phan-mem'],
        'thiet-ke-website-du-lich-hgtrip-nen-tang-gioi-thieu-tour-va-dat-dich-vu-du-lich-truc-tuyen' => ['website-doanh-nghiep'],
    ];

    public function up(): void
    {
        Schema::create('projectables', function (Blueprint $table): void {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->morphs('projectable');
            $table->unique(['project_id', 'projectable_type', 'projectable_id'], 'projectables_unique');
        });

        foreach (self::LINKS as $projectSlug => $serviceSlugs) {
            $projectId = DB::table('projects')->where('slug', $projectSlug)->value('id');

            if (! $projectId) {
                continue;
            }

            foreach (DB::table('services')->whereIn('slug', $serviceSlugs)->pluck('id') as $serviceId) {
                DB::table('projectables')->insert(['project_id' => $projectId, 'projectable_type' => 'App\\Models\\Service', 'projectable_id' => $serviceId]);
            }
        }

        Schema::table('services', function (Blueprint $table): void {
            $table->dropColumn('show_in_grid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projectables');
        Schema::table('services', function (Blueprint $table): void {
            $table->boolean('show_in_grid')->default(true);
        });
    }
};
