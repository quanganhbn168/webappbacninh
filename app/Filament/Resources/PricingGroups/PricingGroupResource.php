<?php

namespace App\Filament\Resources\PricingGroups;

use App\Filament\Forms\ComparisonEditor;
use App\Filament\Forms\IconPicker;
use App\Filament\NavigationGroup;
use App\Filament\Resources\PricingGroups\Pages\ManagePricingGroups;
use App\Models\PricingGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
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
            Toggle::make('is_tab')->label('Có trang bảng giá riêng')->default(false)
                ->helperText('Bật thì nhóm hiện trong danh sách ở trang Bảng giá, bấm vào ra trang của nhóm. Nhóm chưa có gói nào thì chưa hiện.'),
            Toggle::make('is_active')->label('Đang hiển thị')->default(true),
            TextInput::make('order')->label('Thứ tự')->numeric()->default(0),
            Section::make('Trang bảng giá của nhóm')->schema([
                TextInput::make('path')->label('Đường dẫn')->prefix('/bang-gia/')->maxLength(120)->alphaDash()->unique(ignoreRecord: true)
                    ->helperText('Để trống thì tự lấy theo tên nhóm. Đổi đường dẫn sẽ làm link cũ không còn dùng được.'),
                Select::make('extra_group_id')->label('Nhóm mua thêm')->native(false)->placeholder('Không có')
                    ->relationship('extraGroup', 'name', fn ($query, ?PricingGroup $record) => $record ? $query->whereKeyNot($record->getKey()) : $query)->preload()
                    ->helperText('Các gói của nhóm này hiện ở phần Mua thêm khi cần.'),
                Textarea::make('summary')->label('Nhóm này là giá của việc gì')->rows(2)->maxLength(500)->columnSpanFull(),
                IconPicker::make('icon')->columnSpanFull(),
            ])->columns(2)->collapsible(),
            Section::make('Bảng so sánh các gói')
                ->visible(fn (?PricingGroup $record): bool => (bool) $record?->plans()->skip(1)->take(1)->exists())
                ->schema([ComparisonEditor::make('comparison')]),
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
                ToggleColumn::make('is_tab')->label('Có trang riêng'),
                ToggleColumn::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                Action::make('view')->label('Xem trang')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (PricingGroup $record): string => $record->url)->openUrlInNewTab()
                    ->visible(fn (PricingGroup $record): bool => $record->is_tab && $record->is_active && $record->plans_count > 0),
                EditAction::make()->modalWidth(Width::SixExtraLarge),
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
