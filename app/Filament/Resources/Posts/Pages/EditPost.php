<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Domain\Content\PostRevisions;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;
use RuntimeException;

class EditPost extends EditRecord
{
    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Shows the saved article; before it is live the same address is an admin-only preview.
            Action::make('view')->label(fn (Post $record): string => $record->isLive() ? 'Xem bài' : 'Xem trước')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (Post $record): string => $record->url, shouldOpenInNewTab: true),
            Action::make('restoreRevision')->label('Khôi phục bản cũ')
                ->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->visible(fn (Post $record): bool => PostRevisions::of($record) !== [] && auth('admin')->user()->can('Publish:Post'))
                ->modalDescription('Các bản trước khi SEO Factory cập nhật bài. Bản hiện tại cũng được giữ lại; phần đang sửa dở mà chưa lưu sẽ mất.')
                ->modalSubmitActionLabel('Khôi phục')
                ->schema([
                    Select::make('revision')->label('Chọn bản')->required()
                        ->options(fn (Post $record): array => collect(PostRevisions::of($record))->reverse()
                            ->mapWithKeys(fn (array $revision): array => [
                                $revision['saved_at'] => Carbon::parse($revision['saved_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i').' · '.$revision['title'],
                            ])->all()),
                ])
                ->action(function (Post $record, array $data): void {
                    try {
                        PostRevisions::restore($record, $data['revision']);
                    } catch (RuntimeException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Đã khôi phục bản cũ')->send();
                    $this->redirect(PostResource::getUrl('edit', ['record' => $record]));
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! auth('admin')->user()->can('Publish:Post')) {
            PostResource::getEloquentQuery()->lockForUpdate()->findOrFail($this->getRecord()->id);
            unset($data['user_id'], $data['is_published'], $data['published_at'], $data['is_featured']);
        }

        return $data;
    }
}
