<?php

namespace App\Filament\Forms;

use App\Models\ServiceGroup;
use Filament\Forms\Components\Select;

/** The heading of the services page, picked the same way for both kinds of service. */
class ServiceGroupSelect
{
    public static function make(string $defaultSlug): Select
    {
        return Select::make('service_group_id')->label('Nhóm ở trang Dịch vụ')
            ->relationship('group', 'name', fn ($query) => $query->orderBy('order')->orderBy('id'))
            ->default(fn (): ?int => ServiceGroup::defaultIdFor($defaultSlug))
            ->required()->preload()->native(false);
    }
}
