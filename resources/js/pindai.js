// BR-66: membaca QR dari kamera. HP Android memakai pembaca bawaannya, yang lain
// (iPhone, laptop) memakai jsQR yang baru diunduh saat dibutuhkan.
const buatPembaca = async () => {
    if ('BarcodeDetector' in window && (await window.BarcodeDetector.getSupportedFormats()).includes('qr_code')) {
        const alat = new window.BarcodeDetector({ formats: ['qr_code'] });

        return async (video) => (await alat.detect(video))[0]?.rawValue;
    }

    const { default: jsQR } = await import('jsqr');
    const kanvas = document.createElement('canvas');
    const kuas = kanvas.getContext('2d', { willReadFrequently: true });

    return async (video) => {
        const skala = Math.min(1, 640 / Math.max(video.videoWidth, video.videoHeight));
        kanvas.width = Math.round(video.videoWidth * skala);
        kanvas.height = Math.round(video.videoHeight * skala);
        kuas.drawImage(video, 0, 0, kanvas.width, kanvas.height);

        return jsQR(kuas.getImageData(0, 0, kanvas.width, kanvas.height).data, kanvas.width, kanvas.height, { inversionAttempts: 'dontInvert' })?.data;
    };
};

/** Menyalakan kamera dan memanggil `terbaca` untuk tiap QR. Yang sama diabaikan beberapa detik. */
async function mulai(video, terbaca) {
    const aliran = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } } });
    let hidup = true;
    const matikan = () => {
        hidup = false;
        aliran.getTracks().forEach((t) => t.stop());
        video.srcObject = null;
    };

    try {
        video.srcObject = aliran;
        await video.play();
        const baca = await buatPembaca();
        const tadi = new Map();

        const putar = async () => {
            if (!hidup) {
                return;
            }

            if (video.readyState >= 2 && !document.hidden) {
                const isi = await baca(video).catch(() => null);

                if (isi && hidup && performance.now() - (tadi.get(isi) ?? -Infinity) > 5000) {
                    await terbaca(isi);
                    tadi.set(isi, performance.now());
                }
            }

            setTimeout(putar, 120);
        };

        putar();
    } catch (galat) {
        matikan();
        throw galat;
    }

    const jalur = aliran.getVideoTracks()[0];

    return {
        matikan,
        // Latihan malam: lampu belakang HP, kalau perangkatnya mengizinkan.
        punyaSenter: Boolean(jalur.getCapabilities?.().torch),
        senter: (nyala) => jalur.applyConstraints({ advanced: [{ torch: nyala }] }),
    };
}

// Vite membuang export dari berkas masuk, jadi panelnya mengambil lewat window.
window.pindaiQR = mulai;
