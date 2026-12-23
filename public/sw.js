/*
 * Menyimpan berkas tampilan di perangkat: gaya, skrip, huruf, dan gambar.
 * Halaman, data kas, foto anggota, dan bukti bayar TIDAK pernah disimpan.
 * Ganti angka di SIMPANAN kalau aturan di berkas ini berubah.
 */
const SIMPANAN = 'harimau-2';
const LURING = '/luring.html';
const BATAS = 160;

// Gambar yang disiapkan pelan-pelan sesudah halaman pertama selesai dimuat.
const GAMBAR = ['lembah.svg', 'lembah-kosong.svg', 'logo.webp', 'harimau1.webp', 'harimau2.webp', 'harimau3.webp', 'harimau4.webp', 'harimau5.webp', 'harimau6.webp', 'latihan-sore.webp', 'latihan-malam.webp', 'ujian.webp', 'latihan.webp', 'pengesahan.webp', 'jurus.webp', 'lambang-harimau.webp', 'lambang-anggrek.webp', 'lambang-mandau.webp', 'lambang-cakaran.webp', 'lambang-siluet.webp', 'lambang-tombak.webp', 'gulungan.webp', 'jam-pasir.webp'];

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

// Satu per satu, supaya tidak berebut jalur dengan halaman yang sedang dibuka.
self.addEventListener('message', (e) => {
    if (e.data !== 'siapkan-gambar') {
        return;
    }

    e.waitUntil((async () => {
        for (const nama of GAMBAR) {
            const alamat = new Request(`/gambar/${nama}`);

            if (!(await caches.match(alamat))) {
                await fetch(alamat, { priority: 'low' }).then((jawaban) => simpan(alamat, jawaban)).catch(() => {});
            }
        }
    })());
});

// Ketukan pengingat datang kosong. Tulisannya diambil dari web ini, dan kalau
// orangnya sudah keluar, yang tampil hanya kalimat umum tanpa jumlah uang.
self.addEventListener('push', (e) => {
    e.waitUntil((async () => {
        let pesan = { judul: 'Harimau Asa', isi: 'Ada kabar untukmu. Ketuk untuk membuka.', alamat: '/masuk' };

        try {
            const jawaban = await fetch('/pengingat/isi', { credentials: 'same-origin', redirect: 'error', headers: { Accept: 'application/json' } });

            if (jawaban.ok) {
                pesan = await jawaban.json();
            }
        } catch {
            // Belum masuk atau sinyal putus: kalimat umumnya yang dipakai.
        }

        await self.registration.showNotification(pesan.judul, { body: pesan.isi, icon: '/gambar/ikon-192.png', badge: '/gambar/ikon-48.png', tag: 'pengingat', lang: 'id', data: pesan.alamat });
    })());
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    e.waitUntil(self.clients.openWindow(e.notification.data || '/'));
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
