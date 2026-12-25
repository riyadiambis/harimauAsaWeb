{{-- Gaya ditulis di sini karena panel Filament tidak memuat Tailwind aplikasi. --}}
<x-filament-panels::page>
    <style>
        .abs{display:grid;gap:24px;font-size:16px;line-height:1.5}
        .abs-pilih{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr))}
        .abs-pilih label{display:grid;gap:6px;font-weight:600}
        .abs-pilih :is(select,input){min-height:48px;width:100%;padding:0 16px;border-radius:12px;border:1px solid #7587b5;background-color:#fff;font-size:16px;font-weight:500}
        .abs-orang{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:14px 0;border-bottom:1px solid #c5d1ee}
        .abs-orang legend{float:left;font-weight:700}
        .abs-tiga{display:flex;gap:8px}
        .abs-tiga label{position:relative;cursor:pointer}
        .abs-tiga input{position:absolute;inset:0;opacity:0;cursor:pointer}
        .abs-tiga span{display:grid;place-items:center;min-height:48px;padding:0 18px;border-radius:999px;border:1px solid #7587b5;font-weight:600}
        .abs-tiga input:focus-visible+span{outline:3px solid #f2913d;outline-offset:2px}
        .abs-tiga .hadir:checked+span{background:#14563a;border-color:#14563a;color:#fff}
        .abs-tiga .izin:checked+span{background:#23408c;border-color:#23408c;color:#fff}
        .abs-tiga .tidak:checked+span{background:#8b1d16;border-color:#8b1d16;color:#fff}
        .abs-kaki{display:flex;flex-wrap:wrap;gap:12px;padding-top:20px}
        .abs-sesi{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 16px;padding:10px 0;border-bottom:1px solid #c5d1ee}
        .abs-sesi div{display:flex;gap:16px}
        .abs-sesi button{min-height:48px;font-weight:700;text-decoration:underline;text-underline-offset:4px;cursor:pointer}
        .abs-kunci{margin-top:20px;padding:14px 18px;border-radius:12px;background:#e4ebfb;font-weight:600}
        .abs-alasan{display:grid;gap:6px;margin-top:16px;font-weight:600}
        .abs-alasan textarea{width:100%;padding:12px 16px;border-radius:12px;border:1px solid #7587b5;background:#fff;font-weight:500}
        .abs-asal{display:block;font-weight:500;color:#4a5a86}
        .abs-bantah{flex-basis:100%;margin:10px 0 0;padding:12px 16px;border-radius:12px;background:#fde3cb;color:#6b2a06}
        .abs-bantah button{min-height:48px;font-weight:700;text-decoration:underline;text-underline-offset:4px;cursor:pointer}
        .abs-orang:disabled .abs-tiga label{cursor:default}
        .abs-orang:disabled .abs-tiga input:not(:checked)+span{opacity:.45}
        @media(max-width:560px){.abs-orang{display:block}.abs-orang legend{float:none;margin-bottom:8px}.abs-tiga{display:grid;grid-template-columns:1fr 1fr 1.4fr}.abs-tiga span{padding:0 8px}.abs-kaki>*{flex:1 1 100%}}
    </style>

    <div class="abs">
        <x-filament::section :heading="$sudahAda ? 'Ubah absensi' : 'Isi absensi'">
            <div class="abs-pilih">
                <label>Ranting
                    <select wire:model.live="ranting">
                        @foreach ($daftarRanting as $id => $nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach
                    </select>
                </label>
                <label>Tanggal<input type="date" wire:model.live="tanggal" max="{{ today()->toDateString() }}"></label>
                <label>Materi latihan, boleh kosong<input type="text" wire:model="catatan" maxlength="200" placeholder="Misalnya kuda-kuda dasar"></label>
            </div>

            @if ($terkunci)
                <p class="abs-kunci">Absensi ini lewat {{ App\Models\Latihan::HARI_KUNCI }} hari, jadi sudah terkunci. {{ $pusat ? 'Kamu masih bisa mengubahnya dengan menulis alasan.' : 'Kalau ada yang salah, hubungi pengurus pusat.' }}</p>
                @if ($pusat)<label class="abs-alasan">Alasan perubahan<textarea wire:model="alasan" rows="2" maxlength="300"></textarea></label>@endif
            @endif

            <form wire:submit="simpan" wire:key="{{ $ranting }}-{{ $tanggal }}" style="margin-top:20px">
                @forelse ($anggota as $m)
                    <fieldset class="abs-orang" wire:key="orang-{{ $m->id }}" @disabled($terkunci && ! $pusat)>
                        <legend>{{ $m->user->nama }}@if ($asal = $rincian->get($m->id)?->asal())<span class="abs-asal">{{ $asal }}</span>@endif</legend>
                        <div class="abs-tiga">
                            @foreach (App\Models\Kehadiran::LABEL as $nilai => $label)
                                <label><input type="radio" class="{{ $nilai }}" name="hadir-{{ $m->id }}" value="{{ $nilai }}" wire:model="status.{{ $m->id }}"><span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                        @if ($rincian->get($m->id)?->dibantah())
                            <p class="abs-bantah"><strong>Kata orangnya:</strong> {{ $rincian->get($m->id)->keberatan }}<br>Ganti tandanya lalu simpan, atau <button type="button" wire:click="tutupKeberatan({{ $m->id }})">catatannya sudah benar</button></p>
                        @endif
                    </fieldset>
                @empty
                    <p>{{ $daftarRanting === [] ? 'Kamu belum terikat ranting mana pun. Minta pengurus mengisi rantingmu.' : 'Belum ada anggota aktif di ranting ini.' }}</p>
                @endforelse

                @if ($anggota->isNotEmpty() && (! $terkunci || $pusat))
                    <div class="abs-kaki">
                        <x-filament::button type="submit" size="lg">Simpan absensi</x-filament::button>
                        <x-filament::button type="button" size="lg" color="gray" wire:click="semuaHadir">Tandai semua hadir</x-filament::button>
                    </div>
                @endif
            </form>
        </x-filament::section>

        <x-filament::section heading="Latihan terakhir di ranting ini">
            @forelse ($terakhir as $l)
                <div class="abs-sesi" wire:key="sesi-{{ $l->id }}">
                    <span><strong>{{ $l->tanggal->translatedFormat('l, j F Y') }}</strong><br>{{ $l->hadir_count }} dari {{ $l->kehadiran_count }} hadir{{ $l->catatan ? ', '.$l->catatan : '' }}</span>
                    <div>
                        <button type="button" wire:click="buka({{ $l->id }})" aria-label="Buka absensi {{ $l->tanggal->translatedFormat('j F Y') }}">Buka</button>
                        @if (! $l->terkunci() || ($pusat && (int) $ranting === $l->ranting_id && $tanggal === $l->tanggal->toDateString()))<button type="button" wire:click="hapus({{ $l->id }})" wire:confirm="Hapus absensi {{ $l->tanggal->translatedFormat('j F Y') }}? Catatan hadir semua orang di hari itu ikut hilang." aria-label="Hapus absensi {{ $l->tanggal->translatedFormat('j F Y') }}">Hapus</button>@endif
                    </div>
                </div>
            @empty
                <p>Belum ada absensi.</p>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>
