<?php

namespace App\Filament\Pages;

use App\Domain\Analytics\Period;
use App\Filament\Widgets\AnalyticsSetupNotice;
use App\Filament\Widgets\KeyFigures;
use App\Filament\Widgets\LeadSources;
use App\Filament\Widgets\SearchChart;
use App\Filament\Widgets\SearchOpportunities;
use App\Filament\Widgets\SearchOverview;
use App\Filament\Widgets\SearchPages;
use App\Filament\Widgets\TopPages;
use App\Filament\Widgets\TopQueries;
use App\Filament\Widgets\TrafficChart;
use App\Filament\Widgets\TrafficDevices;
use App\Filament\Widgets\TrafficOverview;
use App\Filament\Widgets\TrafficSources;
use App\Filament\Widgets\WaitingLeads;
use App\Filament\Widgets\WorkToDo;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * Dashboard in three tabs: what needs doing now, GA4 traffic, and Search Console.
 * Only the open tab loads its widgets; they read the period from the filter here.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public const OVERVIEW = 'tong-quan';

    /** The widgets of each tab, in the order they appear. A new widget must be added here to show. */
    public const WIDGETS = [
        self::OVERVIEW => [WorkToDo::class, KeyFigures::class, WaitingLeads::class, LeadSources::class],
        'truy-cap' => [TrafficOverview::class, TrafficChart::class, TrafficSources::class, TrafficDevices::class, TopPages::class],
        'google' => [SearchOverview::class, SearchChart::class, SearchOpportunities::class, TopQueries::class, SearchPages::class],
    ];

    #[Url(as: 'tab')]
    public ?string $activeTab = self::OVERVIEW;

    public static function shouldRegisterNavigation(): bool
    {
        return auth('admin')->user()?->can('View:Dashboard') ?? false;
    }

    public function mount(): void
    {
        if (! static::shouldRegisterNavigation()) {
            $target = Filament::getCurrentPanel()->getRedirectUrl();
            $this->redirect($target === static::getUrl() ? Filament::getProfileUrl() : $target);
        }

        if (! isset(self::WIDGETS[$this->activeTab ?? ''])) {
            $this->activeTab = self::OVERVIEW;
        }
    }

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()
                ->key('dashboardTabs')
                ->livewireProperty('activeTab')
                ->contained(false)
                ->tabs([
                    self::OVERVIEW => Tab::make('Tổng quan')->icon(Heroicon::OutlinedHome),
                    'truy-cap' => Tab::make('Truy cập')->icon(Heroicon::OutlinedChartBar),
                    'google' => Tab::make('Google Tìm kiếm')->icon(Heroicon::OutlinedMagnifyingGlass),
                ]),
            $this->getFiltersFormContentComponent(),
            $this->getWidgetsContentComponent(),
        ]);
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('days')->label('Khoảng thời gian')
                ->options(Period::OPTIONS)->default(28)->selectablePlaceholder(false)->native(false),
        ]);
    }

    public function getWidgets(): array
    {
        return [AnalyticsSetupNotice::class, ...(self::WIDGETS[$this->activeTab ?? ''] ?? self::WIDGETS[self::OVERVIEW])];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
