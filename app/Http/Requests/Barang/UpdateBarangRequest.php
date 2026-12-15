<?php

namespace App\Http\Requests\Barang;

use App\Models\Barang;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateBarangRequest extends StoreBarangRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Barang|null $barang */
        $barang = $this->route('barang');

        return [
            'kode' => ['required', 'string', 'max:50', Rule::unique('barang', 'kode')->ignore($barang?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok_min' => ['required', 'numeric', 'min:0'],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
        ];
    }
}
