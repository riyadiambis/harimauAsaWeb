@props(['judul', 'harimau' => 1])

{{-- Tidak menyentuh database maupun sesi: halaman ini juga tampil saat keduanya mati. --}}
<x-layout.dasar :judul="$judul" class="bg-nila text-surface">
    <main class="relative isolate mx-auto flex min-h-screen max-w-[720px] flex-col items-center justify-center gap-5 overflow-hidden px-6 py-16 text-center">
        <img src="{{ asset('gambar/lembah-kosong.svg') }}" alt="" class="fixed inset-0 -z-10 size-full object-cover object-[78%_100%] opacity-45">
        <x-kunang />
        <x-enggang class="left-0 top-[12%]" />
        <img src="{{ asset("gambar/harimau{$harimau}.webp") }}" alt="" width="640" height="485" data-masuk class="napas h-auto w-full max-w-[300px]">
        <h1 class="font-judul text-judul-bagian text-balance">{{ $judul }}</h1>
        <p class="max-w-[32em] text-awan">{{ $slot }}</p>
        <x-tombol :href="url('/')">Kembali ke beranda</x-tombol>
    </main>
</x-layout.dasar>
