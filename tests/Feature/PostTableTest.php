<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PostTableTest extends TestCase
{
    use DatabaseTransactions;

    public function test_switches_publish_and_feature_an_article_from_the_list(): void
    {
        $draft = $this->article(false);
        $page = $this->list($this->admin());

        $page->call('updateTableColumnState', 'is_published', (string) $draft->id, true);
        $this->assertTrue($draft->refresh()->isLive());
        $page->call('updateTableColumnState', 'is_featured', (string) $draft->id, true);
        $this->assertTrue($draft->refresh()->is_featured);
        $page->call('updateTableColumnState', 'is_published', (string) $draft->id, false);
        $this->assertFalse($draft->refresh()->is_published);
    }

    public function test_tabs_split_live_scheduled_and_draft_articles(): void
    {
        $articles = [
            'published' => $this->article(true, now()->subMinute()),
            'scheduled' => $this->article(true, now()->addDay()),
            'draft' => $this->article(false),
        ];

        foreach ($articles as $tab => $article) {
            $this->list($this->admin())->set('activeTab', $tab)->searchTable('Bài bảng')
                ->assertCanSeeTableRecords([$article])
                ->assertCanNotSeeTableRecords(array_values(array_diff_key($articles, [$tab => 1])));
        }
    }

    public function test_bulk_publish_goes_out_now_and_keeps_the_date_of_articles_already_out(): void
    {
        $this->travelTo(now()->startOfSecond());
        $draft = $this->article(false);
        $scheduled = $this->article(true, now()->addDay());
        $former = $this->article(false, now()->subMonth());
        $live = $this->article(true, now()->subYear());

        $this->list($this->admin())->callTableBulkAction('publish', [$draft, $scheduled, $former, $live], ['published_at' => null])
            ->assertHasNoTableBulkActionErrors();

        $this->assertEquals(now(), $draft->refresh()->published_at);
        $this->assertEquals(now(), $scheduled->refresh()->published_at);
        $this->assertEquals(now()->subMonth(), $former->refresh()->published_at);
        $this->assertEquals(now()->subYear(), $live->refresh()->published_at);
        $this->assertTrue($draft->isLive() && $scheduled->isLive() && $former->isLive() && $live->isLive());
    }

    public function test_bulk_schedule_sets_the_time_but_never_takes_down_a_live_article(): void
    {
        $draft = $this->article(false);
        $live = $this->article(true, now()->subYear());
        $time = now()->addDays(2)->startOfMinute();

        $this->list($this->admin())->callTableBulkAction('publish', [$draft, $live], ['published_at' => $time->format('Y-m-d H:i:s')])
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue($draft->refresh()->is_published);
        $this->assertEquals($time, $draft->published_at);
        $this->assertTrue($live->refresh()->isLive());

        $this->list($this->admin())->callTableBulkAction('publish', [$draft], ['published_at' => now()->subDay()->format('Y-m-d H:i:s')])
            ->assertHasTableBulkActionErrors(['published_at']);
    }

    public function test_bulk_actions_change_status_category_and_author(): void
    {
        $admin = $this->admin();
        $category = PostCategory::create(['name' => 'Danh mục '.Str::random(8), 'is_active' => true]);
        $posts = collect([$this->article(true, now()->subMinute()), $this->article(true, now()->subMinute())]);
        $all = fn (string $key, mixed $value) => $posts->each(fn (Post $post) => $this->assertEquals($value, $post->refresh()->{$key}, $key));

        $this->list($admin)->callTableBulkAction('feature', $posts);
        $all('is_featured', true);
        $this->list($admin)->callTableBulkAction('unfeature', $posts);
        $all('is_featured', false);
        $this->list($admin)->callTableBulkAction('unpublish', $posts);
        $all('is_published', false);
        $this->list($admin)->callTableBulkAction('changeCategory', $posts, ['category_id' => $category->id])->assertHasNoTableBulkActionErrors();
        $all('category_id', $category->id);
        $this->list($admin)->callTableBulkAction('changeAuthor', $posts, ['user_id' => $admin->id])->assertHasNoTableBulkActionErrors();
        $all('user_id', $admin->id);

        // A customer account cannot be made an author.
        $this->list($admin)->callTableBulkAction('changeAuthor', $posts, ['user_id' => User::factory()->create()->id])
            ->assertHasTableBulkActionErrors(['user_id']);
        $all('user_id', $admin->id);
    }

    public function test_a_writer_cannot_publish_feature_or_reassign_from_the_list(): void
    {
        $role = Role::findOrCreate('writer-'.Str::random(8), 'admin');
        foreach (['ViewAny:Post', 'View:Post', 'Create:Post', 'Update:Post'] as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'admin'));
        }
        $writer = User::factory()->create();
        $writer->assignRole($role);
        $draft = $this->article(false);
        $draft->update(['user_id' => $writer->id]);

        $page = $this->list($writer)->assertCanSeeTableRecords([$draft]);
        $this->assertSame([], $page->instance()->getCachedTabs());
        foreach (['publish', 'unpublish', 'feature', 'unfeature', 'changeAuthor'] as $action) {
            $page->assertTableBulkActionHidden($action);
        }
        $page->assertTableBulkActionVisible('changeCategory');

        foreach (['is_published', 'is_featured'] as $column) {
            $page->call('updateTableColumnState', $column, (string) $draft->id, true);
            $this->assertFalse($draft->refresh()->{$column});
        }
    }

    public function test_switches_need_the_permission_to_edit_articles(): void
    {
        $role = Role::findOrCreate('viewer-'.Str::random(8), 'admin');
        foreach (['ViewAny:Post', 'Publish:Post', 'ManageAll:Post'] as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'admin'));
        }
        $viewer = User::factory()->create();
        $viewer->assignRole($role);
        $draft = $this->article(false);

        $page = $this->list($viewer)->assertCanSeeTableRecords([$draft]);
        $page->call('updateTableColumnState', 'is_published', (string) $draft->id, true);
        $this->assertFalse($draft->refresh()->is_published);
        $page->callTableBulkAction('feature', [$draft]);
        $this->assertFalse($draft->refresh()->is_featured);
    }

    private function list(User $user): Testable
    {
        return Livewire::actingAs($user, 'admin')->test(ListPosts::class);
    }

    private function article(bool $published, mixed $date = null): Post
    {
        return Post::create(['title' => 'Bài bảng '.Str::random(10), 'content' => '<p>Test</p>', 'is_published' => $published, 'published_at' => $date]);
    }

    private function admin(): User
    {
        return User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }
}
