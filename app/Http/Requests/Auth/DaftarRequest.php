<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\SandiKuat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DaftarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Huruf besar dinormalkan jadi lowercase sebelum divalidasi (A-10), jadi
     * "Riyadi" diterima dan tersimpan sebagai "riyadi". Spasi dan karakter lain
     * tetap ditolak karena tidak lolos pola A-1.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge(['username' => Str::lower((string) $this->input('username'))]);
        }
    }

    /**
     * A-2 ditambah PRD v5 bab 13.2: nomor WhatsApp supaya pengurus bisa
     * menghubungi, ranting kalau sudah tahu, dan persetujuan wali untuk yang
     * belum 18 tahun. Umurnya sendiri tidak ditanyakan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            // Rule::unique menanyakan tabel langsung tanpa scope soft delete, jadi
            // username milik akun yang sudah dihapus tetap terhitung terpakai —
            // sama seperti unique index di database.
            'username' => [...User::aturanUsername(), Rule::unique('users', 'username')],
            'no_hp' => ['required', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'ranting_id' => ['nullable', Rule::exists('ranting', 'id')],
            'persetujuan' => ['required', Rule::in(['sendiri', 'wali'])],
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72', 'confirmed', new SandiKuat(is_string($this->input('username')) ? $this->input('username') : null)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.max' => 'Username maksimal 20 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, dan garis bawah (_).',
            'username.unique' => 'Username ini sudah dipakai. Coba yang lain.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_hp.regex' => 'Tulis nomor HP seperti 081234567890, tanpa spasi.',
            'ranting_id.exists' => 'Pilih ranting dari daftar.',
            'persetujuan.required' => 'Pilih salah satu. Kalau belum 18 tahun, minta izin orang tua atau wali dulu.',
            'persetujuan.in' => 'Pilih salah satu.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi paling panjang 72 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
