<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealProjectsMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_adds_the_real_projects_once_with_images_and_working_pages(): void
    {
        Storage::fake('public');
        $migration = require database_path('migrations/2026_12_18_000001_add_real_projects.php');
        $rows = json_decode(file_get_contents(database_path('data/projects/projects.json')), true);

        // Take them out first, so the test does not depend on what the database already holds.
        Project::query()->whereIn('title', array_column($rows, 'title'))->delete();
        $before = Project::query()->count();

        $migration->up();
        $this->assertSame($before + count($rows), Project::query()->count());

        $migration->up();
        $this->assertSame($before + count($rows), Project::query()->count());

        $project = Project::query()->where('title', $rows[0]['title'])->firstOrFail();
        $this->assertNotNull($project->image_id);
        $this->get(route('projects.show', $project->slug))->assertOk()->assertSee($rows[0]['client']);
    }
}
