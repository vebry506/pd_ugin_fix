<?php

namespace App\Http\Requests\Barang;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarangRequest extends FormRequest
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
            'kode' => ['required', 'string', 'max:50', Rule::unique('barang', 'kode')],
            'nama' => ['required', 'string', 'max:150'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['required', 'numeric', 'min:0'],
            'stok_min' => ['required', 'numeric', 'min:0'],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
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
            'kode' => 'kode barang',
            'nama' => 'nama barang',
            'satuan' => 'satuan',
            'stok' => 'stok awal',
            'stok_min' => 'stok minimum',
            'harga_beli' => 'harga beli (Rp)',
            'harga_jual' => 'harga jual (Rp)',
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
            'stok.min' => 'Stok tidak boleh bernilai negatif.',
            'stok_min.min' => 'Stok minimum tidak boleh bernilai negatif.',
            'harga_beli.integer' => 'Harga beli harus berupa bilangan bulat rupiah.',
            'harga_jual.integer' => 'Harga jual harus berupa bilangan bulat rupiah.',
        ];
    }
}
