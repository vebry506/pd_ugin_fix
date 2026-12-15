<?php

namespace App\Http\Requests\PiutangUtang;

use App\Services\KasService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUtangRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_entri' => ['required', Rule::in(['baru', 'bayar'])],
            'tanggal' => ['required', 'date'],
            'nama_pemasok' => ['required', 'string', 'max:150'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'no_bukti' => ['nullable', 'string', 'max:60'],
            'kategori' => ['nullable', 'string', Rule::in(KasService::KATEGORI)],
        ];
    }

    /**
     * Nama atribut dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jenis_entri' => 'jenis pencatatan',
            'tanggal' => 'tanggal',
            'nama_pemasok' => 'nama pemasok',
            'jumlah' => 'jumlah (Rp)',
            'keterangan' => 'keterangan',
            'no_bukti' => 'no. bukti',
            'kategori' => 'kategori kas',
        ];
    }

    /**
     * Pesan validasi kustom dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah.min' => 'Nominal utang/pembayaran harus lebih besar dari Rp 0.',
            'jumlah.integer' => 'Nominal harus berupa bilangan bulat rupiah.',
        ];
    }
}
