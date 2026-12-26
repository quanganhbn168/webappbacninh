<?php

namespace App\Filament\Forms;

use App\Filament\Resources\PricingPlans\PricingPlanResource;
use App\Models\PricingPlan;
use App\Models\Service;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;

/**
 * The plans on the page of a service: its own, typed in the price table, those borrowed from other
 * services, and how they compare.
 */
final class ServicePrices
{
    public static function make(): Section
    {
        return Section::make('Giá và gói dịch vụ')
            ->description(fn (?Service $record): string => self::own($record))
            ->headerActions([
                Action::make('openPriceTable')->label('Mở Bảng giá')->link()
                    ->url(fn (): string => PricingPlanResource::getUrl('index'))
                    ->openUrlInNewTab(),
            ])
            ->schema([
                Select::make('borrowed_plans')->label('Hiện thêm gói của dịch vụ khác')->multiple()->searchable()->native(false)
                    ->options(fn (?Service $record): array => PricingPlan::query()->with('service')->orderBy('order')->orderBy('id')->get()
                        ->reject(fn (PricingPlan $plan): bool => $record !== null && $plan->service_id === $record->id)
                        ->mapWithKeys(fn (PricingPlan $plan): array => [$plan->id => implode(': ', array_filter([$plan->service?->name, $plan->name])).' ('.$plan->priceText().')'])->all())
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (Select $component, ?Service $record) => $component->state(
                        $record?->pricingPlans()->get()->where('service_id', '!=', $record->id)->pluck('id')->map(strval(...))->values()->all() ?? [],
                    ))
                    // Plans that belong to this service always stay on its page.
                    ->saveRelationshipsUsing(fn (Service $record, ?array $state) => $record->pricingPlans()->sync([...$record->ownPlans()->pluck('id'), ...$state ?? []]))
                    ->helperText('Xếp theo thứ tự ở Bảng giá, gói đầu tiên là giá khởi điểm. Không có gói nào thì trang ghi "Liên hệ báo giá".'),
                ComparisonEditor::make('comparison')
                    ->visible(fn (?Service $record): bool => (bool) $record?->pricingPlans()->skip(1)->take(1)->exists()),
            ])
            ->columnSpanFull();
    }

    private static function own(?Service $service): string
    {
        $plans = $service?->ownPlans()->orderBy('order')->orderBy('id')->get() ?? collect();

        return $plans->isEmpty()
            ? 'Dịch vụ này chưa có gói riêng. Thêm gói ở Bảng giá, chọn "Thuộc dịch vụ" là dịch vụ này.'
            : 'Gói của dịch vụ này: '.$plans->map(fn (PricingPlan $plan): string => $plan->name.' ('.$plan->priceText().')')->implode(', ').'. Thêm, sửa giá ở Bảng giá.';
    }
}
