<?php

namespace App\Filament\Resources\ServiceGroups;

use App\Filament\NavigationGroup;
use App\Filament\Resources\ServiceGroups\Pages\ManageServiceGroups;
use App\Models\ServiceGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ServiceGroupResource extends Resource
{
    protected static ?string $model = ServiceGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Services;

    protected static ?string $navigationLabel = 'Danh mục dịch vụ';

    protected static ?string $modelLabel = 'danh mục dịch vụ';

    protected static ?string $pluralModelLabel = 'Danh mục dịch vụ';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên danh mục')->required()->maxLength(255),
            Textarea::make('description')->label('Câu mô tả dưới tên danh mục')->rows(2)->maxLength(255),
            Toggle::make('shows_themes')->label('Dịch vụ trong danh mục là làm website, landing page')
                ->helperText('Bật thì trang dịch vụ có nút "Xem kho giao diện" và giới thiệu thêm hosting, tên miền, email. Tắt thì có nút "Xem bảng giá" và giới thiệu dịch vụ cùng danh mục.'),
            Toggle::make('is_active')->label('Đang hiển thị')->default(true)
                ->helperText('Tắt thì cả danh mục không hiện ở trang Dịch vụ và Bảng giá; trang của từng dịch vụ vẫn mở được.'),
            TextInput::make('order')->label('Thứ tự')->numeric()->default(0),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                TextColumn::make('name')->label('Tên danh mục')->searchable(),
                TextColumn::make('services_count')->label('Số dịch vụ')->counts('services'),
                ToggleColumn::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (ServiceGroup $record): bool => $record->services()->exists())
                    ->tooltip('Chỉ xoá được danh mục chưa có dịch vụ nào.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServiceGroups::route('/'),
        ];
    }
}
