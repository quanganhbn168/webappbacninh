<?php

namespace App\Filament\Resources\Services\Tables;

use App\Models\Service;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Dịch vụ')->searchable()->sortable()->wrap()
                    ->description(fn (Service $record): string => $record->name),
                TextColumn::make('group.name')->label('Danh mục')->badge(),
                TextColumn::make('own_plans_count')->label('Số gói')->counts('ownPlans'),
                IconColumn::make('noindex')->label('Lên Google')->boolean()->state(fn (Service $record): bool => ! $record->noindex),
                TextColumn::make('menu_key')->label('Mã menu')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('order')->label('Thứ tự')->sortable(),
                IconColumn::make('is_active')->label('Hiển thị')->boolean(),
                TextColumn::make('updated_at')->label('Cập nhật')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('service_group_id')->label('Danh mục')->relationship('group', 'name'),
                TernaryFilter::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
