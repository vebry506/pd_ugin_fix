<?php

namespace App\Http\Requests\KontenMedsos;

use App\Enums\StatusKonten;
use App\Services\KontenMedsosService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKontenMedsosRequest extends FormRequest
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
            'platform' => ['required', 'string', Rule::in(KontenMedsosService::PLATFORMS)],
            'judul' => ['required', 'string', 'max:180'],
            'status' => ['required', Rule::enum(StatusKonten::class)],
            'jangkauan' => ['nullable', 'integer', 'min:0'],
            'link' => ['nullable', 'url', 'max:500'],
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
            'tanggal' => 'tanggal tayang',
            'platform' => 'platform',
            'judul' => 'judul konten',
            'status' => 'status konten',
            'jangkauan' => 'jangkauan',
            'link' => 'tautan konten',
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
            'jangkauan.min' => 'Jangkauan tidak boleh bernilai negatif.',
            'link.url' => 'Tautan konten harus berupa URL yang valid (misal https://...).',
        ];
    }
}
