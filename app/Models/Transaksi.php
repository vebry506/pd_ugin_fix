<?php

namespace App\Models;

use App\Enums\JenisTransaksi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tanggal',
    'no_bukti',
    'keterangan',
    'jenis',
    'kategori',
    'jumlah',
    'barang_id',
    'jumlah_barang',
    'karyawan_id',
    'piutang_id',
    'utang_id',
])]
class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksi';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis' => JenisTransaksi::class,
            'jumlah' => 'integer',
            'jumlah_barang' => 'decimal:2',
        ];
    }

    /**
     * Get the optional item related to this transaction.
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Get the optional employee related to this transaction.
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    /**
     * Get the optional receivable entry related to this transaction.
     */
    public function piutang(): BelongsTo
    {
        return $this->belongsTo(Piutang::class, 'piutang_id');
    }

    /**
     * Get the optional payable entry related to this transaction.
     */
    public function utang(): BelongsTo
    {
        return $this->belongsTo(Utang::class, 'utang_id');
    }

    /**
     * Get stock mutations triggered by this transaction.
     */
    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'transaksi_id');
    }
}
