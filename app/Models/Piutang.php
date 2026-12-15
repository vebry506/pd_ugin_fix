<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tanggal',
    'nama_pembeli',
    'keterangan',
    'piutang_baru',
    'cicilan',
    'no_bukti',
])]
class Piutang extends Model
{
    use HasFactory;

    protected $table = 'piutang';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'piutang_baru' => 'integer',
            'cicilan' => 'integer',
        ];
    }

    /**
     * Get transactions linked to this receivable entry.
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'piutang_id');
    }
}
