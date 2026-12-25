<x-layout.dasar judul="QR sudah lewat" class="bg-canvas">
    <main class="mx-auto flex min-h-screen w-full max-w-[460px] flex-col justify-center gap-4 px-5 py-10">
        <h1 class="rounded-kontrol bg-state-due-latar px-5 py-4 text-center font-judul text-[24px] font-bold text-state-due">QR ini sudah lewat waktunya</h1>
        <p class="text-center">QR siswa hanya berlaku sebentar dan harus dibuka dari akunnya. Minta orangnya membuka Beranda saya, lalu menekan Tunjukkan QR.</p>
        <x-tombol :href="route('beranda')" jenis="gelap">Buka web Harimau Asa</x-tombol>
    </main>
</x-layout.dasar>
