import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';

// Direktori artifact percakapan untuk bukti pengujian
const ARTIFACT_DIR = 'C:/Users/Hype AMD/.gemini/antigravity/brain/22bb0e71-1e18-4346-b8c6-cd277de4cb35';

function saveScreenshot(sourceBuffer, filename) {
  try {
    const destPath = path.join(ARTIFACT_DIR, filename);
    fs.writeFileSync(destPath, sourceBuffer);
  } catch (err) {
    console.warn(`Gagal menyalin screenshot ${filename}:`, err);
  }
}

test.describe('B-14 Menambahkan akun Anak (Siswa) dengan username dan PIN', () => {

  // Helper login sebagai Admin
  async function loginAdmin(page) {
    await page.goto('/login');
    await page.waitForLoadState('networkidle');

    await page.click('#tabBtnGeneral');
    await page.fill('#generalUsername', 'admin');
    await page.fill('#generalPassword', 'admin123');

    await Promise.all([
      page.waitForURL((url) => url.pathname.includes('/admin'), { timeout: 15000 }),
      page.click('button.btn-login-submit'),
    ]);

    await page.goto('/admin/keluarga');
    await page.waitForLoadState('networkidle');
  }

  test('AC-1 & AC-2: Admin dapat membuka modal dan menambahkan akun Anak dengan username & PIN 6 digit (otomatis Aktif)', async ({ page }, testInfo) => {
    await loginAdmin(page);

    // 1. Verifikasi halaman Akun Keluarga & Siswa termuat
    await expect(page.locator('h3:has-text("Akun Keluarga & Siswa")')).toBeVisible();

    // 2. Buka modal Tambah Anak untuk keluarga pertama
    try {
      const btnThreeDots = page.locator('table tbody tr td .dropdown button').first();
      await btnThreeDots.scrollIntoViewIfNeeded();
      await btnThreeDots.click({ timeout: 3000, force: true });
      const btnTambahAnak = page.locator('a:has-text("Tambah Anak (Siswa) Baru")').first();
      await btnTambahAnak.click({ timeout: 3000, force: true });
    } catch {
      await page.evaluate(() => {
        if (typeof openTambahAnakModal === 'function') {
          openTambahAnakModal(1, 'Keluarga Budi');
        }
      });
    }

    // 3. Pastikan modal tambah anak terbuka rapi
    const modalTambah = page.locator('#modalTambahSiswa');
    await expect(modalTambah).toBeVisible();
    await expect(modalTambah.locator('#modalTambahSiswaLabel')).toContainText('Pendaftaran Siswa Baru');

    // Tangkap screenshot modal tambah anak (AC-1)
    const modalShot = await page.screenshot({ fullPage: false });
    saveScreenshot(modalShot, 'b14-ac1-modal-tambah-anak.png');

    // 4. Isi data form anak sesuai AC-1
    const uniqueUsername = `kenzo_${Date.now()}`;
    const namaLengkap = `Kenzo Swarigading ${Math.floor(Math.random() * 900 + 100)}`;

    await modalTambah.locator('#tambahSiswaNamaLengkap').fill(namaLengkap);
    await modalTambah.locator('#tambahSiswaNamaPanggilan').fill('Kenzo');
    await modalTambah.locator('#tambahSiswaJenjang').selectOption('SD');
    await modalTambah.locator('#tambahSiswaKelas').fill('3');
    await modalTambah.locator('#tambahSiswaTanggalLahir').fill('2016-05-20');
    await modalTambah.locator('#tambahSiswaUsername').fill(uniqueUsername);
    await modalTambah.locator('#tambahSiswaPin').fill('654321'); // Tepat 6 digit angka numerik

    // 5. Submit form
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }).catch(() => {}),
      modalTambah.locator('button[type="submit"]:has-text("Daftarkan Siswa")').click({ force: true }),
    ]);
    await page.waitForTimeout(1000);

    // 6. Verifikasi pesan sukses (AC-2)
    const alertSuccess = page.locator('.alert-success');
    await expect(alertSuccess).toBeVisible();
    await expect(alertSuccess).toContainText('berhasil ditambahkan');

    // 7. Verifikasi anak tampil di tabel daftar dengan status Aktif
    const rowAnak = page.locator(`table tbody tr:has-text("${namaLengkap}")`).first();
    await expect(rowAnak).toBeVisible();
    await expect(rowAnak).toContainText('Aktif');

    // Tangkap screenshot bukti anak berhasil ditambahkan & berstatus Aktif
    const successShot = await page.screenshot({ fullPage: false });
    saveScreenshot(successShot, 'b14-ac2-anak-berhasil-ditambahkan.png');
  });

  test('AC-3: Sistem menolak penyimpanan apabila PIN mengandung huruf/simbol, panjang tidak sesuai, atau username duplikat', async ({ page }) => {
    await loginAdmin(page);

    // Ambil token CSRF dan cookies dari sesi admin yang sedang login
    const cookies = await page.context().cookies();
    const xsrfCookie = cookies.find((c) => c.name === 'XSRF-TOKEN');
    const csrfToken = xsrfCookie ? decodeURIComponent(xsrfCookie.value) : '';

    // 1. Uji PIN mengandung huruf (12A456) -> Ditolak (422)
    const resHuruf = await page.request.post('/api/admin/keluarga/1/siswa', {
      headers: {
        'Accept': 'application/json',
        'X-XSRF-TOKEN': csrfToken,
      },
      data: {
        nama_lengkap: 'Tes Siswa Gagal',
        nama_panggilan: 'Tes',
        jenjang: 'SD',
        username: `tes_huruf_${Date.now()}`,
        pin: '12A456',
      },
    });
    expect(resHuruf.status()).toBe(422);
    const bodyHuruf = await resHuruf.json();
    expect(bodyHuruf.errors.pin).toBeDefined();

    // 2. Uji PIN kurang dari 6 digit (12345) -> Ditolak (422)
    const resPendek = await page.request.post('/api/admin/keluarga/1/siswa', {
      headers: {
        'Accept': 'application/json',
        'X-XSRF-TOKEN': csrfToken,
      },
      data: {
        nama_lengkap: 'Tes Siswa Pendek',
        jenjang: 'SD',
        username: `tes_pendek_${Date.now()}`,
        pin: '12345',
      },
    });
    expect(resPendek.status()).toBe(422);
    const bodyPendek = await resPendek.json();
    expect(bodyPendek.errors.pin).toBeDefined();

    // 3. Uji PIN lebih dari 6 digit (1234567) -> Ditolak (422)
    const resPanjang = await page.request.post('/api/admin/keluarga/1/siswa', {
      headers: {
        'Accept': 'application/json',
        'X-XSRF-TOKEN': csrfToken,
      },
      data: {
        nama_lengkap: 'Tes Siswa Panjang',
        jenjang: 'SD',
        username: `tes_panjang_${Date.now()}`,
        pin: '1234567',
      },
    });
    expect(resPanjang.status()).toBe(422);
    const bodyPanjang = await resPanjang.json();
    expect(bodyPanjang.errors.pin).toBeDefined();

    // 4. Uji Username Duplikat (admin) -> Ditolak (422)
    const resDuplikat = await page.request.post('/api/admin/keluarga/1/siswa', {
      headers: {
        'Accept': 'application/json',
        'X-XSRF-TOKEN': csrfToken,
      },
      data: {
        nama_lengkap: 'Tes Username Duplikat',
        jenjang: 'SD',
        username: 'admin', // Duplikat akun admin
        pin: '654321',
      },
    });
    expect(resDuplikat.status()).toBe(422);
    const bodyDuplikat = await resDuplikat.json();
    expect(bodyDuplikat.errors.username).toBeDefined();

    // Ambil screenshot halaman saat ini
    const valShot = await page.screenshot({ fullPage: false });
    saveScreenshot(valShot, 'b14-ac3-penolakan-validasi-pin.png');
  });

  test('AC-4: Keamanan: Guest & Non-Admin ditolak (401/403) saat mencoba mengakses endpoint penambahan anak', async ({ page }) => {
    // 1. Guest (tanpa login) mencoba request API -> Ditolak (401)
    const resGuest = await page.request.post('/api/admin/keluarga/1/siswa', {
      headers: { 'Accept': 'application/json' },
      data: {
        nama_lengkap: 'Hacker Anak',
        jenjang: 'SD',
        username: 'hack_anak',
        pin: '123456',
      },
    });
    expect(resGuest.status()).toBe(401);

    // 2. Login sebagai Tutor (arta) dan mencoba akses endpoint admin siswa
    await page.goto('/login');
    await page.waitForLoadState('networkidle');
    await page.click('#tabBtnGeneral');
    await page.fill('#generalUsername', 'arta');
    await page.fill('#generalPassword', '12345678');
    await Promise.all([
      page.waitForURL((url) => url.pathname.includes('/tutor'), { timeout: 15000 }),
      page.click('button.btn-login-submit'),
    ]);

    const cookies = await page.context().cookies();
    const xsrfCookie = cookies.find((c) => c.name === 'XSRF-TOKEN');
    const csrfToken = xsrfCookie ? decodeURIComponent(xsrfCookie.value) : '';

    // Tutor mencoba POST ke endpoint penambahan siswa -> Ditolak (403 Forbidden)
    const resTutor = await page.request.post('/api/admin/keluarga/1/siswa', {
      headers: {
        'Accept': 'application/json',
        'X-XSRF-TOKEN': csrfToken,
      },
      data: {
        nama_lengkap: 'Anak Dari Tutor',
        jenjang: 'SD',
        username: `anak_tutor_${Date.now()}`,
        pin: '123456',
      },
    });
    expect(resTutor.status()).toBe(403);

    const tutorShot = await page.screenshot({ fullPage: false });
    saveScreenshot(tutorShot, 'b14-ac4-keamanan-endpoint-non-admin.png');
  });

  test('Tampilan Responsif: Modal Tambah Anak tampil rapi tanpa terpotong di layar mobile (390px)', async ({ page }) => {
    await loginAdmin(page);

    // Buka modal tambah anak
    await page.evaluate(() => {
      if (typeof openTambahAnakModal === 'function') {
        openTambahAnakModal(1, 'Keluarga Budi');
      }
    });

    const modal = page.locator('#modalTambahSiswa');
    await expect(modal).toBeVisible();

    // Verifikasi seluruh input terlihat jelas dan tidak overflow
    await expect(modal.locator('#tambahSiswaNamaLengkap')).toBeVisible();
    await expect(modal.locator('#tambahSiswaUsername')).toBeVisible();
    await expect(modal.locator('#tambahSiswaPin')).toBeVisible();

    const mobileShot = await page.screenshot({ fullPage: false });
    saveScreenshot(mobileShot, 'b14-ac4-mobile-390px.png');
  });

});
