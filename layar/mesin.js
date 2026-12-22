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
let hidup = [];
function pasang(nama, props, wadah) {
  const L = window.LAYAR[nama]; kelas[nama] ??= L.logika(DCLogic);
  const t = document.createElement('template'); t.innerHTML = L.isi;
  const k = new kelas[nama](props); const anak = new Map();
  const gambar = () => { const f = document.activeElement, i = f && wadah.contains(f) ? [...wadah.querySelectorAll('button,a,input')].indexOf(f) : -1; const hasil = document.createDocumentFragment(); let no = 0; const ctx = { nomor: () => no++, anak }; susun(t.content, k.renderVals(), hasil, ctx); wadah.replaceChildren(hasil); if (i >= 0) wadah.querySelectorAll('button,a,input')[i]?.focus({ preventScroll: true }); };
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
  hidup.forEach((k) => k.componentWillUnmount && k.componentWillUnmount()); hidup = [];
  document.title = window.LAYAR[n].judul + ' | Harimau Asa'; akar.className = /^(Hp|Android)/.test(n) ? 'hp' : '';
  const w = document.createElement('div'); w.className = 'masuk'; akar.replaceChildren(w); pasang(n, {}, w); window.scrollTo(0, 0);
}
let ptr; window.addEventListener('hashchange', buka); window.addEventListener('resize', () => { clearTimeout(ptr); ptr = setTimeout(buka, 150); });
document.addEventListener('submit', (e) => e.preventDefault()); buka();
})();
