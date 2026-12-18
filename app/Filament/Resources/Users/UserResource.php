<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        return $user?->isAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function makeChangePasswordAction(): Action
    {
        return Action::make('ganti_password')
            ->label('Ganti Password')
            ->icon('heroicon-o-lock-closed')
            ->color('primary')
            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
            ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->modalHeading(fn (User $record): string => "Ganti / Reset Password: {$record->name}")
            ->modalDescription('Masukkan password baru untuk akun ini. Password lama tidak ditampilkan dan password baru disimpan menggunakan hashing Laravel.')
            ->modalSubmitActionLabel('Simpan Password Baru')
            ->form([
                TextInput::make('new_password')
                    ->label('Password Baru')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(8)
                    ->maxLength(255)
                    ->helperText('Minimal 8 karakter.'),
                TextInput::make('new_password_confirmation')
                    ->label('Konfirmasi Password Baru')
                    ->password()
                    ->revealable()
                    ->required()
                    ->same('new_password'),
            ])
            ->action(function (User $record, array $data): void {
                abort_unless(auth()->user()?->can('update', $record), 403);

                $record->update([
                    'password' => Hash::make((string) $data['new_password']),
                ]);

                ActivityLog::record(
                    'Ganti Password User',
                    "Admin mengganti password akun {$record->name} ({$record->email}).",
                    $record
                );

                Notification::make()
                    ->title('Password Berhasil Diperbarui')
                    ->body("Password baru untuk {$record->name} telah disimpan secara aman.")
                    ->success()
                    ->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('latestPasswordResetRequest');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
