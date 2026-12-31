<?php

namespace Tests\Feature;

use App\Models\ContentChange;
use App\Models\Page;
use App\Models\Post;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\ThemeFeature;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** An AI changes projects, services, prices and page headings: shown first, written only after the owner agreed. */
class SiteContentApiTest extends TestCase
{
    use DatabaseTransactions;

    private const API = '/api/seo-bridge/v1/content';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.seo_bridge.token' => 'a-token-for-the-test']);
        $this->withToken('a-token-for-the-test');
    }

    public function test_nobody_gets_in_without_the_token(): void
    {
        foreach (['Bearer wrong', ''] as $header) {
            $this->withHeader('Authorization', $header);
            $this->getJson(self::API)->assertUnauthorized();
            $this->postJson(self::API.'/preview')->assertUnauthorized();
            $this->postJson(self::API.'/apply')->assertUnauthorized();
        }
    }

    public function test_an_ai_reads_what_the_site_shows_in_the_order_visitors_see_it(): void
    {
        Project::query()->update(['is_featured' => false]);
        $first = $this->project(['is_featured' => true, 'order' => 0]);
        $hidden = $this->project(['is_active' => false, 'is_featured' => true, 'order' => 0]);

        $types = collect($this->getJson(self::API)->assertOk()->json('types'))->keyBy('type');
        $this->assertSame(['project', 'service', 'price', 'template', 'page'], $types->keys()->all());
        $projects = collect($types['project']['items']);
        $this->assertSame((string) $first->id, $projects->first()['key']);
        $this->assertSame([$first->title, $first->url, true, true], array_values(array_intersect_key($projects->first(), array_flip(['title', 'url', 'is_active', 'is_featured']))));
        $this->assertFalse($projects->firstWhere('key', (string) $hidden->id)['is_active']);
        // The first card of the projects page is the one the AI was told comes first.
        $this->assertSame(1, preg_match('#data-catalog-item [^>]*data-title="([^"]*)"#', $this->get('/du-an')->assertOk()->getContent(), $card));
        $this->assertSame($first->title, html_entity_decode($card[1], ENT_QUOTES));

        $this->assertCount(1, $this->getJson(self::API.'/price')->assertOk()->json('types'));
        $fields = collect($this->getJson(self::API."/project/{$first->id}")->assertOk()->json('fields'))->keyBy('field');
        $this->assertSame($first->title, $fields['title']['value']);
        $this->assertSame('required|string|max:255', $fields['title']['accepts']);
        $this->assertArrayNotHasKey('slug', $fields->all());

        // Never "not found": that is how SEO Factory knows a website without this.
        $this->getJson(self::API.'/user')->assertConflict();
        $this->getJson(self::API.'/project/99999999')->assertConflict();
        $this->getJson(self::API.'/page/khong-co')->assertConflict();
    }

    public function test_a_change_is_shown_first_and_written_only_with_its_code(): void
    {
        $project = $this->project(['title' => 'Tên cũ', 'order' => 5]);

        $shown = $this->preview([['type' => 'project', 'key' => (string) $project->id, 'fields' => ['title' => 'Tên mới', 'order' => 5]]])->assertOk();
        // What stays as it is does not count as a change.
        $this->assertSame([['field' => 'title', 'label' => 'Tên dự án', 'before' => 'Tên cũ', 'after' => 'Tên mới']], $shown->json('changes.0.fields'));
        $this->assertSame('Tên cũ', $project->refresh()->title);

        $this->apply('khong-co-ma-nay')->assertConflict();
        $this->assertSame('Tên cũ', $project->refresh()->title);

        $this->apply($shown->json('review_code'))->assertOk()->assertJsonPath('urls', [$project->url]);
        $this->assertSame('Tên mới', $project->refresh()->title);
        $this->get($project->url)->assertOk()->assertSee('Tên mới');

        // Put back by hand in the admin: the old yes does not count a second time.
        $project->update(['title' => 'Tên cũ']);
        $this->apply($shown->json('review_code'))->assertConflict();
        $this->assertSame('Tên cũ', $project->refresh()->title);
        $this->assertSame('claude', ContentChange::query()->applied()->firstOrFail()->agent);
    }

    public function test_an_edit_made_in_the_admin_meanwhile_is_not_overwritten(): void
    {
        [$one, $two] = [$this->project(['client' => 'A']), $this->project(['client' => 'B'])];
        $code = $this->preview([
            ['type' => 'project', 'key' => (string) $one->id, 'fields' => ['client' => 'A2']],
            ['type' => 'project', 'key' => (string) $two->id, 'fields' => ['client' => 'B2']],
        ])->json('review_code');
        $two->update(['client' => 'Sửa tay']);

        $this->apply($code)->assertConflict();
        // All or nothing.
        $this->assertSame(['A', 'Sửa tay'], [$one->refresh()->client, $two->refresh()->client]);
    }

    public function test_a_code_runs_out_and_forgotten_changes_are_cleared_away(): void
    {
        $project = $this->project(['client' => 'A']);
        $change = [['type' => 'project', 'key' => (string) $project->id, 'fields' => ['client' => 'B']]];
        $code = $this->preview($change)->json('review_code');

        $this->travel(ContentChange::WAITS_HOURS + 1)->hours();
        $this->apply($code)->assertConflict();
        $this->assertSame('A', $project->refresh()->client);

        $this->preview($change)->assertOk();
        $this->assertFalse(ContentChange::query()->where('review_code', $code)->exists());
    }

    public function test_the_limits_of_the_admin_forms_hold_and_every_mistake_is_told(): void
    {
        $project = $this->project();
        $service = Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail();
        $plan = PricingPlan::query()->firstOrFail();

        $answer = $this->preview([
            ['type' => 'project', 'key' => (string) $project->id, 'fields' => ['title' => '', 'link' => 'javascript:alert(1)', 'year' => 1890]],
            ['type' => 'price', 'key' => (string) $plan->id, 'fields' => ['price' => str_repeat('1', 61), 'features' => ['Có tên miền', '']]],
            ['type' => 'service', 'key' => (string) $service->id, 'fields' => ['problems' => [['title' => 'Chậm', 'icon' => 'khong-co-icon'], ['text' => 'Thiếu tên']]]],
            ['type' => 'project', 'key' => (string) $this->project()->id, 'fields' => ['slug' => 'dia-chi-khac', 'code' => 'X1']],
        ])->assertUnprocessable();

        $this->assertEqualsCanonicalizing([
            'changes.0.title', 'changes.0.link', 'changes.0.year', 'changes.1.price', 'changes.1.features.1',
            'changes.2.problems.0.icon', 'changes.2.problems.1.title', 'changes.3.slug', 'changes.3.code',
        ], array_keys($answer->json('errors')));
        $this->assertStringContainsString("project {$project->id}", $answer->json('errors')['changes.0.title'][0]);
        $this->assertSame(0, ContentChange::query()->count());
    }

    public function test_only_what_is_listed_can_be_changed(): void
    {
        $post = Post::query()->firstOrFail();
        $this->preview([['type' => 'post', 'key' => (string) $post->id, 'fields' => ['title' => 'x']]])->assertConflict();
        $this->preview([['type' => 'project', 'key' => '99999999', 'fields' => ['title' => 'x']]])->assertConflict();
        $this->preview([])->assertUnprocessable();

        $project = $this->project(['client' => 'A']);
        $same = ['type' => 'project', 'key' => (string) $project->id, 'fields' => ['client' => 'A']];
        $this->preview([$same])->assertConflict();
        // Twice in one list: which of the two is meant is anybody's guess.
        $this->preview([['fields' => ['client' => 'B']] + $same, ['fields' => ['client' => 'C']] + $same])->assertConflict();
        $this->assertSame(0, ContentChange::query()->count());
    }

    public function test_hiding_a_project_takes_it_off_the_site_and_its_address_leads_to_the_list(): void
    {
        $sample = $this->project(['is_featured' => true, 'order' => 0]);
        $post = Post::query()->published()->firstOrFail();
        $post->update(['content' => '<p>Xem <a href="'.$sample->url.'">dự án này</a>.</p>']);
        $this->get('/du-an')->assertSee($sample->title);

        $shown = $this->preview([['type' => 'project', 'key' => (string) $sample->id, 'fields' => ['is_active' => false]]])->assertOk();
        $this->assertSame([$post->url], $shown->json('changes.0.linked_from'));
        $this->apply($shown->json('review_code'))->assertOk();

        $this->get('/du-an')->assertOk()->assertDontSee($sample->title);
        $this->get('/')->assertOk()->assertDontSee($sample->title);
        // Shown again later, the address must work at once, so browsers may not keep the redirect.
        $this->get($sample->url)->assertStatus(302)->assertRedirect('/du-an');
        $this->post($sample->url)->assertStatus(405);

        $back = $this->preview([['type' => 'project', 'key' => (string) $sample->id, 'fields' => ['is_active' => true]]]);
        $this->assertArrayNotHasKey('linked_from', $back->json('changes.0'));
        $this->apply($back->json('review_code'))->assertOk();
        $this->get($sample->url)->assertOk()->assertSee($sample->title);
    }

    public function test_a_hidden_service_leads_to_the_list_and_an_unknown_one_is_not_found(): void
    {
        $service = Service::create(['title' => 'Dịch vụ thử', 'slug' => 'dich-vu-thu-an', 'is_active' => false]);

        $this->get($service->url)->assertStatus(302)->assertRedirect('/dich-vu');
        $this->get('/dich-vu/khong-co-dich-vu-nay')->assertNotFound();
        $this->get('/du-an/khong-co-du-an-nay')->assertNotFound();
    }

    public function test_a_price_changes_wherever_the_plan_is_shown(): void
    {
        $plan = PricingPlan::query()->where('name', 'Website Doanh nghiệp B2B')->firstOrFail();
        $code = $this->preview([['type' => 'price', 'key' => (string) $plan->id, 'fields' => ['price' => '7.654.321đ', 'features' => ['Hạng mục riêng của lần thử']]]])->json('review_code');
        $this->get('/dich-vu/website-doanh-nghiep')->assertDontSee('7.654.321đ');

        $this->apply($code)->assertOk();
        foreach (['/dich-vu/website-doanh-nghiep', '/dich-vu/website-noi-that', '/'] as $page) {
            $this->get($page)->assertSee('7.654.321đ')->assertSee('Hạng mục riêng của lần thử');
        }
        $this->get('/bang-gia')->assertSee('Từ 7.654.321đ');
    }

    public function test_a_plan_says_what_it_is_the_price_of(): void
    {
        $service = Service::create(['title' => 'Dịch vụ thử giá', 'slug' => 'dich-vu-thu-gia', 'is_active' => true]);
        $plan = PricingPlan::create(['service_id' => $service->id, 'name' => 'Cơ bản', 'price' => '1.000.000đ']);
        // Shown on seven pages, it still says the one service it belongs to.
        $shared = PricingPlan::query()->where('name', 'Website Doanh nghiệp B2B')->firstOrFail();

        $titles = collect($this->getJson(self::API.'/price')->json('types.0.items'))->pluck('title', 'key');
        $this->assertSame('Dịch vụ thử giá: Cơ bản', $titles[$plan->id]);
        $this->assertSame('Website doanh nghiệp: Website Doanh nghiệp B2B', $titles[$shared->id]);
    }

    public function test_a_page_heading_changes_at_once_also_for_a_page_nobody_edited_yet(): void
    {
        Page::query()->where('key', 'about')->delete();
        Cache::forget(Page::cacheKey('about'));
        $this->get('/gioi-thieu')->assertOk();

        $code = $this->preview([
            ['type' => 'page', 'key' => 'about', 'fields' => ['banner_title' => 'Tiêu đề của lần thử', 'meta_description' => 'Mô tả của lần thử']],
        ])->assertOk()->json('review_code');
        $this->assertFalse(Page::query()->where('key', 'about')->exists());

        $this->apply($code)->assertOk();
        $this->get('/gioi-thieu')->assertSee('Tiêu đề của lần thử')->assertSee('Mô tả của lần thử');

        // This page is kept in the cache by now, and still changes at once.
        $again = $this->preview([['type' => 'page', 'key' => 'about', 'fields' => ['banner_title' => 'Tiêu đề lần hai']]])->json('review_code');
        $this->apply($again)->assertOk();
        $this->get('/gioi-thieu')->assertSee('Tiêu đề lần hai')->assertDontSee('Tiêu đề của lần thử');
    }

    /** A visitor who comes in between would put the old text back into the cache, where it stays for good. */
    public function test_the_cached_page_is_dropped_only_once_the_change_can_be_read(): void
    {
        $key = Page::cacheKey('contact');
        $page = Page::query()->where('key', 'contact')->firstOrFail();
        Cache::forever($key, $page);

        DB::transaction(function () use ($page, $key): void {
            $page->update(['banner_title' => 'Tiêu đề mới']);
            $this->assertTrue(Cache::has($key));
        });
        $this->assertFalse(Cache::has($key));
    }

    public function test_the_blocks_of_a_service_page_change_and_nothing_harmful_is_printed(): void
    {
        $service = Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail();
        $simple = Service::create(['title' => 'Dịch vụ đơn giản thử', 'slug' => 'dich-vu-don-gian-thu', 'is_active' => true]);
        $faqs = [['a' => 'Trả lời của lần thử', 'q' => 'Câu hỏi của lần thử?']];

        // The same blocks with their parts named in another order are no change.
        $sameProblems = array_map(fn (array $card): array => array_reverse($card, true), $service->problems);
        $this->assertNotSame(json_encode($service->problems), json_encode($sameProblems));

        $code = $this->preview([
            ['type' => 'service', 'key' => (string) $service->id, 'fields' => ['faqs' => $faqs, 'problems' => $sameProblems]],
            ['type' => 'service', 'key' => (string) $simple->id, 'fields' => ['content' => '<p>Đoạn mới</p><script>alert(1)</script>']],
        ])->assertOk()->json('review_code');
        $this->assertSame(['faqs'], array_keys(ContentChange::query()->sole()->changes[0]['after']));

        $this->apply($code)->assertOk();
        $this->get($service->url)->assertSee('Câu hỏi của lần thử?')->assertSee('Trả lời của lần thử');
        $this->get($simple->url)->assertSee('Đoạn mới')->assertDontSee('alert(1)', false);
    }

    public function test_a_change_can_be_taken_back_after_the_owner_agrees_again(): void
    {
        $project = $this->project(['client' => null, 'results' => ['Một', 'Hai'], 'is_featured' => true]);
        $code = $this->preview([['type' => 'project', 'key' => (string) $project->id, 'fields' => ['client' => 'Khách A', 'results' => ['Ba'], 'is_featured' => false]]])->json('review_code');
        // What was only shown never happened, so there is nothing to take back.
        $project->update(['client' => 'Sửa tay']);
        $this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => ContentChange::query()->sole()->id])->assertConflict();
        $project->update(['client' => null]);
        $id = $this->apply($code)->json('id');

        $this->assertSame([$id, 'claude'], array_values(array_intersect_key($this->getJson(self::API.'/project')->json('recent_changes.0'), array_flip(['id', 'by']))));
        $back = $this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $id])->assertOk();
        $this->assertSame('Khách A', $project->refresh()->client);

        $this->apply($back->json('review_code'))->assertOk();
        $project->refresh();
        $this->assertSame([null, ['Một', 'Hai'], true], [$project->client, $project->results, $project->is_featured]);
    }

    public function test_pictures_are_sent_first_then_put_on_the_page_like_any_other_change(): void
    {
        $old = $this->picture('anh-cu');
        [$cover, $inside] = [$this->picture('anh-dai-dien'), $this->picture('anh-ben-trong')];
        $project = $this->project(['image_id' => $old['media_id'], 'gallery' => null]);

        $shown = $this->preview([['type' => 'project', 'key' => (string) $project->id, 'fields' => [
            'image_id' => $cover['media_id'], 'gallery' => [$inside['media_id'], $cover['media_id']],
        ]]])->assertOk();
        // The owner is shown pictures, not numbers, and the old one among them.
        $this->assertSame([$old, $cover, $inside], $shown->json('changes.0.pictures'));
        $this->get($project->url)->assertDontSee('anh-ben-trong');

        $id = $this->apply($shown->json('review_code'))->assertOk()->json('id');
        $this->get($project->url)->assertSeeInOrder(['anh-ben-trong', 'anh-dai-dien']);
        $entry = $this->getJson(self::API."/project/{$project->id}")->assertOk();
        $this->assertSame([$cover, $inside], $entry->json('pictures'));
        $this->assertSame(['gallery', 'image_id'], collect($entry->json('fields'))->where('picture', true)->pluck('field')->sort()->values()->all());

        $back = $this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $id])->assertOk();
        $this->apply($back->json('review_code'))->assertOk();
        $this->assertSame([$old['media_id'], null], [$project->refresh()->image_id, $project->gallery]);
    }

    public function test_services_and_page_headings_take_pictures_too(): void
    {
        $picture = $this->picture('anh-moi');
        $service = Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail();

        $code = $this->preview([
            ['type' => 'service', 'key' => (string) $service->id, 'fields' => ['image_id' => $picture['media_id'], 'secondary_image_id' => $picture['media_id']]],
            ['type' => 'page', 'key' => 'about', 'fields' => ['banner_image_id' => $picture['media_id'], 'og_image_id' => $picture['media_id']]],
        ])->assertOk()->json('review_code');
        $this->apply($code)->assertOk();

        $this->assertSame([$picture['media_id'], $picture['media_id']], [$service->refresh()->image_id, $service->secondary_image_id]);
        $this->get('/gioi-thieu')->assertOk()->assertSee('<meta property="og:image" content="'.url($picture['url']).'"', false);
    }

    public function test_only_pictures_of_the_library_are_taken(): void
    {
        $picture = $this->picture('anh-moi')['media_id'];
        $paper = Media::create(['disk' => 'public', 'path' => 'bao-gia.pdf', 'name' => 'bao-gia', 'type' => 'application/pdf', 'ext' => 'pdf'])->id;
        $project = $this->project();
        $change = fn (array $fields): array => [['type' => 'project', 'key' => (string) $project->id, 'fields' => $fields]];

        foreach ([['image_id' => 99999999], ['image_id' => $paper], ['image_id' => 'https://la.vn/anh.png'], ['gallery' => [$picture, 99999999]], ['gallery' => [$picture, $picture]], ['gallery' => $picture]] as $fields) {
            $this->preview($change($fields))->assertUnprocessable();
        }

        // Deleted from the library while the owner was thinking.
        $code = $this->preview($change(['client' => 'Khách A', 'gallery' => [$picture]]))->assertOk()->json('review_code');
        Media::query()->whereKey($picture)->delete();
        $this->apply($code)->assertConflict();
        $this->assertSame([null, null], [$project->refresh()->client, $project->gallery]);
    }

    public function test_a_new_project_is_shown_first_and_gets_its_address_when_it_is_written(): void
    {
        $picture = $this->picture('anh-du-an');
        $category = ProjectCategory::query()->firstOrFail();

        $types = collect($this->getJson(self::API)->json('types'));
        $this->assertSame(['project', 'price', 'template'], $types->where('can_add', true)->pluck('type')->all());
        $form = $this->getJson(self::API.'/project/new')->assertOk();
        $this->assertSame(['title', 'excerpt', 'project_category_id'], $form->json('required'));
        $this->assertSame($category->name, collect($form->json('fields'))->firstWhere('field', 'project_category_id')['options'][$category->id]);

        $missing = $this->preview([['type' => 'project', 'key' => 'new', 'fields' => ['client' => 'Khách A']]])->assertUnprocessable();
        $this->assertSame(['changes.0.title', 'changes.0.excerpt', 'changes.0.project_category_id'], array_keys($missing->json('errors')));
        $this->preview([['type' => 'project', 'key' => 'new', 'fields' => ['title' => 'X', 'excerpt' => 'Y', 'project_category_id' => 99999999]]])->assertJsonValidationErrors('changes.0.project_category_id');

        $before = Project::query()->count();
        $shown = $this->preview([['type' => 'project', 'key' => 'new', 'fields' => $fields = [
            'title' => 'Website của lần thử thêm', 'excerpt' => 'Mô tả của lần thử thêm.', 'project_category_id' => $category->id, 'image_id' => $picture['media_id'],
        ]]])->assertOk();
        $this->assertSame([null, 'Website của lần thử thêm', [$picture]], [$shown->json('changes.0.url'), $shown->json('changes.0.title'), $shown->json('changes.0.pictures')]);
        // What nobody said is told as well: it will be visible at once.
        $this->assertTrue(collect($shown->json('changes.0.fields'))->firstWhere('field', 'is_active')['after']);
        // The group goes by its name in front of the owner, not by its number.
        $this->assertSame($category->name, collect($shown->json('changes.0.fields'))->firstWhere('field', 'project_category_id')['options'][$category->id]);
        $this->assertSame($before, Project::query()->count());

        $done = $this->apply($shown->json('review_code'))->assertOk();
        $project = Project::query()->where('title', $fields['title'])->sole();
        $this->assertSame(['website-cua-lan-thu-them', [$project->url]], [$project->slug, $done->json('urls')]);
        $this->assertNotEmpty($project->code);
        $this->get($project->url)->assertOk()->assertSee('Mô tả của lần thử thêm.')->assertSee('anh-du-an');
        $this->get('/du-an')->assertSee($fields['title']);
        $this->apply($shown->json('review_code'))->assertConflict();
        $this->assertSame($before + 1, Project::query()->count());

        // Taking it back hides it: nothing is ever deleted.
        $this->assertSame(['Website của lần thử thêm: thêm mới'], $this->getJson(self::API)->json('recent_changes.0.changed'));
        $back = $this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $done->json('id')])->assertOk();
        $this->apply($back->json('review_code'))->assertOk();
        $this->assertFalse($project->refresh()->is_active);
        $this->get($project->url)->assertRedirect('/du-an');
    }

    public function test_the_same_project_is_not_added_twice(): void
    {
        $new = fn (string $title, array $more = []): array => ['type' => 'project', 'key' => 'new', 'fields' => $more + ['title' => $title, 'excerpt' => 'Mô tả.', 'project_category_id' => ProjectCategory::query()->value('id')]];
        $this->project(['title' => 'Đã có rồi', 'is_active' => false]);
        $this->preview([$new('Đã có rồi')])->assertJsonValidationErrors('changes.0.title');

        // Asked for in two chats, agreed to in both.
        [$first, $second] = [$this->preview([$new('Dự án A')])->json('review_code'), $this->preview([$new('Dự án A')])->json('review_code')];
        $this->apply($first)->assertOk();
        $this->apply($second)->assertConflict();
        $this->assertSame(1, Project::query()->where('title', 'Dự án A')->count());

        // Several new ones at once are fine, one of them hidden from the start.
        $this->apply($this->preview([$new('Dự án B'), $new('Dự án C', ['is_active' => false])])->assertOk()->json('review_code'))->assertOk();
        $this->assertSame([true, false], Project::query()->whereIn('title', ['Dự án B', 'Dự án C'])->orderBy('title')->get()->map->is_active->all());

        foreach (['service', 'page'] as $type) {
            $this->preview([['type' => $type, 'key' => 'new', 'fields' => ['title' => 'X']]])->assertConflict();
        }
    }

    public function test_a_new_plan_stands_on_its_service_the_others_and_the_comparison_after_one_yes(): void
    {
        $service = Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail();
        $other = Service::query()->where('slug', 'website-noi-that')->firstOrFail();
        $comparison = $service->comparison;

        $form = collect($this->getJson(self::API.'/price/new')->assertOk()->assertJsonPath('required', ['service_id', 'name', 'price'])->json('fields'))->keyBy('field');
        $this->assertSame($service->name, $form['service_id']['options'][$service->id]);
        $this->assertSame(
            ['changes.0.service_id', 'changes.0.name', 'changes.0.price'],
            array_keys($this->preview([['type' => 'price', 'key' => 'new', 'fields' => ['summary' => 'X']]])->assertUnprocessable()->json('errors')),
        );

        $shown = $this->preview([['type' => 'price', 'key' => 'new', 'fields' => [
            'service_id' => $service->id, 'name' => 'Gói của lần thử', 'price' => '5.432.100đ', 'order' => 3, 'also_service_ids' => [$other->id],
            'comparison_answers' => [['label' => 'Form nhận khách', 'answer' => 'Một form thử'], ['label' => 'Điều so sánh mới', 'answer' => 'Có']],
        ]]])->assertOk();
        $this->assertSame("{$service->name}: Gói của lần thử", $shown->json('changes.0.title'));
        $this->get($service->url)->assertDontSee('Gói của lần thử');
        $this->assertSame($comparison, $service->refresh()->comparison);

        $done = $this->apply($shown->json('review_code'))->assertOk();
        $plan = PricingPlan::query()->where('name', 'Gói của lần thử')->sole();
        $this->assertEqualsCanonicalizing([$service->id, $other->id], $plan->services()->pluck('services.id')->all());
        foreach ([$service->url, $other->url, '/bang-gia'] as $page) {
            $this->get($page)->assertOk()->assertSee('Gói của lần thử');
        }
        $this->get($service->url)->assertSee('Một form thử')->assertSee('Điều so sánh mới');

        // The columns of the other plans stay as they were.
        $old = PricingPlan::query()->where('name', 'Website Doanh nghiệp B2B')->firstOrFail();
        $this->assertSame(
            array_map(fn (array $row): ?string => $row['values']["p{$old->id}"] ?? null, $comparison),
            array_map(fn (array $row): ?string => $row['values']["p{$old->id}"] ?? null, array_slice($service->refresh()->comparison, 0, count($comparison))),
        );
        $entry = collect($this->getJson(self::API."/price/{$plan->id}")->json('fields'))->pluck('value', 'field');
        $this->assertSame([[$other->id], $service->id], [$entry['also_service_ids'], $entry['service_id']]);
        $this->assertContains(['label' => 'Form nhận khách', 'answer' => 'Một form thử'], $entry['comparison_answers']);

        $back = $this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $done->json('id')])->assertOk();
        $this->apply($back->json('review_code'))->assertOk();
        $this->assertFalse($plan->refresh()->is_active);
        $this->get($service->url)->assertDontSee('Gói của lần thử')->assertDontSee('Một form thử');
    }

    public function test_a_plan_is_not_added_twice_to_a_service_but_two_services_may_use_one_name(): void
    {
        [$one, $two] = Service::query()->whereIn('slug', ['hosting', 'vps'])->orderBy('id')->pluck('id')->all();
        $new = fn (int $service): array => ['type' => 'price', 'key' => 'new', 'fields' => ['service_id' => $service, 'name' => 'Gói trùng tên', 'price' => '1đ']];

        [$first, $second] = [$this->preview([$new($one), $new($two)])->assertOk()->json('review_code'), $this->preview([$new($one)])->json('review_code')];
        $this->apply($first)->assertOk();
        $this->assertSame(2, PricingPlan::query()->where('name', 'Gói trùng tên')->count());

        $this->apply($second)->assertConflict();
        $this->preview([$new($one)])->assertJsonValidationErrors('changes.0.name');
        $this->assertSame(2, PricingPlan::query()->where('name', 'Gói trùng tên')->count());
    }

    public function test_all_plans_of_a_service_change_in_one_go_and_come_back(): void
    {
        $service = Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail();
        $plans = PricingPlan::query()->where('service_id', $service->id)->orderBy('id')->get();
        $this->assertGreaterThan(1, $plans->count());
        $before = $plans->map->comparison_answers->all();
        // Each one adds a question of its own and leaves out one that was there.
        $answers = fn (string $of): array => [['label' => 'Câu chung', 'answer' => "Chung {$of}"], ['label' => "Câu riêng {$of}", 'answer' => 'Có']];

        $code = $this->preview([
            ['type' => 'price', 'key' => 'new', 'fields' => ['service_id' => $service->id, 'name' => 'Gói thứ ba', 'price' => '1đ', 'comparison_answers' => $answers('mới')]],
            ...$plans->map(fn (PricingPlan $plan): array => ['type' => 'price', 'key' => (string) $plan->id, 'fields' => ['comparison_answers' => $answers((string) $plan->id)]])->all(),
        ])->assertOk()->json('review_code');
        $id = $this->apply($code)->assertOk()->json('id');

        foreach ($plans as $plan) {
            $this->assertSame($answers((string) $plan->id), PricingPlan::query()->findOrFail($plan->id)->comparison_answers);
        }
        // Only what somebody answers is shown: the shared question and one of each plan.
        $this->assertCount(2 + $plans->count(), $service->refresh()->comparisonTable()['rows']);

        $this->apply($this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $id])->assertOk()->json('review_code'))->assertOk();
        $this->assertSame($before, $plans->map(fn (PricingPlan $plan): array => PricingPlan::query()->findOrFail($plan->id)->comparison_answers)->all());
    }

    public function test_where_a_plan_shows_and_its_answers_change_and_come_back(): void
    {
        $plan = PricingPlan::query()->where('name', 'Website Doanh nghiệp B2B')->firstOrFail();
        [$also, $answers] = [$plan->also_service_ids, $plan->comparison_answers];
        $this->assertNotEmpty($also);

        $code = $this->preview([['type' => 'price', 'key' => (string) $plan->id, 'fields' => [
            'also_service_ids' => [$also[0]], 'comparison_answers' => [['answer' => 'Trả lời thử'] + $answers[0]],
        ]]])->assertOk()->json('review_code');
        $id = $this->apply($code)->assertOk()->json('id');
        $plan = PricingPlan::query()->findOrFail($plan->id);
        $this->assertSame([[$also[0]], [['label' => $answers[0]['label'], 'answer' => 'Trả lời thử']]], [$plan->also_service_ids, $plan->comparison_answers]);
        $this->assertTrue($plan->services()->whereKey($plan->service_id)->exists());

        $this->apply($this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $id])->assertOk()->json('review_code'))->assertOk();
        $plan = PricingPlan::query()->findOrFail($plan->id);
        $this->assertSame([$also, $answers], [$plan->also_service_ids, $plan->comparison_answers]);
    }

    public function test_a_new_design_stands_in_the_catalog_after_one_yes_with_its_code_address_industry_and_pictures(): void
    {
        $screen = $this->picture('mau-may-tinh');
        $phone = $this->picture('mau-dien-thoai');
        $feature = ThemeFeature::query()->firstOrFail();
        Template::query()->create(['code' => 'WABN-899', 'slug' => 'mau-dung-truoc', 'name' => 'Mẫu đứng trước', 'type' => 'dich-vu', 'description' => 'Mô tả.']);
        $industries = TemplateCategory::query()->count();

        $form = $this->getJson(self::API.'/template/new')->assertOk()->assertJsonPath('required', ['name', 'type', 'industry_name', 'description']);
        $fields = collect($form->json('fields'))->keyBy('field');
        $this->assertSame($feature->name, $fields['feature_ids']['options'][$feature->id]);
        $this->assertContains(TemplateCategory::query()->value('name'), $fields['industry_name']['options']);

        $shown = $this->preview([['type' => 'template', 'key' => 'new', 'fields' => [
            'name' => 'Showroom của lần thử', 'type' => 'ban-hang', 'industry_name' => 'Ngành của lần thử', 'description' => 'Mô tả của mẫu thử.',
            'demo_url' => 'https://mau-thu.webappbacninh.vn', 'image_id' => $screen['media_id'], 'gallery' => [$screen['media_id'], $phone['media_id']],
            'feature_ids' => [$feature->id], 'pages' => ['Trang chủ', 'Bảng giá xe'], 'is_featured' => true,
        ]]])->assertOk();
        $this->assertSame([null, [$screen, $phone]], [$shown->json('changes.0.url'), $shown->json('changes.0.pictures')]);
        // Looking changes nothing: no design, and no industry left behind by a "no".
        $this->assertSame([$industries, 0], [TemplateCategory::query()->count(), Template::query()->where('name', 'Showroom của lần thử')->count()]);

        $done = $this->apply($shown->json('review_code'))->assertOk();
        $design = Template::query()->where('name', 'Showroom của lần thử')->sole();
        $this->assertSame(['WABN-900', 'showroom-cua-lan-thu', [$design->url]], [$design->code, $design->slug, $done->json('urls')]);
        $this->assertSame(['Ngành của lần thử', [$feature->slug]], [$design->category->name, $design->feature_keys]);
        $this->get('/kho-giao-dien')->assertOk()->assertSee('Showroom của lần thử');
        $this->get($design->url)->assertOk()->assertSeeInOrder(['mau-may-tinh', 'mau-dien-thoai'])->assertSee('Bảng giá xe')->assertSee('WABN-900');
        $this->get($design->category->url)->assertOk()->assertSee('Showroom của lần thử');
        $this->assertSame('https://mau-thu.webappbacninh.vn', $design->demo_source);

        // The same industry again is used, not made twice; the same design is refused.
        $second = ['name' => 'Showroom thứ hai', 'type' => 'ban-hang', 'industry_name' => 'Ngành của lần thử', 'description' => 'Mô tả.'];
        $this->apply($this->preview([['type' => 'template', 'key' => 'new', 'fields' => $second]])->assertOk()->json('review_code'))->assertOk();
        $this->assertSame($industries + 1, TemplateCategory::query()->count());
        $this->preview([['type' => 'template', 'key' => 'new', 'fields' => $second]])->assertJsonValidationErrors('changes.0.name');

        // Taking it back hides it, and whoever still has the address gets the list.
        $back = $this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $done->json('id')])->assertOk();
        $this->apply($back->json('review_code'))->assertOk();
        $this->get($design->url)->assertRedirect('/kho-giao-dien');
        $this->get('/kho-giao-dien/khong-co-mau-nay')->assertNotFound();
    }

    public function test_a_design_already_in_the_catalog_changes_and_comes_back(): void
    {
        [$one, $two] = ThemeFeature::query()->orderBy('id')->limit(2)->pluck('id')->all();
        $design = Template::query()->create(['code' => 'WABN-899', 'slug' => 'mau-thu', 'name' => 'Mẫu thử', 'type' => 'dich-vu', 'description' => 'Mô tả.', 'price' => 6000000, 'industry_name' => 'Ngành cũ', 'feature_ids' => [$one]]);

        $this->preview([['type' => 'template', 'key' => (string) $design->id, 'fields' => ['type' => 'dich-vu']]])->assertConflict();
        $shown = $this->preview([['type' => 'template', 'key' => (string) $design->id, 'fields' => ['type' => 'ban-hang', 'price' => 7000000, 'industry_name' => 'Ngành mới', 'feature_ids' => [$two]]]])->assertOk();
        $this->assertSame(['type', 'price', 'industry_name', 'feature_ids'], array_column($shown->json('changes.0.fields'), 'field'));
        $this->assertSame(['dich-vu', 'ban-hang', 'Ngành cũ', 'Ngành mới'], [
            $shown->json('changes.0.fields.0.before'), $shown->json('changes.0.fields.0.after'), $shown->json('changes.0.fields.2.before'), $shown->json('changes.0.fields.2.after'),
        ]);

        // The kind of website is an enum on this side and a word in the waiting change: the same thing when it is written.
        $id = $this->apply($shown->json('review_code'))->assertOk()->json('id');
        $now = fn (): array => [($fresh = Template::query()->findOrFail($design->id))->type->value, $fresh->price, $fresh->category->name, $fresh->feature_ids, $fresh->code, $fresh->slug];
        $this->assertSame(['ban-hang', 7000000, 'Ngành mới', [$two], 'WABN-899', 'mau-thu'], $now());

        $this->apply($this->postJson(self::API.'/preview', ['agent' => 'claude', 'undo' => $id])->assertOk()->json('review_code'))->assertOk();
        $this->assertSame(['dich-vu', 6000000, 'Ngành cũ', [$one], 'WABN-899', 'mau-thu'], $now());

        $this->preview([['type' => 'template', 'key' => (string) $design->id, 'fields' => ['type' => 'phan-mem', 'demo_url' => 'javascript:alert(1)', 'feature_ids' => [99999999], 'code' => 'X', 'name' => '']]])
            ->assertJsonValidationErrors(['changes.0.code']);
        $this->preview([['type' => 'template', 'key' => (string) $design->id, 'fields' => ['type' => 'phan-mem', 'demo_url' => 'javascript:alert(1)', 'feature_ids' => [99999999], 'name' => '']]])
            ->assertJsonValidationErrors(['changes.0.type', 'changes.0.demo_url', 'changes.0.feature_ids.0', 'changes.0.name']);
    }

    /** @return array<string, mixed> the picture as the site tells of it, sent the way SEO Factory sends it */
    private function picture(string $name): array
    {
        Storage::fake('public');
        $sent = $this->post('/api/seo-bridge/v1/media', ['file' => UploadedFile::fake()->image("{$name}.png", 1600, 1000), 'alt' => "Mô tả {$name}", 'slug' => $name])->assertCreated();

        return $sent->collect()->except('path')->all();
    }

    /** @param  array<int, array<string, mixed>>  $changes */
    private function preview(array $changes): TestResponse
    {
        return $this->postJson(self::API.'/preview', ['agent' => 'claude', 'changes' => $changes]);
    }

    private function apply(string $code): TestResponse
    {
        return $this->postJson(self::API.'/apply', ['agent' => 'claude', 'review_code' => $code]);
    }

    /** @param  array<string, mixed>  $with */
    private function project(array $with = []): Project
    {
        static $number = 0;

        return Project::create($with + ['title' => 'Dự án thử số '.++$number, 'slug' => 'du-an-thu-so-'.$number, 'excerpt' => 'Mô tả.', 'is_active' => true, 'order' => 9000 + $number]);
    }
}
