<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    use Auditable;

    protected string $auditName = 'Mata Pelajaran';

    use HasFactory;

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'nama_mapel',
        'jenjang',
        'tingkat_kelas',
    ];

    public function kelompok(): HasMany
    {
        return $this->hasMany(Kelompok::class, 'mapel_id');
    }
}
