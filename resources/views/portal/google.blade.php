@php($tertaut = $user->google_id !== null)

<x-layout.portal judul="Masuk dengan Google" aktif="saya">
    <x-kepala-portal judul="Masuk dengan Google" pengantar="Supaya tidak perlu mengetik username dan kata sandi." :kembali="route('profil-saya')" />

    <x-lembar class="grid items-start gap-5 md:grid-cols-2">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid md:col-span-2">{{ session('status') }}</p>
        @endif

        <section aria-labelledby="judul-tautan" class="rounded-kartu bg-surface p-6">
            <h2 id="judul-tautan" class="font-judul text-[24px] font-bold">{{ $tertaut ? 'Akun Google tertaut' : 'Tautkan akun Google' }}</h2>
            <p class="mt-2 wrap-break-word">{{ $tertaut ? ($user->google_email ?? 'Tertaut').', sejak '.$user->google_sejak->translatedFormat('j F Y').'.' : 'Isi kata sandimu, lalu pilih akun Googlemu.' }}</p>
            <form method="POST" action="{{ route('google') }}" class="mt-5 flex flex-col gap-5">
                @csrf
                @if ($tertaut) @method('DELETE') @endif
                <x-kolom nama="sandi" label="Kata sandimu" tipe="password" autocomplete="current-password" />
                <x-tombol :jenis="$tertaut ? 'gelap' : 'utama'">{{ $tertaut ? 'Lepas akun Google' : 'Lanjut ke Google' }}</x-tombol>
            </form>
        </section>

        <section aria-labelledby="judul-tahu" class="rounded-kartu bg-surface-alt p-6">
            <h2 id="judul-tahu" class="font-judul text-[24px] font-bold">Yang perlu kamu tahu</h2>
            <p class="mt-2">Web ini hanya menerima alamat emailmu. Isi Gmail, Drive, dan foto Google tidak bisa dibuka.</p>
            <p class="mt-3">Username dan kata sandimu tetap berlaku. Kalau pengurus mereset kata sandimu, tautannya ikut dilepas dan perlu kamu pasang lagi.</p>
        </section>
    </x-lembar>
</x-layout.portal>
