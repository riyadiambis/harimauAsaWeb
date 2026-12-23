<?php

/*
 * Sandi akun uji. Repo ini publik, jadi nilainya HANYA di .env dan tidak pernah
 * ditulis di kode, dokumen, atau tes. Isi otomatis: php artisan akun-uji:acak-sandi
 */
return [
    'sandi' => [
        'adminmin' => env('SANDI_UJI_ADMINMIN'),
        'gurubesar' => env('SANDI_UJI_GURUBESAR'),
        'sekbenuang' => env('SANDI_UJI_SEKBENUANG'),
        'editorcoba1' => env('SANDI_UJI_EDITORCOBA1'),
        'wargacoba1' => env('SANDI_UJI_WARGACOBA1'),
        'anggotacoba1' => env('SANDI_UJI_ANGGOTACOBA1'),
        'pendingcoba1' => env('SANDI_UJI_PENDINGCOBA1'),
    ],
];
