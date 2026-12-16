<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Domain\Seo\AnalyzePost;
use App\Domain\Seo\StoreSeoScore;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/** Published, scheduled and draft articles are the tabs of the list (ListPosts). */
class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('category'))
            ->columns([
                TextColumn::make('title')->label('Bài viết')->searchable()->sortable()->wrap()
                    ->description(fn (Post $record): string => $record->category?->name ?? 'Chưa có danh mục'),
                TextColumn::make('data.seo_score')->label('SEO')->badge()->placeholder('Chưa chấm')->visibleFrom('md')
                    ->color(fn (int $state): string => match (AnalyzePost::grade($state)) {
                        'good' => 'success',
                        'fair' => 'warning',
                        default => 'danger',
                    }),
                ToggleColumn::make('is_published')->label('Xuất bản')->authorize('update')
                    ->visible(fn (): bool => self::can('Publish:Post')),
                ToggleColumn::make('is_featured')->label('Nổi bật')->authorize('update')
                    ->visible(fn (): bool => self::can('Publish:Post')),
                TextColumn::make('published_at')->label('Ngày đăng')->dateTime('d/m/Y H:i')->placeholder('Chưa đăng')->sortable()
                    ->description(fn (Post $record): ?string => match (true) {
                        $record->published_at === null => null,
                        ! $record->is_published => 'Đang là bản nháp',
                        ! $record->isLive() => 'Hẹn giờ',
                        $record->was_updated => 'Cập nhật '.$record->content_updated_at->format('d/m/Y'),
                        default => null,
                    }),
                TextColumn::make('author.name')->label('Tác giả')->placeholder(fn (): string => (string) site_config('name'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Ngày tạo')->date('d/m/Y')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Danh mục')->relationship('category', 'name')->multiple()->preload(),
                TernaryFilter::make('is_featured')->label('Nổi bật'),
            ])
            ->recordActions([
                Action::make('view')->label(fn (Post $record): string => $record->isLive() ? 'Xem bài' : 'Xem trước')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->iconButton()->color('gray')
                    ->url(fn (Post $record): string => $record->url, shouldOpenInNewTab: true),
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([
                // Groups without a dropdown of their own are sections of the menu.
                BulkActionGroup::make([
                    BulkActionGroup::make([
                        self::publishAction(),
                        self::bulk('unpublish', 'Chuyển về nháp', Heroicon::OutlinedEyeSlash, 'Đã chuyển về nháp')
                            ->visible(fn (): bool => self::can('Publish:Post'))
                            ->requiresConfirmation()
                            ->modalDescription('Các bài đã chọn sẽ không còn hiện trên website.')
                            ->action(fn (Collection $records) => $records->each->update(['is_published' => false])),
                    ])->dropdown(false),
                    BulkActionGroup::make([
                        self::bulk('feature', 'Đặt nổi bật', Heroicon::OutlinedStar, 'Đã đặt nổi bật')
                            ->visible(fn (): bool => self::can('Publish:Post'))
                            ->action(fn (Collection $records) => $records->each->update(['is_featured' => true])),
                        self::bulk('unfeature', 'Bỏ nổi bật', Heroicon::OutlinedMinusCircle, 'Đã bỏ nổi bật')
                            ->visible(fn (): bool => self::can('Publish:Post'))
                            ->action(fn (Collection $records) => $records->each->update(['is_featured' => false])),
                    ])->dropdown(false),
                    BulkActionGroup::make([
                        self::bulk('changeCategory', 'Đổi danh mục', Heroicon::OutlinedFolder, 'Đã đổi danh mục')
                            ->schema([
                                Select::make('category_id')->label('Danh mục')->required()->searchable()
                                    ->options(fn (): array => PostCategory::query()->orderBy('order')->pluck('name', 'id')->all()),
                            ])
                            ->action(fn (Collection $records, array $data) => $records->each->update(['category_id' => $data['category_id']])),
                        self::bulk('changeAuthor', 'Đổi tác giả', Heroicon::OutlinedUser, 'Đã đổi tác giả')
                            ->visible(fn (): bool => self::can('ManageAll:Post'))
                            ->schema([
                                Select::make('user_id')->label('Tác giả')->required()->searchable()
                                    // Customers have accounts too; only people of the admin sign articles.
                                    ->options(fn (): array => User::query()
                                        ->whereHas('roles', fn (Builder $query) => $query->where('guard_name', 'admin'))
                                        ->orderBy('name')->pluck('name', 'id')->all()),
                            ])
                            ->action(fn (Collection $records, array $data) => $records->each->update(['user_id' => $data['user_id']])),
                        self::bulk('seoScore', 'Chấm lại SEO', Heroicon::OutlinedChartBar, 'Đã chấm lại điểm SEO')
                            ->action(fn (Collection $records) => $records->each(fn (Post $post) => app(StoreSeoScore::class)->execute($post))),
                    ])->dropdown(false),
                    BulkActionGroup::make([
                        DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    ])->dropdown(false),
                ]),
            ]);
    }

    /** Publishes now or at a chosen time. Articles readers can already see are never taken down by it. */
    private static function publishAction(): BulkAction
    {
        return self::bulk('publish', 'Xuất bản / hẹn giờ', Heroicon::OutlinedEye, 'Đã xuất bản')
            ->visible(fn (): bool => self::can('Publish:Post'))
            ->schema([
                DateTimePicker::make('published_at')->label('Thời điểm đăng')->seconds(false)->after('now')
                    ->helperText('Bỏ trống để đăng ngay. Bài đang hiện trên website được giữ nguyên.'),
            ])
            ->successNotificationTitle(fn (array $data): string => filled($data['published_at'] ?? null) ? 'Đã hẹn giờ đăng' : 'Đã xuất bản')
            ->action(function (Collection $records, array $data): void {
                $time = filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : null;

                $records->reject(fn (Post $post): bool => $post->isLive())->each(fn (Post $post) => $post->update([
                    'is_published' => true,
                    // An article that was out before keeps its date; a date still to come means "now".
                    'published_at' => $time ?? ($post->published_at?->isPast() ? $post->published_at : now()),
                ]));
            });
    }

    private static function bulk(string $name, string $label, Heroicon $icon, string $done): BulkAction
    {
        return BulkAction::make($name)->label($label)->icon($icon)
            ->authorizeIndividualRecords('update')
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle($done)
            ->failureNotificationTitle('Một số bài không được xử lý vì bạn không có quyền sửa');
    }

    private static function can(string $permission): bool
    {
        return auth('admin')->user()?->can($permission) ?? false;
    }
}
