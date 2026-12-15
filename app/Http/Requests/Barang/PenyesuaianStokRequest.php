<?php

namespace App\Http\Requests\Barang;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenyesuaianStokRequest extends FormRequest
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
            'tanggal' => ['required', 'date'],
            'arah' => ['required', Rule::in(['tambah', 'kurang'])],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Nama atribut dalam Bahasa Indonesia untuk pesan validasi.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tanggal' => 'tanggal penyesuaian',
            'arah' => 'jenis penyesuaian',
            'jumlah' => 'jumlah penyesuaian',
            'keterangan' => 'keterangan',
        ];
    }

    /**
     * Pesan kesalahan kustom dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah.gt' => 'Jumlah penyesuaian harus lebih besar dari 0.',
            'keterangan.required' => 'Keterangan penyesuaian stok wajib diisi.',
        ];
    }
}
