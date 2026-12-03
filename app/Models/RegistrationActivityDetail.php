<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registration_id',
    'jenis_kegiatan',
    'judul_kegiatan',
    'deskripsi_kegiatan',
    'tanggal_pelaksanaan',
    'tanggal_mulai',
    'tanggal_selesai',
    'jumlah_peserta',
    'asal_instansi',
])]
class RegistrationActivityDetail extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'tanggal_pelaksanaan' => 'date',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jumlah_peserta' => 'integer',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
