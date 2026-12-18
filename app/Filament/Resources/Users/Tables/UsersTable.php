<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(10)
            ->striped()
            ->columns([
                TextColumn::make('name')
                    ->label('Nama & Email')
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    ->weight('bold')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('role')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ADMIN' ? 'primary' : 'info')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('pengajuan_password')
                    ->label('Reset Password')
                    ->badge()
                    ->state(function (User $record): string {
                        $latest = $record->latestPasswordResetRequest;
                        if (! $latest) {
                            return '-';
                        }
                        if ($latest->status === 'PENDING') {
                            return 'Menunggu Persetujuan';
                        }

                        return $latest->isTokenValid() ? 'Link Aktif (24 Jam)' : 'Kedaluwarsa';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Menunggu Persetujuan' => 'warning',
                        'Link Aktif (24 Jam)' => 'success',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('tanggal_daftar')
                    ->label('Terdaftar')
                    ->date('d M Y')
                    ->sortable()
                    ->visibleFrom('lg')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                UserResource::makeChangePasswordAction(),
                Action::make('izinkan_ubah_password')
                    ->label('Izinkan Ubah Password')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Terbitkan Link Ubah Password')
                    ->modalDescription(fn (User $record) => "Izinkan {$record->name} ({$record->email}) mengubah password? Link unik akan aktif selama 24 jam.")
                    ->action(function (User $record): void {
                        $token = Str::random(64);

                        $req = PasswordResetRequest::query()
                            ->where('user_id', $record->id)
                            ->where('status', 'PENDING')
                            ->latest('id')
                            ->first();

                        if ($req) {
                            $req->update([
                                'status' => 'APPROVED',
                                'token' => $token,
                                'approved_by' => auth()->id(),
                                'approved_at' => now(),
                                'expires_at' => now()->addHours(24),
                            ]);
                        } else {
                            $req = PasswordResetRequest::create([
                                'user_id' => $record->id,
                                'email' => $record->email,
                                'status' => 'APPROVED',
                                'token' => $token,
                                'approved_by' => auth()->id(),
                                'approved_at' => now(),
                                'expires_at' => now()->addHours(24),
                            ]);
                        }

                        $link = url("/ubah-password/{$token}");

                        ActivityLog::record(
                            'Izinkan Ubah Password',
                            "Admin menerbitkan link ubah password untuk {$record->name} ({$record->email}).",
                            $req
                        );

                        Notification::make()
                            ->title('Link Ubah Password Diterbitkan')
                            ->body("Berikan link ini kepada {$record->name}: {$link}")
                            ->success()
                            ->persistent()
                            ->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
