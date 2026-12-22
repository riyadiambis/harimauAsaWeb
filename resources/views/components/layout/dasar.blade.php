@props(['judul' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b1438">
    <title>{{ $judul ? $judul.' - '.config('app.name') : config('app.name') }}</title>
    <link rel="icon" href="{{ asset('gambar/logo.png') }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'min-h-screen font-sans text-isi text-ink antialiased']) }}>
    {{ $slot }}
</body>
</html>
