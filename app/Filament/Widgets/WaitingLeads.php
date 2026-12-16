<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The people to call back first: new contact requests, longest waiting on top. */
class WaitingLeads extends TableWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return LeadResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Khách đang chờ gọi lại')
            ->description('Chờ lâu nhất ở trên, tối đa 5 người')
            ->query(Lead::query()->where('status', 'new')->oldest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Khách')->description(fn (Lead $record): ?string => $record->need)->wrap(),
                TextColumn::make('phone')->label('Điện thoại')->url(fn (Lead $record): string => 'tel:'.preg_replace('/[^0-9+]/', '', $record->phone)),
                TextColumn::make('created_at')->label('Gửi lúc')->dateTime('d/m H:i'),
            ])
            ->headerActions([
                Action::make('all')->label('Xem tất cả')->link()->url(LeadResource::getUrl('index')),
            ])
            ->emptyStateHeading('Không có khách nào đang chờ')
            ->emptyStateDescription('Yêu cầu mới từ form liên hệ sẽ hiện ở đây.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
