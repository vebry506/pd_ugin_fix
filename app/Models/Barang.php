<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'nama',
    'satuan',
    'stok',
    'stok_min',
    'harga_beli',
    'harga_jual',
])]
class Barang extends Model
{
    use HasFactory;

    protected $table = 'barang';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok' => 'decimal:2',
            'stok_min' => 'decimal:2',
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
        ];
    }

    /**
     * Get stock mutation records for this item.
     */
    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'barang_id');
    }

    /**
     * Get transactions linked to this item.
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'barang_id');
    }

    /**
     * Check whether current stock is at or below minimum threshold.
     */
    public function isStokMenipis(): bool
    {
        return (float) $this->stok <= (float) $this->stok_min;
    }
}
