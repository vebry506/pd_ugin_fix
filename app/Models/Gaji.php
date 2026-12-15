<?php

namespace App\Models;

use App\Enums\StatusGaji;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'karyawan_id',
    'periode',
    'pokok',
    'tunjangan',
    'potongan',
    'total',
    'status',
    'transaksi_id',
])]
class Gaji extends Model
{
    use HasFactory;

    protected $table = 'gaji';

    /**
     * Default attribute values for unsaved instances.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusGaji::Draft->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pokok' => 'integer',
            'tunjangan' => 'integer',
            'potongan' => 'integer',
            'total' => 'integer',
            'status' => StatusGaji::class,
        ];
    }

    /**
     * Get the employee for this salary record.
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    /**
     * Get the cash transaction created when this salary was marked paid.
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}
