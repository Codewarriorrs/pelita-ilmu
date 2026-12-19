<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PettyCash extends Model
{
    use Auditable;

    protected string $auditName = 'Petty Cash';

    protected $fillable = [
        'saldo',
        'catatan',
        'updated_by',
    ];

    protected $casts = [
        'saldo' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
