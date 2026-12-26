<?php

namespace App\Filament\Resources\PricingPlans\Schemas;

use App\Models\PricingPlan;
use App\Models\Service;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PricingPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Gói giá')->schema([
                        TextInput::make('name')->label('Tên gói')->required()->maxLength(255),
                        Group::make([
                            TextInput::make('price_prefix')->label('Chữ trước giá')->maxLength(30)->placeholder('Từ'),
                            TextInput::make('price')->label('Giá')->required()->maxLength(60)->placeholder('12.000.000đ'),
                            TextInput::make('price_suffix')->label('Chữ sau giá')->maxLength(30)->placeholder('/năm'),
                        ])->columns(3),
                        Textarea::make('summary')->label('Mô tả ngắn')->rows(2),
                        Textarea::make('features')->label('Hạng mục trong gói')->rows(6)
                            ->helperText('Mỗi dòng một hạng mục. Dán thẳng từ Excel hoặc Word được.')
                            ->formatStateUsing(fn (mixed $state): string => is_array($state) ? implode("\n", $state) : (string) $state)
                            ->dehydrateStateUsing(fn (?string $state): array => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $state))))),
                    ])->columns(1),
                ])->columnSpan(['default' => 1, 'lg' => 2]),
                Group::make([
                    Section::make('Gói của dịch vụ nào')->schema([
                        Select::make('service_id')->label('Thuộc dịch vụ')->required()->native(false)->searchable()
                            ->options(self::services(...))
                            ->helperText('Trang Bảng giá xếp gói theo dịch vụ này. Bấm "Xem chi tiết" ở trang chủ cũng mở trang của dịch vụ này.'),
                        Select::make('services')->label('Hiện thêm ở dịch vụ khác')->multiple()->searchable()->native(false)
                            ->options(self::services(...))
                            ->dehydrated(false)
                            ->afterStateHydrated(fn (Select $component, ?PricingPlan $record) => $component->state(
                                $record?->services()->whereKeyNot($record->service_id ?? 0)->pluck('services.id')->map(strval(...))->all() ?? [],
                            ))
                            // The service the plan belongs to always shows it, whatever is picked here.
                            ->saveRelationshipsUsing(fn (PricingPlan $record, ?array $state) => $record->services()->sync(array_filter([$record->service_id, ...$state ?? []])))
                            ->helperText('Ví dụ gói Website Doanh nghiệp hiện cả ở Website du lịch, Website nội thất. Sửa giá một lần là đổi ở mọi nơi.'),
                    ]),
                    Section::make('Hiển thị')->schema([
                        Toggle::make('is_featured')->label('Gói nổi bật'),
                        TextInput::make('badge')->label('Nhãn gói nổi bật')->maxLength(60)->placeholder('Phổ biến nhất'),
                        TextInput::make('cta_label')->label('Chữ trên nút')->maxLength(60)->placeholder('Nhận tư vấn'),
                        Toggle::make('is_active')->label('Đang hiển thị')->default(true),
                        TextInput::make('order')->label('Thứ tự')->numeric()->default(0),
                    ]),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }

    /** @return array<string, array<int, string>> category => its services */
    private static function services(): array
    {
        return Service::query()->ordered()->with('group')->get()
            ->groupBy(fn (Service $service): string => $service->group?->name ?? 'Chưa có danh mục')
            ->map(fn ($services): array => $services->pluck('name', 'id')->all())->all();
    }
}
