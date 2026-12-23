@if (App\Support\Pengingat::aktif() && auth()->user()->wajibIuran())
    <section aria-labelledby="judul-pengingat" x-data="pengingat(@js(config('services.pengingat.publik')), @js(route('pengingat')), @js(csrf_token()))" x-cloak {{ $attributes->merge(['class' => 'rounded-kartu bg-persik p-6 text-malam']) }}>
        <h2 id="judul-pengingat" class="font-judul text-[24px] leading-tight font-bold">Pengingat bayar kas</h2>
        <p class="mt-2" x-text="penjelasan">Perangkat ini memberi tahu kalau kasmu belum dibayar.</p>
        <button type="button" x-show="bisa" @click="ganti()" :aria-pressed="nyala ? 'true' : 'false'" :disabled="sibuk" class="tekan mt-4 inline-flex min-h-14 cursor-pointer items-center rounded-full bg-malam px-7 font-bold text-surface hover:bg-panel disabled:cursor-wait" x-text="sibuk ? 'Sebentar...' : (nyala ? 'Matikan di perangkat ini' : 'Nyalakan di perangkat ini')">Nyalakan di perangkat ini</button>
        <p class="mt-3 font-semibold" role="status" x-show="kabar" x-text="kabar"></p>
    </section>
@endif
