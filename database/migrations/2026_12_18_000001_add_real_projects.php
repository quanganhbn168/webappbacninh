<?php

use App\Models\Project;
use App\Models\ProjectCategory;
use Awcodes\Curator\Models\Media;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Thêm các dự án thật của WebApp Bắc Ninh (dữ liệu nằm trong database/data/projects) và ảnh của chúng.
 * Chỉ thêm, không sửa hay xoá: dự án đã có cùng tiêu đề hoặc cùng link thì bỏ qua.
 */
return new class extends Migration
{
    public function up(): void
    {
        $dir = database_path('data/projects');
        $rows = json_decode(file_get_contents($dir.'/projects.json'), true, 512, JSON_THROW_ON_ERROR);
        $order = (int) Project::query()->max('order');

        foreach ($rows as $i => $row) {
            $exists = Project::query()->where('title', $row['title'])
                ->when($row['link'], fn ($query) => $query->orWhere('link', rtrim($row['link'], '/'))->orWhere('link', $row['link']))
                ->exists();

            if ($exists) {
                continue;
            }

            $mediaId = null;
            if ($row['image'] && is_file($file = $dir.'/images/'.$row['image'])) {
                Storage::disk('public')->put($row['image'], file_get_contents($file));
                [$width, $height] = getimagesize($file);
                $mediaId = Media::query()->updateOrCreate(['disk' => 'public', 'path' => $row['image']], [
                    'visibility' => 'public', 'name' => pathinfo($row['image'], PATHINFO_FILENAME), 'ext' => 'webp',
                    'size' => filesize($file), 'type' => 'image/webp', 'width' => $width, 'height' => $height,
                    'alt' => $row['title'], 'title' => $row['title'],
                ])->getKey();
            }

            $category = ProjectCategory::query()->firstOrCreate(['slug' => $row['category_slug']], ['name' => $row['category_name']]);

            Project::query()->create([
                'project_category_id' => $category->getKey(),
                'image_id' => $mediaId,
                'title' => $row['title'],
                'excerpt' => $row['excerpt'],
                'link' => $row['link'],
                'year' => $row['year'],
                'client' => $row['client'],
                'solution' => $row['solution'],
                'results' => $row['results'],
                'deliverables' => $row['deliverables'],
                'is_featured' => $row['is_featured'],
                'is_active' => true,
                'order' => $order + ($i + 1) * 10,
            ]);
        }
    }

    public function down(): void
    {
        // Dự án có thể đã được sửa trong trang quản trị nên không gỡ ngược.
    }
};
