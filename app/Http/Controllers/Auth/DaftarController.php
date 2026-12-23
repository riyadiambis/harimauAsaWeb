<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DaftarRequest;
use App\Models\Ranting;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DaftarController extends Controller
{
    public function create(): View
    {
        return view('auth.daftar', ['ranting' => Ranting::with('wilayah')->orderBy('nama')->get()]);
    }

    public function store(DaftarRequest $request): RedirectResponse
    {
        // Kolom jebakan yang tidak terlihat orang. Mesin yang mengisinya mengira
        // pendaftarannya berhasil.
        if ($request->filled('situs')) {
            return redirect()->route('daftar.selesai');
        }

        // Transaksi supaya tidak pernah ada user tanpa baris member — akun tanpa
        // member berarti akun tanpa status, dan pemeriksaan pending jadi bocor.
        DB::transaction(function () use ($request): void {
            $user = User::create($request->safe()->only(['nama', 'username', 'no_hp', 'password']));

            $user->member()->create([
                'status' => 'pending',
                'ranting_id' => $request->validated('ranting_id'),
                'persetujuan' => $request->validated('persetujuan'),
                'tanggal_gabung' => now(),
            ]);
        });

        // A-4: JANGAN auto-login. Pendaftar diarahkan ke halaman konfirmasi.
        return redirect()->route('daftar.selesai');
    }

    public function selesai(): View
    {
        return view('auth.daftar-selesai', [
            'tautanPengurus' => Setting::tautanPengurus('Halo, saya baru mendaftar di web Harimau Asa. Mohon ditinjau.'),
        ]);
    }
}
