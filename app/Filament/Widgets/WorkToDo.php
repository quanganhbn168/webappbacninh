<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Lead;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** What is waiting right now, whatever the period: each card opens the matching list. */
class WorkToDo extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return LeadResource::canViewAny() || PostResource::canViewAny();
    }

    protected function getHeading(): ?string
    {
        return 'Việc cần xử lý';
    }

    protected function getDescription(): ?string
    {
        return 'Tính đến lúc này, không theo khoảng thời gian đang chọn';
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $stats = [];

        if (LeadResource::canViewAny()) {
            $new = Lead::query()->where('status', 'new');
            $count = $new->count();
            $oldest = $new->min('created_at');

            $stats[] = Stat::make('Khách chưa liên hệ lại', (string) $count)
                ->icon(Heroicon::OutlinedPhone)
                ->description($oldest ? 'Chờ lâu nhất: '.CarbonImmutable::parse($oldest)->locale('vi')->diffForHumans() : 'Không có ai đang chờ')
                ->color($count > 0 ? 'danger' : 'success')
                ->url(self::leads('new'));
            $stats[] = Stat::make('Khách đang trao đổi', (string) Lead::query()->where('status', 'contacted')->count())
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->description('Đã liên hệ, chưa xử lý xong')
                ->color('gray')
                ->url(self::leads('contacted'));
        }

        if (PostResource::canViewAny()) {
            // The resource query keeps writers to their own articles.
            $drafts = PostResource::getEloquentQuery()->where('is_published', false)->count();

            $stats[] = Stat::make('Bài nháp chờ đăng', (string) $drafts)
                ->icon(Heroicon::OutlinedDocumentText)
                ->description($drafts > 0 ? 'Xem lại rồi xuất bản' : 'Không còn bài nháp')
                ->color($drafts > 0 ? 'warning' : 'success')
                ->url(PostResource::getUrl('index', ['filters' => ['is_published' => ['value' => '0']]]));
        }

        return $stats;
    }

    private static function leads(string $status): string
    {
        return LeadResource::getUrl('index', ['filters' => ['status' => ['value' => $status]]]);
    }
}
