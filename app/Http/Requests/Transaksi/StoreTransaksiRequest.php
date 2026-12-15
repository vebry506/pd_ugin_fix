<?php

namespace App\Http\Requests\Transaksi;

use App\Enums\JenisTransaksi;
use App\Services\KasService;
use App\Services\StokService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransaksiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Kosongkan field barang dan jumlah_barang bila kategori bukan mutasi stok.
     */
    protected function prepareForValidation(): void
    {
        if (! in_array($this->input('kategori'), StokService::KATEGORI_MUTASI, true)) {
            $this->merge([
                'barang_id' => null,
                'jumlah_barang' => null,
            ]);
        }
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
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::enum(JenisTransaksi::class)],
            'kategori' => ['required', 'string', Rule::in(KasService::KATEGORI)],
            'jumlah' => ['required', 'integer', 'min:1'],
            'barang_id' => ['nullable', 'integer', 'exists:barang,id', 'required_with:jumlah_barang'],
            'jumlah_barang' => ['nullable', 'numeric', 'gt:0', 'required_with:barang_id'],
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawan,id'],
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
            'tanggal' => 'tanggal transaksi',
            'keterangan' => 'keterangan',
            'jenis' => 'jenis transaksi',
            'kategori' => 'kategori',
            'jumlah' => 'jumlah (Rp)',
            'barang_id' => 'barang',
            'jumlah_barang' => 'jumlah barang',
            'karyawan_id' => 'karyawan',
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
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'jumlah.min' => 'Jumlah transaksi harus lebih besar dari Rp 0.',
            'jumlah.integer' => 'Jumlah transaksi harus berupa bilangan bulat rupiah.',
            'barang_id.required_with' => 'Pilih barang terlebih dahulu jika jumlah barang diisi.',
            'jumlah_barang.required_with' => 'Jumlah barang wajib diisi jika barang dipilih.',
            'jumlah_barang.gt' => 'Jumlah barang harus lebih besar dari 0.',
        ];
    }
}
