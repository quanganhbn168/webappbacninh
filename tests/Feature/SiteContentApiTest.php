<?php

namespace Tests\Feature;

use App\Models\ContentChange;
use App\Models\Page;
use App\Models\Post;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
        $this->assertSame(['project', 'service', 'price', 'page'], $types->keys()->all());
        $projects = collect($types['project']['items']);
        $this->assertSame((string) $first->id, $projects->first()['key']);
        $this->assertSame([$first->title, $first->url, true, true], array_values(array_intersect_key($projects->first(), array_flip(['title', 'url', 'is_active', 'is_featured']))));
        $this->assertFalse($projects->firstWhere('key', (string) $hidden->id)['is_active']);
        $this->get('/du-an')->assertSeeInOrder(['Dự án nổi bật', $first->title]);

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
            ['type' => 'project', 'key' => (string) $this->project()->id, 'fields' => ['slug' => 'dia-chi-khac', 'image_id' => 1]],
        ])->assertUnprocessable();

        $this->assertEqualsCanonicalizing([
            'changes.0.title', 'changes.0.link', 'changes.0.year', 'changes.1.price', 'changes.1.features.1',
            'changes.2.problems.0.icon', 'changes.2.problems.1.title', 'changes.3.slug', 'changes.3.image_id',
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
        $plan = PricingPlan::query()->inGroup('website')->firstOrFail();
        $code = $this->preview([['type' => 'price', 'key' => (string) $plan->id, 'fields' => ['price' => '7.654.321đ', 'features' => ['Hạng mục riêng của lần thử']]]])->json('review_code');
        $this->get('/bang-gia')->assertDontSee('7.654.321đ');

        $this->apply($code)->assertOk();
        $this->get('/bang-gia')->assertSee('7.654.321đ')->assertSee('Hạng mục riêng của lần thử');
        $this->get('/')->assertSee('7.654.321đ');
    }

    public function test_a_plan_says_what_it_is_the_price_of(): void
    {
        $service = Service::create(['title' => 'Dịch vụ thử giá', 'slug' => 'dich-vu-thu-gia', 'is_active' => true]);
        $alone = PricingPlan::create(['name' => 'Cơ bản', 'price' => '1.000.000đ', 'show_in_table' => false]);
        $service->pricingPlans()->attach($alone);
        $inTable = PricingPlan::query()->inGroup('website')->firstOrFail();

        $titles = collect($this->getJson(self::API.'/price')->json('types.0.items'))->pluck('title', 'key');
        $this->assertSame('Dịch vụ thử giá: Cơ bản', $titles[$alone->id]);
        $this->assertSame("{$inTable->group->name}: {$inTable->name}", $titles[$inTable->id]);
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
