<?php

namespace App\Http\Requests;

use App\Rules\GambarAsli;
use Illuminate\Foundation\Http\FormRequest;

class KirimBuktiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('bayar', $this->route('invoice'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['bukti' => ['bail', 'required', 'file', 'max:4096', new GambarAsli]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti.required' => 'Pilih dulu gambar buktinya.',
            'bukti.max' => 'Gambarnya lebih dari 4 MB. Kirim tangkapan layarnya saja.',
            'bukti.uploaded' => 'Gambarnya gagal terkirim. Coba lagi, atau pakai gambar yang lebih kecil.',
        ];
    }
}
