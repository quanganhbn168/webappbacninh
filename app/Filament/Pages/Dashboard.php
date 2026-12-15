<?php

namespace App\Filament\Pages;

use App\Domain\Analytics\Period;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

/**
 * Dashboard: GA4 traffic, Search Console and new contact requests for one period.
 * The widgets live in App\Filament\Widgets and read the period from the filter here.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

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
    }

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('days')->label('Khoảng thời gian')
                ->options(Period::OPTIONS)->default(28)->selectablePlaceholder(false)->native(false),
        ]);
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
