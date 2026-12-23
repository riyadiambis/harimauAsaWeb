<?php

namespace App\Http\Requests\Auth;

use App\Rules\SandiKuat;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class GantiSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Dua field saja sesuai spek halaman: sandi baru dan konfirmasi. Sandi lama
     * tidak diminta karena alur ini dipakai orang yang baru menerima sandi
     * sementara dari pengurus (A-7).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Yang baru direset sudah membuktikan sandi sementaranya saat masuk.
            ...($this->user()->harus_ganti_sandi ? [] : ['sandi_lama' => ['required', 'string', 'current_password']]),
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72', 'confirmed', new SandiKuat($this->user()->username), function (string $kolom, mixed $isi, Closure $gagal): void {
                if (Hash::check((string) $isi, $this->user()->password)) {
                    $gagal('Kata sandi barunya sama dengan yang lama. Buat yang lain.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sandi_lama.required' => 'Isi kata sandimu yang sekarang.',
            'sandi_lama.current_password' => 'Kata sandi yang sekarang salah.',
            'password.max' => 'Kata sandi paling panjang 72 karakter.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
