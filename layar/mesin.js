// Mesin tampilan kecil untuk demo tanpa backend. Semua data hanya contoh.
(() => {
const PASANGAN = [["Main", "HpBeranda"], ["Profil", "HpProfil"], ["Struktur", "HpStruktur"], ["Kabar", "HpKabar"], ["Artikel", "HpArtikel"], ["ArtikelPengesahan", "HpArtikelPengesahan"], ["ArtikelSabuk", "HpArtikelSabuk"], ["ArtikelPedoman", "HpArtikelPedoman"], ["Galeri", "HpGaleri"], ["WebMasuk", "AndroidMasuk"], ["WebDaftar", "AndroidDaftar"], ["WebMenunggu", "AndroidMenunggu"], ["Dashboard", "AndroidBeranda"], ["DashboardAnggota", "AndroidBerandaAnggota"], ["WebKas", "AndroidKas"], ["WebBayar", "AndroidBayar"], ["WebKumpulan", "AndroidKumpulan"], ["WebMateri", "AndroidMateri"], ["WebMateriDetail", "AndroidMateriDetail"], ["WebPengumuman", "AndroidKabar"], ["WebSaya", "AndroidSaya"], ["WebVerifikasi", "AndroidVerifikasi"]];
const keHp = Object.fromEntries(PASANGAN), keWeb = Object.fromEntries(PASANGAN.map(([a, b]) => [b, a]));
const CADANGAN_HP = { BaganStruktur: 1 };
class DCLogic { constructor(props) { this.props = props; this.state = {}; } setState(p) { this.state = { ...this.state, ...(typeof p === 'function' ? p(this.state) : p) }; this._ulang && this._ulang(); } forceUpdate() { this._ulang && this._ulang(); } renderVals() { return {}; } }
const kelas = {};
const ambil = (v, p) => p.trim() === 'true' ? true : p.trim() === 'false' ? false : p.trim().split('.').reduce((o, k) => (o == null ? undefined : o[k]), v);
const isi = (t, v) => { const m = t.match(/^\s*\{\{([^}]+)\}\}\s*$/); return m ? ambil(v, m[1]) : t.replace(/\{\{([^}]+)\}\}/g, (_, p) => ambil(v, p) ?? ''); };
const camel = (s) => s.replace(/-([a-z])/g, (_, c) => c.toUpperCase());
// ---------- gerak: pegas untuk posisi dan ukuran, lurus untuk warna dan kejernihan
const MINTA = matchMedia('(prefers-reduced-motion: reduce)'), IZIN = () => { try { return localStorage.getItem('harimau-gerak') === 'ya'; } catch { return false; } }, TENANG = { get matches() { return MINTA.matches && !IZIN(); } }, PEGAS = 'cubic-bezier(.3,1.5,.5,1)', HALUS = 'cubic-bezier(.2,.8,.3,1)';
const gerak = (el, k, ms, o = {}) => { if (el && el.animate && !TENANG.matches) return el.animate(k, { duration: ms, easing: PEGAS, fill: 'backwards', ...o }); };
const semua = (w, q) => [...w.querySelectorAll(q)];
const tabAktif = () => { const a = document.querySelector('nav[aria-label="Menu bawah"] a[aria-current]'); return a && a.getBoundingClientRect().left; };
const rekam = (w) => ({ img: new Set(semua(w, 'img').map((i) => i.getAttribute('src'))), buka: semua(w, 'button[aria-expanded]').map((b) => b.getAttribute('aria-expanded')), tekan: semua(w, 'button[aria-pressed]').map((b) => b.getAttribute('aria-pressed')) });
let laga = null;
function pasangLaga(w) { // tetap hidup walau isi layar digambar ulang
  const g = w.querySelector('img[src$="lembah.svg"]'); if (!g || !window.Pertarungan) return; const atas = !!g.closest('header'); if (!atas && TENANG.matches) return;
  if (laga && !laga.selesai) laga.pindah(g); else laga = new Pertarungan(g, { kosong: 'gambar/lembah-kosong.svg', kendali: atas, langsung: !TENANG.matches, saatDiputar: () => { try { localStorage.setItem('harimau-gerak', 'ya'); } catch {} } });
}
function bandingkan(w, d) {
  if (laga) pasangLaga(w);
  semua(w, 'img').forEach((i) => { if (!d.img.has(i.getAttribute('src'))) gerak(i, [{ opacity: 0, transform: 'scale(.86) translateY(10px)' }, { opacity: 1, offset: .4 }, { transform: 'none' }], 520); });
  semua(w, 'button[aria-expanded]').forEach((b, i) => { if (b.getAttribute('aria-expanded') === d.buka[i]) return; gerak(b.querySelector('svg:last-of-type'), [{ transform: b.getAttribute('aria-expanded') === 'true' ? 'rotate(0deg)' : 'rotate(180deg)' }, {}], 380); if (b.getAttribute('aria-expanded') === 'true') gerak(b.nextElementSibling, [{ opacity: 0, transform: 'translateY(-16px)' }, { opacity: 1, transform: 'none' }], 420); });
  semua(w, 'button[aria-pressed]').forEach((b, i) => { if (b.getAttribute('aria-pressed') !== 'true' || d.tekan[i] === 'true') return; gerak(b.querySelector('svg,span'), [{ transform: 'scale(.72)' }, { transform: 'none' }], 460); });
  const daftar = w.querySelector('[aria-label="Pilih daftar"]'); if (daftar) semua(w, 'li').forEach((l, i) => gerak(l, [{ opacity: 0, transform: 'translateX(18px)' }, { opacity: 1, transform: 'none' }], 320, { delay: i * 30, easing: HALUS }));
}
function hidupkan(w, n, lama) {
  pasangLaga(w);
  // jendela rumah kas menyala satu per satu
  semua(w, '[aria-label^="Status kas"] button').forEach((b, i) => { semua(b, 'path').forEach((p) => gerak(p, [{ opacity: 0 }, { opacity: 1 }], 360, { delay: 180 + i * 70, easing: 'ease-out' })); gerak(b.querySelector('svg'), [{ transform: 'scale(.8)' }, { transform: 'none' }], 420, { delay: 180 + i * 70 }); });
  // garis waktu kode terus bergelombang
  const o = w.querySelector('[aria-label="Sisa waktu kode"] path:last-of-type'); if (o) { o.parentNode.style.overflow = 'hidden'; o.setAttribute('d', o.getAttribute('d').replace('M3 8', 'M-21 8 q6 -9 12 0 q6 9 12 0')); gerak(o, [{ transform: 'translateX(0)' }, { transform: 'translateX(24px)' }], 1600, { iterations: Infinity, easing: 'linear', fill: 'none' }); }
  // hasil pembayaran
  if (/^AndroidBayar./.test(n)) { const p = w.querySelector('img,[style*="polygon"]'); gerak(p, [{ opacity: 0, transform: 'scale(.4) rotate(-14deg)' }, { opacity: 1, offset: .35 }, { transform: 'none' }], 680); gerak(w.querySelector('h1'), [{ opacity: 0, transform: 'translateY(18px)' }, { opacity: 1, transform: 'none' }], 420, { delay: 160, easing: HALUS }); }
  // urutan tingkat sabuk
  semua(w, '[role="img"][aria-label^="Tingkat"] span').forEach((s, i) => { s.style.transformOrigin = 'left'; gerak(s, [{ transform: 'scaleX(0)' }, { transform: 'none' }], 380, { delay: 120 + i * 60, easing: HALUS }); });
  // penanda menu bawah meluncur dari tab sebelumnya
  const a = w.querySelector('nav[aria-label="Menu bawah"] a[aria-current]'); if (a && lama != null) { const dx = lama - a.getBoundingClientRect().left; if (dx) gerak(a, [{ transform: `translateX(${dx}px) scaleX(.6)` }, { transform: 'none' }], 460); }
  // garis bagan turun dari Guru Besar
  if (n === 'Struktur') semua(w, 'div[style*="width: 2px"],div[style*="height: 2px"]').forEach((g, i) => { const datar = g.style.height === '2px'; g.style.transformOrigin = datar ? 'center' : 'top'; gerak(g, [{ transform: datar ? 'scaleX(0)' : 'scaleY(0)' }, { transform: 'none' }], 340, { delay: 120 + Math.min(i, 3) * 150, easing: HALUS }); });
  // lembar isi naik di HP
  if (/^Android/.test(n)) { const l = w.querySelector('[style*="border-radius: 36px 36px 0 0"]'); gerak(l, [{ transform: 'translateY(28px)' }, { transform: 'none' }], 420, { easing: HALUS }); }
}
let hidup = [];
function pasang(nama, props, wadah) {
  const L = window.LAYAR[nama]; kelas[nama] ??= L.logika(DCLogic);
  const t = document.createElement('template'); t.innerHTML = L.isi;
  const k = new kelas[nama](props); const anak = new Map();
  const gambar = () => { const f = document.activeElement, i = f && wadah.contains(f) ? [...wadah.querySelectorAll('button,a,input')].indexOf(f) : -1; const hasil = document.createDocumentFragment(); let no = 0; const ctx = { nomor: () => no++, anak }; susun(t.content, k.renderVals(), hasil, ctx); const dulu = wadah.childNodes.length ? rekam(wadah) : null; wadah.replaceChildren(hasil); if (dulu) bandingkan(wadah, dulu); if (i >= 0) wadah.querySelectorAll('button,a,input')[i]?.focus({ preventScroll: true }); };
  k._ulang = gambar; gambar(); k.componentDidMount && k.componentDidMount(); hidup.push(k); return k;
}
function susun(asal, v, ke, ctx) {
  for (const n of asal.childNodes) {
    if (n.nodeType === 3) { ke.append(n.data.includes('{{') ? String(isi(n.data, v) ?? '') : n.data); continue; }
    if (n.nodeType !== 1) continue;
    const tag = n.localName;
    if (tag === 'sc-if') { if (isi(n.getAttribute('value'), v)) susun(n, v, ke, ctx); continue; }
    if (tag === 'sc-for') { const as = n.getAttribute('as'); (isi(n.getAttribute('list'), v) || []).forEach((x, i) => susun(n, { ...v, [as]: x, $index: i }, ke, ctx)); continue; }
    if (tag === 'dc-import') {
      const p = {}; for (const a of n.attributes) if (a.name !== 'name' && a.name !== 'hint-size') p[camel(a.name)] = isi(a.value, v);
      const nama = n.getAttribute('name'), id = ctx.nomor() + nama; let c = ctx.anak.get(id);
      if (!c) { c = { el: document.createElement('div') }; ctx.anak.set(id, c); c.k = pasang(nama, p, c.el); }
      else if (JSON.stringify(c.k.props) !== JSON.stringify(p)) { c.k.props = p; c.k._ulang(); }
      ke.append(c.el); continue;
    }
    const e = n.cloneNode(false);
    for (const a of [...e.attributes]) { if (!a.value.includes('{{')) continue; const x = isi(a.value, v); if (a.name.startsWith('on')) { e.removeAttribute(a.name); if (typeof x === 'function') e.addEventListener(a.name.slice(2), x); } else if (x === undefined || x === null) e.removeAttribute(a.name); else e.setAttribute(a.name, x); }
    susun(n, v, e, ctx); ke.append(e);
  }
}
const akar = document.getElementById('layar'); let sekarang = '';
const sempit = () => window.innerWidth < 760;
function buka() {
  let n = decodeURIComponent(location.hash.slice(1)) || 'Main';
  if (!window.LAYAR[n]) { const el = document.getElementById(n); if (el) { el.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); return; } n = 'Main'; }
  n = sempit() ? (keHp[n] || n) : (keWeb[n] || n);
  if (n === sekarang) return; sekarang = n;
  hidup.forEach((k) => k.componentWillUnmount && k.componentWillUnmount()); hidup = []; if (laga) { laga.hentikan(); laga = null; } const lama = tabAktif();
  document.title = window.LAYAR[n].judul + ' | Harimau Asa'; akar.className = /^(Hp|Android)/.test(n) ? 'hp' : '';
  const w = document.createElement('div'); w.className = 'masuk'; akar.replaceChildren(w); pasang(n, {}, w); window.scrollTo(0, 0); hidupkan(w, n, lama);
}
let ptr; window.addEventListener('hashchange', buka); window.addEventListener('resize', () => { clearTimeout(ptr); ptr = setTimeout(buka, 150); });
document.addEventListener('submit', (e) => e.preventDefault()); buka();
})();
