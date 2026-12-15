<?php

namespace App\Filament\Resources\Users;

use App\Filament\NavigationGroup;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::System;

    protected static ?int $navigationSort = 15;

    protected static ?string $modelLabel = 'tài khoản';

    protected static ?string $pluralModelLabel = 'Tài khoản';

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->hasRole(config('filament-shield.super_admin.name'), 'admin') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('roles', fn (Builder $query) => $query->where('guard_name', 'admin'))
            ->whereDoesntHave('roles', fn (Builder $query) => $query->where('name', config('filament-shield.super_admin.name')));
    }

    private static function assignableRoles(): Builder
    {
        return Role::query()->where('guard_name', 'admin')
            ->where('name', '!=', config('filament-shield.super_admin.name'));
    }

    private static function syncAdminRoles(User $record, array $names): void
    {
        if (in_array('contributor', $names, true)) {
            $role = Role::findOrCreate('contributor', 'admin');
            if ($role->wasRecentlyCreated) {
                foreach (['ViewAny:Post', 'View:Post', 'Create:Post', 'Update:Post'] as $permission) {
                    $role->givePermissionTo(Permission::findOrCreate($permission, 'admin'));
                }
            }
        }

        $roles = static::assignableRoles()->whereIn('name', $names)->get();
        abort_unless($roles->count() === count($names), 403);
        $record->syncRoles($record->roles->where('guard_name', '!=', 'admin')->merge($roles));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên tác giả')->required()->maxLength(255),
            Select::make('admin_roles')->label('Vai trò')->multiple()->required()->default(['contributor'])
                ->options(fn () => static::assignableRoles()->pluck('name', 'name')->all() + ['contributor' => 'Cộng tác viên'])
                ->afterStateHydrated(function (Select $component, ?User $record): void {
                    if ($record) {
                        $component->state($record->roles->where('guard_name', 'admin')->pluck('name')->all());
                    }
                })
                ->dehydrated(false)
                ->saveRelationshipsUsing(fn (User $record, array $state) => static::syncAdminRoles($record, $state)),
            TextInput::make('email')->label('Email đăng nhập')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Mật khẩu')->password()->revealable()->autocomplete('new-password')
                ->minLength(12)->maxLength(72)->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Để trống nếu giữ mật khẩu hiện tại.' : 'Tối thiểu 12 ký tự.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->description('Đăng nhập tại /admin. Chỉnh quyền của từng vai trò trong Filament Shield.')
            ->columns([
                TextColumn::make('name')->label('Tên tác giả')->searchable()->sortable(),
                TextColumn::make('roles.name')->label('Vai trò')->badge(),
                TextColumn::make('email')->label('Email đăng nhập')->searchable()->copyable(),
                TextColumn::make('created_at')->label('Ngày tạo')->date('d/m/Y')->sortable(),
            ])->recordActions([
                EditAction::make()->databaseTransaction(),
                Action::make('revoke')->label('Thu hồi quyền')->color('danger')->requiresConfirmation()
                    ->modalDescription('Tài khoản sẽ mất quyền vào trang quản trị và rời danh sách này. Các bài viết vẫn được giữ lại.')
                    ->action(fn (User $record) => static::syncAdminRoles($record, [])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
