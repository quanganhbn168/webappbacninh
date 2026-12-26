<?php

namespace App\Filament\Forms;

use App\Models\ServiceGroup;
use Filament\Forms\Components\Select;

/** The category of a service, a heading of the services page and of the price page. */
class ServiceGroupSelect
{
    public static function make(string $defaultSlug): Select
    {
        return Select::make('service_group_id')->label('Danh mục dịch vụ')
            ->relationship('group', 'name', fn ($query) => $query->orderBy('order')->orderBy('id'))
            ->default(fn (): ?int => ServiceGroup::defaultIdFor($defaultSlug))
            ->required()->preload()->native(false);
    }
}
