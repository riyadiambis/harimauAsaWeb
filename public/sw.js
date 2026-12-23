/*
 * Menyimpan berkas tampilan di perangkat: gaya, skrip, huruf, dan gambar.
 * Halaman, data kas, foto anggota, dan bukti bayar TIDAK pernah disimpan.
 * Ganti angka di SIMPANAN kalau aturan di berkas ini berubah.
 */
const SIMPANAN = 'harimau-1';
const LURING = '/luring.html';
const BATAS = 160;

// Nama atau alamatnya berganti setiap isinya berubah, jadi aman dipakai terus.
const tetap = (u) => u.pathname.startsWith('/build/assets/') || u.pathname.startsWith('/fonts/') || (/^\/(js\/filament|css\/filament|livewire)/.test(u.pathname) && /\.(js|css)$/.test(u.pathname) && u.search !== '');
const gambar = (u) => u.pathname.startsWith('/gambar/');

const ambil = async (permintaan) => {
    try {
        return await fetch(permintaan);
    } catch {
        // Sinyal putus sebentar: sekali lagi sebelum menyerah.
        await new Promise((lanjut) => setTimeout(lanjut, 900));

        return fetch(permintaan);
    }
};

const simpan = async (permintaan, jawaban) => {
    if (!jawaban.ok || jawaban.type !== 'basic') {
        return;
    }

    const lemari = await caches.open(SIMPANAN);
    await lemari.put(permintaan, jawaban);

    const isi = await lemari.keys();
    await Promise.all(isi.filter((p) => !p.url.endsWith(LURING)).slice(0, Math.max(0, isi.length - BATAS)).map((p) => lemari.delete(p)));
};

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(SIMPANAN).then((lemari) => lemari.addAll([LURING, '/gambar/logo-kecil.webp'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((nama) => Promise.all(nama.filter((n) => n.startsWith('harimau-') && n !== SIMPANAN).map((n) => caches.delete(n)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
    const u = new URL(e.request.url);

    if (e.request.method !== 'GET' || u.origin !== self.location.origin) {
        return;
    }

    if (e.request.mode === 'navigate') {
        e.respondWith(fetch(e.request).catch(() => caches.match(LURING)));

        return;
    }

    if (!tetap(u) && !gambar(u)) {
        return;
    }

    e.respondWith((async () => {
        const ada = await caches.match(e.request);

        if (ada && tetap(u)) {
            return ada;
        }

        const baru = ambil(e.request).then((jawaban) => {
            e.waitUntil(simpan(e.request, jawaban.clone()));

            return jawaban;
        });

        // Gambar: yang tersimpan tampil dulu, yang baru menggantikannya nanti.
        if (ada) {
            e.waitUntil(baru.catch(() => {}));

            return ada;
        }

        return baru;
    })());
});
