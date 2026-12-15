<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tanggal',
    'nama_pemasok',
    'keterangan',
    'utang_baru',
    'pembayaran',
    'no_bukti',
])]
class Utang extends Model
{
    use HasFactory;

    protected $table = 'utang';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'utang_baru' => 'integer',
            'pembayaran' => 'integer',
        ];
    }

    /**
     * Get transactions linked to this payable entry.
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'utang_id');
    }
}
