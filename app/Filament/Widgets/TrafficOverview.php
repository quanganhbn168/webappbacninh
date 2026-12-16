<?php

namespace App\Filament\Widgets;

use App\Domain\Analytics\AnalyticsUnavailable;
use App\Filament\Widgets\Concerns\ReadsAnalytics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Website traffic from GA4 for the selected period; contact requests are in KeyFigures. */
class TrafficOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ReadsAnalytics;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return 'Truy cập website';
    }

    protected function getDescription(): ?string
    {
        return 'Google Analytics 4 · '.$this->ga4Period()->label();
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        if (! $this->reports()->ga4Configured()) {
            return [Stat::make('Google Analytics 4', 'Chưa kết nối')->description('Xem hướng dẫn kết nối ở trên')->color('gray')];
        }

        try {
            $period = $this->ga4Period();
            ['current' => $now, 'previous' => $before] = $this->reports()->ga4Totals($period);
            $daily = $this->reports()->ga4Daily($period);
        } catch (AnalyticsUnavailable $e) {
            return [Stat::make('Google Analytics 4', 'Lỗi kết nối')->description($e->getMessage())->color('danger')];
        }

        $users = array_column($daily, 'users');
        $sessions = array_column($daily, 'sessions');

        return [
            self::compared('Người dùng', self::number($now['activeUsers']), $now['activeUsers'], $before['activeUsers'], $users),
            self::compared('Người dùng mới', self::number($now['newUsers']), $now['newUsers'], $before['newUsers']),
            self::compared('Phiên truy cập', self::number($now['sessions']), $now['sessions'], $before['sessions'], $sessions),
            self::compared('Lượt xem trang', self::number($now['screenPageViews']), $now['screenPageViews'], $before['screenPageViews']),
            self::compared('Tỷ lệ tương tác', self::number($now['engagementRate'] * 100, 1).'%', $now['engagementRate'], $before['engagementRate']),
            self::compared('Thời gian mỗi phiên', self::duration($now['averageSessionDuration']), $now['averageSessionDuration'], $before['averageSessionDuration']),
            self::compared('Sự kiện chính', self::number($now['keyEvents']), $now['keyEvents'], $before['keyEvents'])
                ->extraAttributes(['title' => 'Các sự kiện được đánh dấu là "sự kiện chính" trong GA4, ví dụ gửi form, bấm gọi.']),
            $this->realtimeStat(),
        ];
    }

    private function realtimeStat(): Stat
    {
        try {
            $online = $this->reports()->ga4Realtime();
        } catch (AnalyticsUnavailable) {
            return Stat::make('Đang truy cập', '–')->description('Không lấy được số liệu thời gian thực')->color('gray');
        }

        return Stat::make('Đang truy cập', self::number($online))
            ->description('Trong 30 phút gần nhất')
            ->descriptionIcon(Heroicon::Signal)
            ->color($online > 0 ? 'success' : 'gray');
    }
}
