<?php

namespace App\Filament\Resources\PricingPlans\Pages;

use App\Filament\Resources\PricingPlans\PricingPlanResource;
use App\Models\ServiceGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPricingPlans extends ListRecords
{
    protected static string $resource = PricingPlanResource::class;

    public function getTabs(): array
    {
        return ['all' => Tab::make('Tất cả')] + ServiceGroup::query()->active()->get()->mapWithKeys(fn (ServiceGroup $group): array => [
            $group->slug => Tab::make($group->name)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRelation('service', 'service_group_id', $group->id)),
        ])->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
