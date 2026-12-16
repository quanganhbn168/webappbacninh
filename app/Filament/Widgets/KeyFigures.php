<?php

namespace App\Filament\Widgets;

use App\Domain\Analytics\AnalyticsUnavailable;
use App\Domain\Analytics\Period;
use App\Filament\Widgets\Concerns\ReadsAnalytics;
use App\Models\Lead;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** From Google to customer in four figures. One source failing leaves the others standing. */
class KeyFigures extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ReadsAnalytics;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return 'Kết quả trong kỳ';
    }

    protected function getDescription(): ?string
    {
        return $this->ga4Period()->label().' · riêng số liệu Google Tìm kiếm: '.$this->searchPeriod()->label();
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $period = $this->ga4Period();
        $leads = self::leads($period);
        $previousLeads = self::leads($period->previous());

        return [
            $this->clicks(),
            ...$this->visits($leads, $previousLeads),
            self::compared('Khách gửi liên hệ', self::number($leads), $leads, $previousLeads),
        ];
    }

    private function clicks(): Stat
    {
        $label = 'Lượt nhấp từ Google';
        if (! $this->reports()->searchConsoleConfigured()) {
            return self::missing($label, 'Chưa kết nối Search Console');
        }

        try {
            ['current' => $now, 'previous' => $before] = $this->reports()->searchTotals($this->searchPeriod());
        } catch (AnalyticsUnavailable $e) {
            return self::missing($label, $e->getMessage(), 'danger');
        }

        return self::compared($label, self::number($now['clicks']), $now['clicks'], $before['clicks']);
    }

    /** @return array<int, Stat> sessions, and contact requests per 100 sessions */
    private function visits(int $leads, int $previousLeads): array
    {
        $labels = ['Phiên truy cập', 'Tỷ lệ ra liên hệ'];
        if (! $this->reports()->ga4Configured()) {
            return array_map(fn (string $label): Stat => self::missing($label, 'Chưa kết nối Google Analytics 4'), $labels);
        }

        try {
            ['current' => $now, 'previous' => $before] = $this->reports()->ga4Totals($this->ga4Period());
        } catch (AnalyticsUnavailable $e) {
            return array_map(fn (string $label): Stat => self::missing($label, $e->getMessage(), 'danger'), $labels);
        }

        $rate = $now['sessions'] > 0 ? $leads / $now['sessions'] : 0.0;
        $previousRate = $before['sessions'] > 0 ? $previousLeads / $before['sessions'] : 0.0;

        return [
            self::compared($labels[0], self::number($now['sessions']), $now['sessions'], $before['sessions']),
            self::compared($labels[1], self::number($rate * 100, 1).'%', $rate, $previousRate)
                ->extraAttributes(['title' => 'Số khách gửi liên hệ chia cho số phiên truy cập.']),
        ];
    }

    private static function missing(string $label, string $why, string $color = 'gray'): Stat
    {
        return Stat::make($label, '–')->description($why)->color($color);
    }

    private static function leads(Period $period): int
    {
        return Lead::query()->whereBetween('created_at', [$period->start->startOfDay(), $period->end->endOfDay()])->count();
    }
}
