<?php

namespace App\Models;

use App\Enums\StatusKonten;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tanggal',
    'platform',
    'judul',
    'status',
    'jangkauan',
    'link',
])]
class KontenMedsos extends Model
{
    use HasFactory;

    protected $table = 'konten_medsos';

    /**
     * Default attribute values for unsaved instances.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusKonten::Rencana->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => StatusKonten::class,
            'jangkauan' => 'integer',
        ];
    }
}
