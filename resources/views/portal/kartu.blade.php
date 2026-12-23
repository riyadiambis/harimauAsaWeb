<x-layout.portal judul="Kartu anggota" aktif="saya">
    <x-kepala-portal judul="Kartu anggota" pengantar="Tunjukkan dari HP. Yang memindai QR-nya melihat kartumu masih berlaku atau tidak." :kembali="route('profil-saya')" />

    <x-lembar class="grid items-start gap-5 md:grid-cols-2">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid md:col-span-2">{{ session('status') }}</p>
        @endif

        <x-kartu-anggota :member="$member" :sabuk="$sabuk" :qr="$qr" />

        <section aria-labelledby="judul-qr" class="rounded-kartu bg-surface-alt p-6">
            <h2 id="judul-qr" class="font-judul text-[24px] font-bold">Yang terlihat saat dipindai</h2>
            <p class="mt-2">Nama, nomor induk, tingkat, sabuk, dan rantingmu. Nomor HP dan urusan kas tidak ikut.</p>
            <p class="mt-3">Kalau foto kartumu tersebar, ganti kodenya.</p>
            <form method="POST" action="{{ route('kartu.ganti') }}" class="mt-5">
                @csrf
                <x-tombol jenis="gelap">Ganti kode QR</x-tombol>
            </form>
        </section>
    </x-lembar>
</x-layout.portal>
