<?php

namespace App\Models;

use App\Enums\StatusKaryawan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama',
    'jabatan',
    'telepon',
    'tgl_masuk',
    'gaji_pokok',
    'status',
])]
class Karyawan extends Model
{
    use HasFactory;

    protected $table = 'karyawan';

    /**
     * Default attribute values for unsaved instances.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusKaryawan::Aktif->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_masuk' => 'date',
            'gaji_pokok' => 'integer',
            'status' => StatusKaryawan::class,
        ];
    }

    /**
     * Get salary records for this employee.
     */
    public function gaji(): HasMany
    {
        return $this->hasMany(Gaji::class, 'karyawan_id');
    }

    /**
     * Get transactions associated with this employee.
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'karyawan_id');
    }
}
