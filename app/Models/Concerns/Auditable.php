<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

trait Auditable
{
    private const AUDIT_IGNORED = ['password', 'remember_token', 'token', 'created_at', 'updated_at'];

    private const AUDIT_ACTIONS = [
        'created' => 'Tambah',
        'updated' => 'Ubah',
        'deleted' => 'Hapus',
        'restored' => 'Pulihkan',
    ];

    private static bool $auditTableReady = false;

    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAudit('created'));
        static::updated(fn (Model $model) => $model->writeAudit('updated'));
        static::deleted(fn (Model $model) => $model->writeAudit('deleted'));

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(fn (Model $model) => $model->writeAudit('restored'));
        }
    }

    protected function writeAudit(string $event): void
    {
        if (! self::auditTableIsReady()) {
            return;
        }

        if ($event === 'updated') {
            $keys = array_values(array_diff(array_keys($this->getChanges()), self::AUDIT_IGNORED));
            if ($keys === []) {
                return;
            }

            $old = array_intersect_key($this->getOriginal(), array_flip($keys));
            $new = array_intersect_key($this->getAttributes(), array_flip($keys));
        } else {
            $snapshot = array_diff_key($this->getAttributes(), array_flip(self::AUDIT_IGNORED));
            [$old, $new] = match ($event) {
                'deleted' => [$snapshot, []],
                default => [[], $snapshot],
            };
        }

        $label = $this->auditName();
        $subject = $this->auditSubjectLabel();
        $fields = implode(', ', array_keys($old + $new));

        ActivityLog::create(array_merge(ActivityLog::actorAttributes(), [
            'event' => $event,
            'action' => self::AUDIT_ACTIONS[$event].' '.$label,
            'subject_type' => class_basename($this),
            'subject_id' => $this->getKey(),
            'subject_label' => $subject,
            'description' => $label.' '.$subject.($fields !== '' ? ' ('.$fields.')' : ''),
            'changes' => ['old' => $old, 'new' => $new],
        ]));
    }

    protected function auditName(): string
    {
        return property_exists($this, 'auditName') ? $this->auditName : class_basename($this);
    }

    protected function auditSubjectLabel(): string
    {
        foreach (['nama_lengkap', 'nama_kelompok', 'nama_mapel', 'nama_ruangan', 'name'] as $attribute) {
            $value = $this->getAttribute($attribute);
            if (is_string($value) && trim($value) !== '') {
                return $value.' (#'.$this->getKey().')';
            }
        }

        return '#'.$this->getKey();
    }

    private static function auditTableIsReady(): bool
    {
        if (self::$auditTableReady) {
            return true;
        }

        self::$auditTableReady = Schema::hasTable('activity_logs')
            && Schema::hasColumn('activity_logs', 'event');

        return self::$auditTableReady;
    }
}
