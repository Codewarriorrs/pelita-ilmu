<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

use Illuminate\Database\Eloquent\Model;

class Ruangan extends Model
{
    use Auditable;

    protected string $auditName = 'Ruangan';

    protected $table = 'ruangan';

    protected $fillable = [
        'nama_ruangan',
        'kapasitas',
        'fasilitas',
        'keterangan',
    ];
}
