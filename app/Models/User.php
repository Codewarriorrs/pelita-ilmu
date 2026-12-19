<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles; 

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $role
 * @property bool $hide_onboarding_tour
 */
class User extends Authenticatable implements FilamentUser
{
    use Auditable;

    protected string $auditName = 'Pengguna';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'tanggal_daftar',
        'hide_onboarding_tour',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'hide_onboarding_tour' => 'boolean',
        ];
    }

    /**
     * Keamanan Otorisasi Akses Panel Admin / Tentor / Guru.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() || $this->isTentor();
    }

    /**
     * Helper cek apakah role saat ini adalah Administrator.
     */
    public function isAdmin(): bool
    {
        if (strcasecmp((string) ($this->role ?? ''), 'TENTOR') === 0) {
            return false;
        }

        return strcasecmp((string) ($this->role ?? ''), 'ADMIN') === 0
            || $this->hasRole('ADMIN');
    }

    public function latestPasswordResetRequest(): HasOne
    {
        return $this->hasOne(PasswordResetRequest::class)
            ->whereIn('status', ['PENDING', 'APPROVED'])
            ->latestOfMany('id');
    }

    /**
     * Helper cek apakah role saat ini adalah Tentor.
     */
    public function isTentor(): bool
    {
        return strcasecmp((string) ($this->role ?? ''), 'TENTOR') === 0
            || $this->hasRole('TENTOR');
    }
}
