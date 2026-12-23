<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Perangkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A-16: di mana saja akun ini sedang masuk, dan cara mengeluarkan yang lain.
 */
class PerangkatController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.perangkat', ['perangkat' => Perangkat::milik($request->user(), $request->session()->getId())]);
    }

    public function keluarkan(Request $request): RedirectResponse
    {
        $request->validate(['sandi' => ['required', 'string', 'current_password']], [
            'sandi.required' => 'Isi kata sandimu dulu.',
            'sandi.current_password' => 'Kata sandinya salah.',
        ]);

        Perangkat::keluarkanYangLain($request->user(), $request->session()->getId());

        return redirect()->route('perangkat')->with('status', 'Semua perangkat lain sudah dikeluarkan.');
    }
}
