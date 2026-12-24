@props(['ranting', 'keterangan' => null, 'kosong' => 'Belum tahu'])

<div class="flex flex-col gap-1.5">
    <label for="ranting_id" class="text-label font-semibold">Ranting</label>
    <select id="ranting_id" name="ranting_id" @if ($keterangan) aria-describedby="ranting-keterangan" @endif class="h-14 w-full rounded-kontrol border-2 border-line-kontrol bg-surface px-4 text-isi">
        <option value="">{{ $kosong }}</option>
        @foreach ($ranting as $r)
            <option value="{{ $r->id }}" @selected((int) old('ranting_id') === $r->id)>{{ $r->nama }}, {{ $r->wilayah->nama }}</option>
        @endforeach
    </select>
    @if ($keterangan)<p id="ranting-keterangan" class="text-label text-ink-muted">{{ $keterangan }}</p>@endif
    @error('ranting_id')<p class="text-label font-semibold text-state-late">{{ $message }}</p>@enderror
</div>
