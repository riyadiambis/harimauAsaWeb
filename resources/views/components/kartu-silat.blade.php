@props(['member', 'sabuk', 'qr' => null, 'foto' => null])

{{-- BR-57: kartu yang sesuai kedudukannya. --}}
@if ($member->berkartuWarga())
    <x-kartu-warga :$member :$sabuk :$qr :$foto {{ $attributes }} />
@else
    <x-kartu-siswa :$member :$sabuk :$qr :$foto {{ $attributes }} />
@endif
