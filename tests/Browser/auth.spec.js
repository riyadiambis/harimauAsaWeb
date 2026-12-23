import { expect, test } from '@playwright/test';
import { AKUN_PENDING, AKUN_UJI, HALAMAN, periksaHalaman } from './tokens.js';

function harusBersih(hasil) {
    expect(hasil.jumlahToken, 'token warna terbaca').toBeGreaterThan(5);
    expect(hasil.fontTermuat, 'font termuat').toBe(true);
    expect(hasil.warnaLiar, 'warna di luar token').toEqual([]);
    expect(hasil.terlaluKecil, 'teks di bawah 16px').toEqual([]);
    expect(hasil.kontrasKurang, 'kontras di bawah 4,5').toEqual([]);
    expect(hasil.targetKecil, 'target sentuh di bawah 48px').toEqual([]);
    expect(hasil.keluarLayar, 'elemen keluar layar').toEqual([]);
    expect(hasil.gambarRusak, 'gambar rusak').toEqual([]);
    expect(hasil.meluber, 'meluber mendatar').toBe(false);
}

async function masuk(page) {
    await page.goto('/masuk', { waitUntil: 'networkidle' });
    await page.fill('#username', AKUN_UJI.username);
    await page.fill('#password', AKUN_UJI.sandi);
    await Promise.all([page.waitForURL('**/'), page.click('button[type="submit"]')]);
}

for (const { nama, jalur, butuhLogin } of HALAMAN) {
    test.describe(nama, () => {
        test(`sesuai design-tokens`, async ({ page }) => {
            const lebar = page.viewportSize().width;

            if (butuhLogin) {
                await masuk(page);
            }

            await page.goto(jalur, { waitUntil: 'networkidle' });
            await page.waitForFunction(() => document.fonts.status === 'loaded');

            await page.screenshot({
                path: `storage/playwright/${nama}-${lebar}.png`,
                fullPage: true,
            });

            harusBersih(await page.evaluate(periksaHalaman));
        });
    });
}

test('pesan gagal masuk tampil sesuai token', async ({ page }) => {
    const lebar = page.viewportSize().width;

    await page.goto('/masuk', { waitUntil: 'networkidle' });
    await page.fill('#username', AKUN_PENDING.username);
    await page.fill('#password', AKUN_PENDING.sandi);
    await page.click('button[type="submit"]');

    await expect(
        page.getByText('Akun kamu masih menunggu persetujuan pengurus.')
    ).toBeVisible();

    await page.waitForFunction(() => document.fonts.status === 'loaded');
    await page.screenshot({ path: `storage/playwright/masuk-galat-${lebar}.png`, fullPage: true });

    harusBersih(await page.evaluate(periksaHalaman));
});

test('cek ketersediaan username jalan sambil mengetik', async ({ page }) => {
    const lebar = page.viewportSize().width;

    await page.goto('/daftar', { waitUntil: 'networkidle' });

    const kolom = page.locator('#username');

    await kolom.fill('adminmin');
    await expect(page.getByText('Username ini sudah dipakai. Coba yang lain.')).toBeVisible();
    await page.screenshot({ path: `storage/playwright/daftar-terpakai-${lebar}.png`, fullPage: true });

    await kolom.fill('username_baru9');
    await expect(page.getByText('Username tersedia.')).toBeVisible();
    await page.screenshot({ path: `storage/playwright/daftar-tersedia-${lebar}.png`, fullPage: true });

    await kolom.fill('ab');
    await expect(
        page.getByText('Gunakan 4–20 karakter: huruf kecil, angka, dan garis bawah.')
    ).toBeVisible();

    // Indikator harus tetap mengikuti token.
    harusBersih(await page.evaluate(periksaHalaman));
});

test('memilih sabuk mengganti harimau dan keterangannya', async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });

    const putih = page.getByRole('button', { name: 'Putih, warga tingkat 3' });
    await putih.click();

    await expect(putih).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByAltText('Harimau putih')).toBeVisible();
    await expect(page.getByText('mampu mengendalikan diri')).toBeVisible();
});

test('pesilat bertarung, bisa dijeda, dan suaranya menyala sendiri', async ({ page }) => {
    const galat = [];
    page.on('pageerror', (e) => galat.push(e.message));
    await page.goto('/', { waitUntil: 'networkidle' });

    const pesilat = page.locator('[data-laga] g g').first();
    const awal = await pesilat.getAttribute('transform');
    await expect.poll(() => pesilat.getAttribute('transform')).not.toBe(awal);

    // Browser boleh menahan suara sampai ada klik pertama, di mana pun kliknya.
    await page.getByRole('heading', { level: 1 }).click();
    await page.getByRole('button', { name: 'Matikan suara' }).click();
    await expect(page.getByRole('button', { name: 'Nyalakan suara' })).toBeVisible();

    // Pilihan mematikan suara diingat.
    await page.reload({ waitUntil: 'networkidle' });
    await page.getByRole('heading', { level: 1 }).click();
    await page.waitForTimeout(300);
    await page.getByRole('button', { name: 'Nyalakan suara' }).click();
    await expect(page.getByRole('button', { name: 'Matikan suara' })).toBeVisible();

    await page.getByRole('button', { name: 'Jeda pertarungan' }).click();
    await page.waitForTimeout(100);
    const diam = await pesilat.getAttribute('transform');
    await page.waitForTimeout(400);
    expect(await pesilat.getAttribute('transform')).toBe(diam);
    expect(galat).toEqual([]);
});

test('gerak dikurangi: pesilat diam sampai diputar, lalu pilihannya diingat', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/', { waitUntil: 'networkidle' });

    const pesilat = page.locator('[data-laga] g g').first();
    const diam = await pesilat.getAttribute('transform');
    await page.waitForTimeout(700);
    expect(await pesilat.getAttribute('transform')).toBe(diam);
    harusBersih(await page.evaluate(periksaHalaman));

    await page.getByRole('button', { name: 'Putar animasi' }).click();
    await expect.poll(() => pesilat.getAttribute('transform')).not.toBe(diam);

    await page.reload({ waitUntil: 'networkidle' });
    await expect(page.getByRole('button', { name: 'Jeda pertarungan' })).toBeVisible();
});

test('pesilat dan tombolnya langsung terlihat tanpa menggulir', async ({ page }) => {
    const lebar = page.viewportSize().width;
    await page.setViewportSize({ width: lebar, height: 700 });
    await page.goto('/', { waitUntil: 'networkidle' });

    await expect(page.getByRole('button', { name: 'Jeda pertarungan' })).toBeInViewport({ ratio: 1 });
    await expect(page.locator('[data-laga] g g').first()).toBeInViewport({ ratio: 0.9 });
    await page.screenshot({ path: `storage/playwright/beranda-layar-${lebar}.png` });
});
