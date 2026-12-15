<?php

namespace App\Http\Requests\Karyawan;

use App\Enums\StatusKaryawan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKaryawanRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:120'],
            'jabatan' => ['required', 'string', 'max:80'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'tgl_masuk' => ['required', 'date'],
            'gaji_pokok' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(StatusKaryawan::class)],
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
            'nama' => 'nama karyawan',
            'jabatan' => 'jabatan',
            'telepon' => 'nomor telepon',
            'tgl_masuk' => 'tanggal masuk',
            'gaji_pokok' => 'gaji pokok (Rp)',
            'status' => 'status karyawan',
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
            'gaji_pokok.integer' => 'Gaji pokok harus berupa bilangan bulat rupiah.',
            'gaji_pokok.min' => 'Gaji pokok tidak boleh bernilai negatif.',
        ];
    }
}
