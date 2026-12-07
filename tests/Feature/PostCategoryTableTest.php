<?php

namespace Tests\Feature;

use App\Filament\Resources\PostCategories\Pages\ListPostCategories;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class PostCategoryTableTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_list_shows_only_the_name_and_a_visibility_toggle(): void
    {
        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
        $category = PostCategory::query()->create(['name' => 'Danh mục thử', 'is_active' => true]);

        $page = Livewire::actingAs($admin, 'admin')->test(ListPostCategories::class);

        $this->assertSame(['name', 'is_active'], array_keys($page->instance()->getTable()->getColumns()));

        $page->call('updateTableColumnState', 'is_active', (string) $category->getKey(), false);
        $this->assertFalse($category->fresh()->is_active);
    }
}
