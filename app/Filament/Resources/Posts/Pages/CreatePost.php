<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    use AnalyzesSeo;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! auth('admin')->user()->can('Publish:Post')) {
            $data['user_id'] = auth('admin')->id();
            $data['is_published'] = $data['is_featured'] = false;
            $data['published_at'] = null;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->storeSeoScore();
    }
}
