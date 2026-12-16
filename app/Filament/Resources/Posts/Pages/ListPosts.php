<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    public function getTabs(): array
    {
        // Writers who cannot publish only ever see their own drafts.
        if (! auth('admin')->user()?->can('Publish:Post')) {
            return [];
        }

        return [
            'all' => Tab::make('Tất cả')
                ->badge(fn (): int => PostResource::getEloquentQuery()->count()),
            'published' => Tab::make('Đang đăng')
                ->badge(fn (): int => PostResource::getEloquentQuery()->published()->count())->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->published()),
            'scheduled' => Tab::make('Hẹn giờ')
                ->badge(fn (): int => PostResource::getEloquentQuery()->scheduled()->count())->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->scheduled()),
            'draft' => Tab::make('Bản nháp')
                ->badge(fn (): int => PostResource::getEloquentQuery()->where('is_published', false)->count())->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_published', false)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
