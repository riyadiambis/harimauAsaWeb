@props(['latihan', 'tombol' => 'Catatan ini salah'])

{{-- BR-68: orangnya bisa membantah selama absensinya belum terkunci. --}}
<details {{ $attributes->merge(['class' => 'group']) }}>
    <summary class="inline-flex min-h-12 cursor-pointer list-none items-center font-bold underline underline-offset-4 [&::-webkit-details-marker]:hidden">{{ $tombol }}</summary>
    <form method="POST" action="{{ route('latihan.keberatan', $latihan) }}" class="flex flex-col gap-3 pt-1 pb-2">
        @csrf
        <label class="flex flex-col gap-2 font-semibold">Apa yang salah?
            <textarea name="keberatan" rows="2" maxlength="200" required placeholder="Misalnya: aku datang, tapi HP-ku mati" class="w-full rounded-kontrol border border-line-kontrol bg-surface px-4 py-3 font-medium"></textarea>
        </label>
        <x-tombol jenis="gelap">Kirim ke pelatih</x-tombol>
    </form>
</details>
