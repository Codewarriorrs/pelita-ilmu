<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'event',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{user_id: ?int, user_name: string, user_role: ?string}
     */
    public static function actorAttributes(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return [
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Sistem',
            'user_role' => $user?->role ?? ($user?->isAdmin() ? 'ADMIN' : ($user?->isTentor() ? 'TENTOR' : null)),
        ];
    }

    public static function record(string $action, string $description, ?Model $subject = null): void
    {
        static::create(array_merge(static::actorAttributes(), [
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
        ]));
    }

    private const ALWAYS_HIDDEN_FIELDS = ['password', 'remember_token', 'token'];

    private const ADMIN_ONLY_FIELDS = [
        'no_telp_ortu',
        'no_telp_siswa',
        'nomor_wa',
        'biaya_bulanan',
        'biaya_dibayar',
        'biaya_pendaftaran',
        'saldo',
        'alamat_rumah',
    ];

    public function changeSummary(): ?string
    {
        $old = $this->changes['old'] ?? [];
        $new = $this->changes['new'] ?? [];

        if (! is_array($old) || ! is_array($new) || ($old === [] && $new === [])) {
            return null;
        }

        /** @var User|null $user */
        $user = auth()->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $hidden = $isAdmin
            ? self::ALWAYS_HIDDEN_FIELDS
            : array_merge(self::ALWAYS_HIDDEN_FIELDS, self::ADMIN_ONLY_FIELDS);

        $lines = [];
        $keys = array_values(array_diff(array_keys($old + $new), $hidden));
        if ($keys === []) {
            return null;
        }

        foreach (array_slice($keys, 0, 6) as $field) {
            $before = array_key_exists($field, $old) ? self::displayValue($old[$field]) : '-';
            $after = array_key_exists($field, $new) ? self::displayValue($new[$field]) : '-';
            $lines[] = $field.': '.$before.' → '.$after;
        }

        return implode(' | ', $lines).(count($keys) > 6 ? ' | …' : '');
    }

    private static function displayValue(mixed $value): string
    {
        return match (true) {
            $value === null => '-',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_array($value) => Str::limit((string) json_encode($value), 60),
            default => Str::limit((string) $value, 60),
        };
    }
}
