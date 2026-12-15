<?php

namespace App\Models;

use App\Enums\TipeMutasiStok;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'barang_id',
    'tanggal',
    'tipe',
    'jumlah',
    'keterangan',
    'transaksi_id',
])]
class MutasiStok extends Model
{
    use HasFactory;

    protected $table = 'mutasi_stok';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tipe' => TipeMutasiStok::class,
            'jumlah' => 'decimal:2',
        ];
    }

    /**
     * Get the item associated with this stock mutation.
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Get the optional transaction associated with this stock mutation.
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}
