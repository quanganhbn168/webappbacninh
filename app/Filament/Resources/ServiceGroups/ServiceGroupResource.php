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

    protected static ?string $navigationLabel = 'Nhóm dịch vụ';

    protected static ?string $modelLabel = 'nhóm dịch vụ';

    protected static ?string $pluralModelLabel = 'Nhóm dịch vụ';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên nhóm')->required()->maxLength(255),
            Textarea::make('description')->label('Câu mô tả dưới tên nhóm')->rows(2)->maxLength(255),
            Toggle::make('shows_themes')->label('Trang dịch vụ trong nhóm có nút "Xem kho giao diện"')
                ->helperText('Tắt thì nút đó là "Xem bảng giá". Không áp dụng cho dịch vụ vận hành.'),
            Toggle::make('with_hosting_card')->label('Kèm thẻ Hosting / Domain / Email'),
            Toggle::make('is_active')->label('Đang hiển thị')->default(true)
                ->helperText('Tắt thì cả nhóm biến khỏi trang Dịch vụ; trang của từng dịch vụ vẫn mở được.'),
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
                ToggleColumn::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (ServiceGroup $record): bool => $record->services()->exists() || $record->operationServices()->exists())
                    ->tooltip('Chỉ xoá được nhóm chưa có dịch vụ nào.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServiceGroups::route('/'),
        ];
    }
}
