<?php

namespace Tests\Feature;

use App\Domain\Analytics\GoogleAccessToken;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Widgets\AnalyticsSetupNotice;
use App\Filament\Widgets\KeyFigures;
use App\Filament\Widgets\WaitingLeads;
use App\Filament\Widgets\WorkToDo;
use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

/** The dashboard tabs, and the three blocks of the first one: work to do, key figures, people waiting. */
class DashboardLayoutTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::preventStrayRequests();
        Filament::setCurrentPanel('admin');
        $this->connect();
        Lead::query()->delete();
        $this->actingAs(User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail(), 'admin');
    }

    public function test_each_tab_loads_its_own_widgets_and_no_others(): void
    {
        foreach (Dashboard::WIDGETS as $tab => $widgets) {
            $page = Livewire::withQueryParams(['tab' => $tab])->test(Dashboard::class)->assertSet('activeTab', $tab);

            foreach (Dashboard::WIDGETS as $other => $theirs) {
                foreach ($theirs as $widget) {
                    $other === $tab ? $page->assertSeeLivewire($widget) : $page->assertDontSeeLivewire($widget);
                }
            }
        }
    }

    public function test_switching_tabs_changes_the_widgets_and_keeps_the_period(): void
    {
        // assertSeeLivewire reads the raw response, which is JSON after an update; the HTML has the names.
        $name = fn (string $widget): string => e('"name":'.json_encode(app('livewire.factory')->resolveComponentName($widget)));

        Livewire::test(Dashboard::class)
            ->assertSeeHtml($name(WorkToDo::class))
            ->set('filters.days', 7)
            ->set('activeTab', 'google')
            ->assertSet('filters.days', 7)
            ->assertSeeHtml($name(Dashboard::WIDGETS['google'][0]))
            ->assertDontSeeHtml($name(WorkToDo::class));
    }

    public function test_an_unknown_tab_opens_the_overview(): void
    {
        Livewire::withQueryParams(['tab' => 'khong-co'])->test(Dashboard::class)
            ->assertSet('activeTab', Dashboard::OVERVIEW)
            ->assertSeeLivewire(WorkToDo::class);
    }

    public function test_every_widget_has_a_place_on_exactly_one_tab(): void
    {
        $placed = [AnalyticsSetupNotice::class, ...array_merge(...array_values(Dashboard::WIDGETS))];

        $this->assertEqualsCanonicalizing(array_values(Filament::getPanel('admin')->getWidgets()), $placed);
    }

    public function test_work_to_do_counts_what_is_waiting_and_opens_the_matching_list(): void
    {
        $waiting = $this->lead('Khách đợi', 'new', 3);
        $this->lead('Khách mới', 'new', 1);
        $talking = $this->lead('Khách đang nói chuyện', 'contacted', 2);
        $this->lead('Khách đã xong', 'closed', 9);
        $before = (int) $this->stats(WorkToDo::class)['Bài nháp chờ đăng']->getValue();
        $draft = Post::create(['title' => 'Nháp của bảng điều khiển', 'content' => '<p>Test</p>', 'is_published' => false]);
        $published = Post::create(['title' => 'Đã đăng của bảng điều khiển', 'content' => '<p>Test</p>', 'is_published' => true, 'published_at' => now()->subMinute()]);

        $stats = $this->stats(WorkToDo::class);

        $this->assertSame('2', $stats['Khách chưa liên hệ lại']->getValue());
        $this->assertSame('Chờ lâu nhất: 3 ngày trước', $stats['Khách chưa liên hệ lại']->getDescription());
        $this->assertSame('1', $stats['Khách đang trao đổi']->getValue());
        $this->assertSame($before + 1, (int) $stats['Bài nháp chờ đăng']->getValue());

        Livewire::withQueryParams($this->linkQuery($stats['Khách chưa liên hệ lại']))->test(ListLeads::class)
            ->assertCanSeeTableRecords([$waiting])->assertCanNotSeeTableRecords([$talking]);
        Livewire::withQueryParams($this->linkQuery($stats['Khách đang trao đổi']))->test(ListLeads::class)
            ->assertCanSeeTableRecords([$talking])->assertCanNotSeeTableRecords([$waiting]);
        Livewire::withQueryParams($this->linkQuery($stats['Bài nháp chờ đăng']))->test(ListPosts::class)
            ->searchTable('của bảng điều khiển')
            ->assertCanSeeTableRecords([$draft])->assertCanNotSeeTableRecords([$published]);
    }

    public function test_waiting_leads_lists_five_new_requests_longest_waiting_first(): void
    {
        $new = collect([2, 7, 4, 1, 6, 3])->mapWithKeys(fn (int $days): array => [$days => $this->lead("Khách {$days}", 'new', $days)]);
        $handled = $this->lead('Khách đã gọi', 'contacted', 20);

        Livewire::test(WaitingLeads::class)
            ->assertCanSeeTableRecords([$new[7], $new[6], $new[4], $new[3], $new[2]], inOrder: true)
            ->assertCanNotSeeTableRecords([$new[1], $handled])
            ->assertSeeHtml('href="tel:0912345678"');
    }

    public function test_key_figures_divide_requests_by_sessions_of_the_same_period(): void
    {
        $this->fakeGoogle();
        $this->lead('Trong kỳ', 'new', 2);
        $this->lead('Trong kỳ, đã xong', 'closed', 3);
        $this->lead('Ngoài kỳ', 'new', 60);

        $stats = $this->stats(KeyFigures::class);

        $this->assertSame('12', $stats['Lượt nhấp từ Google']->getValue());
        $this->assertSame('50', $stats['Phiên truy cập']->getValue());
        $this->assertSame('2', $stats['Khách gửi liên hệ']->getValue());
        $this->assertSame('4,0%', $stats['Tỷ lệ ra liên hệ']->getValue());
    }

    public function test_key_figures_keep_the_rest_when_one_source_fails(): void
    {
        $this->fakeGoogle(ga4Status: 403);
        $this->lead('Trong kỳ', 'new', 2);

        $stats = $this->stats(KeyFigures::class);

        $this->assertSame('–', $stats['Phiên truy cập']->getValue());
        $this->assertSame('–', $stats['Tỷ lệ ra liên hệ']->getValue());
        $this->assertStringContainsString('chưa được cấp quyền xem', (string) $stats['Phiên truy cập']->getDescription());
        $this->assertSame('12', $stats['Lượt nhấp từ Google']->getValue());
        $this->assertSame('1', $stats['Khách gửi liên hệ']->getValue());
    }

    private function lead(string $name, string $status, int $daysAgo): Lead
    {
        $lead = new Lead(['name' => $name, 'phone' => '0912 345 678', 'status' => $status, 'source' => '/lien-he']);
        $lead->created_at = now()->subDays($daysAgo);
        $lead->save();

        return $lead;
    }

    /**
     * @param  class-string<StatsOverviewWidget>  $widget
     * @return array<string, Stat> by label
     */
    private function stats(string $widget): array
    {
        $instance = Livewire::test($widget, $widget === KeyFigures::class ? ['pageFilters' => ['days' => 28]] : [])->instance();
        $stats = (new ReflectionMethod($instance, 'getStats'))->invoke($instance);

        return collect($stats)->keyBy(fn (Stat $stat): string => (string) $stat->getLabel())->all();
    }

    /** @return array<string, mixed> the query string a card links to */
    private function linkQuery(Stat $stat): array
    {
        parse_str((string) parse_url((string) $stat->getUrl(), PHP_URL_QUERY), $query);

        return $query;
    }

    private function fakeGoogle(int $ga4Status = 200): void
    {
        $values = fn (int $sessions): array => array_map(fn ($n): array => ['value' => (string) $n], [40, 30, $sessions, 90, 0.5, 60, 2]);

        Http::fake([
            'analyticsdata.googleapis.com/*' => Http::response(['rows' => [
                ['dimensionValues' => [['value' => 'current']], 'metricValues' => $values(50)],
                ['dimensionValues' => [['value' => 'previous']], 'metricValues' => $values(40)],
            ]], $ga4Status),
            'searchconsole.googleapis.com/*' => Http::response(['rows' => [['clicks' => 12, 'impressions' => 340, 'ctr' => 0.035, 'position' => 6.4]]]),
        ]);
    }

    private function connect(): void
    {
        config(['services.google_analytics.ga4_property_id' => '123456', 'services.google_analytics.gsc_site_url' => 'sc-domain:example.vn']);
        $this->app->instance(GoogleAccessToken::class, new class extends GoogleAccessToken
        {
            public function hasCredentials(): bool
            {
                return true;
            }

            public function get(): string
            {
                return 'test-token';
            }
        });
    }
}
