@props(['judul' => null, 'deskripsi' => null, 'gambar' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b1438">
    <title>{{ $judul ? $judul.' - '.config('app.name') : config('app.name') }}</title>
    <meta name="description" content="{{ $deskripsi ??= 'Perguruan silat kuntau dari Melak Ulu, Kutai Barat. Berlatih bersama sejak 2020.' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Pertalian Silat Harimau Asa">
    <meta property="og:title" content="{{ $judul ?? 'Pertalian Silat Harimau Asa' }}">
    <meta property="og:description" content="{{ $deskripsi }}">
    <meta property="og:image" content="{{ $gambar ?? asset('gambar/pratinjau.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="manifest" href="{{ asset('app.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('gambar/ikon-192.png') }}">
    <link rel="icon" href="{{ asset('gambar/logo.png') }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'min-h-screen font-sans text-isi text-ink antialiased']) }}>
    {{ $slot }}
</body>
</html>
