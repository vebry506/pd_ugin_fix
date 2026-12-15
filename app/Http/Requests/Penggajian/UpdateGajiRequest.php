<?php

namespace App\Http\Requests\Penggajian;

use App\Models\Gaji;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateGajiRequest extends FormRequest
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
            'tunjangan' => ['required', 'integer', 'min:0'],
            'potongan' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * Validasi lanjutan agar total gaji tidak negatif.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['tunjangan', 'potongan'])) {
                    return;
                }

                /** @var Gaji|null $gaji */
                $gaji = $this->route('gaji');
                if ($gaji === null) {
                    return;
                }

                $total = (int) $gaji->pokok + $this->integer('tunjangan') - $this->integer('potongan');
                if ($total < 0) {
                    $validator->errors()->add('potongan', 'Potongan tidak boleh melebihi gaji pokok ditambah tunjangan.');
                }
            },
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
            'tunjangan' => 'tunjangan (Rp)',
            'potongan' => 'potongan (Rp)',
        ];
    }
}
