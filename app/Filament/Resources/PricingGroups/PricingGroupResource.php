<?php

namespace App\Filament\Resources\PricingGroups;

use App\Filament\NavigationGroup;
use App\Filament\Resources\PricingGroups\Pages\ManagePricingGroups;
use App\Models\PricingGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PricingGroupResource extends Resource
{
    protected static ?string $model = PricingGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Services;

    protected static ?string $navigationLabel = 'Nhóm bảng giá';

    protected static ?string $modelLabel = 'nhóm bảng giá';

    protected static ?string $pluralModelLabel = 'Nhóm bảng giá';

    protected static ?int $navigationSort = 51;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên nhóm')->required()->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(fn ($set, $get, ?string $state) => blank($get('slug')) ? $set('slug', Str::slug($state ?? '', '_')) : null),
            TextInput::make('slug')->label('Mã nhóm')->required()->maxLength(30)->alphaDash()->unique(ignoreRecord: true)
                ->disabledOn('edit')->dehydrated()
                ->helperText('Chữ thường không dấu. Các trang gọi nhóm theo mã này nên không đổi sau khi tạo.'),
            Toggle::make('is_tab')->label('Hiện thành tab ở trang Bảng giá')->default(false),
            Toggle::make('is_active')->label('Đang hiển thị')->default(true),
            TextInput::make('order')->label('Thứ tự')->numeric()->default(0),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                TextColumn::make('name')->label('Tên nhóm')->searchable(),
                TextColumn::make('slug')->label('Mã nhóm'),
                TextColumn::make('plans_count')->label('Số gói')->counts('plans'),
                ToggleColumn::make('is_tab')->label('Tab bảng giá'),
                ToggleColumn::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (PricingGroup $record): bool => $record->plans()->exists())
                    ->tooltip('Chỉ xoá được nhóm chưa có gói nào.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePricingGroups::route('/'),
        ];
    }
}
