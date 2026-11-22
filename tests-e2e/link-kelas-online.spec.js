import { test, expect } from '@playwright/test';

test.describe('B-29 Menautkan dan memperbarui link kelas online', () => {

  // Helper login sebagai Tutor dan membuka tab jadwal
  async function loginTutor(page, username = 'arta', password = '12345678') {
    await page.goto('/login');
    await page.waitForLoadState('networkidle');

    await page.click('#tabBtnGeneral');
    await page.fill('#generalUsername', username);
    await page.fill('#generalPassword', password);

    await Promise.all([
      page.waitForURL('**/tutor**', { timeout: 15000 }),
      page.click('button.btn-login-submit'),
    ]);

    // Buka tab jadwal mengajar agar kalender dan daftar jadwal tampil lengkap
    await page.goto('/tutor?tab=jadwal');
    await page.waitForLoadState('networkidle');
    expect(page.url()).toContain('tab=jadwal');
  }

  test('AC-1: Pada detail jadwal kelas bermoda Online, Tutor pengampu dapat menautkan & memperbarui link ruang rapat', async ({ page }) => {
    await loginTutor(page);

    // Beralih ke tampilan daftar jadwal agar tombol detail langsung terakses
    const btnToggleDaftar = page.locator('#btnToggleDaftar');
    await btnToggleDaftar.click();

    // Buka modal detail jadwal online (ID 7 - Phyton Online)
    const btnDetailOnline = page.locator('button[data-bs-target="#modalDetailJadwal7"]').first();
    await expect(btnDetailOnline).toBeVisible();
    await btnDetailOnline.click();

    // Tunggu modal terbuka
    const modalOnline = page.locator('#modalDetailJadwal7');
    await expect(modalOnline).toBeVisible();

    // Pastikan section link online tersedia
    const sectionLink = modalOnline.locator('#sectionLinkOnline7');
    await expect(sectionLink).toBeVisible();

    // Input URL ruang rapat baru (Google Meet / Zoom)
    const testMeetUrl = 'https://meet.google.com/xyz-raccer-online';
    const inputLink = modalOnline.locator('#inputLinkKelas7');
    await inputLink.fill(testMeetUrl);

    // Klik tombol Simpan Tautan
    await modalOnline.locator('#btnSimpanLink7').click();

    // Tunggu reload selesai setelah form disubmit
    await page.waitForLoadState('networkidle');

    // Buka kembali tab jadwal & modal detail jadwal ID 7 untuk verifikasi nilai tersimpan
    await page.goto('/tutor?tab=jadwal');
    await page.waitForLoadState('networkidle');
    await page.locator('#btnToggleDaftar').click();
    await page.locator('button[data-bs-target="#modalDetailJadwal7"]').first().click();
    await expect(modalOnline).toBeVisible();

    // Verifikasi tombol Buka Ruang Rapat muncul dengan URL yang sesuai
    const btnBuka = modalOnline.locator('#btnBukaLink7');
    await expect(btnBuka).toBeVisible();
    await expect(btnBuka).toHaveAttribute('href', testMeetUrl);

    // Ambil screenshot bukti pengujian AC-1
    await page.screenshot({ path: 'test-results/b29-ac1-online-link-saved.png', fullPage: true });
  });

  test('AC-2: Sistem menolak pengisian link pada kelas bermoda Offline dan URL tidak sah', async ({ page }) => {
    await loginTutor(page);

    // Uji melalui API langsung dari konteks halaman: coba kirim link ke Jadwal ID 8 (Moda Offline milik Kak Arta)
    const responseOffline = await page.request.post('/api/tutor/jadwal/8/link', {
      data: {
        link_kelas: 'https://meet.google.com/coba-offline',
      },
      headers: {
        'Accept': 'application/json',
      },
    });

    // Harus ditolak dengan status HTTP 422 Unprocessable Content
    expect(responseOffline.status()).toBe(422);
    const bodyOffline = await responseOffline.json();
    expect(bodyOffline.success).toBe(false);
    expect(bodyOffline.message).toContain('Offline');

    // Uji validasi URL tidak sah (tidak diawali https://) pada jadwal online
    const responseInsecure = await page.request.post('/api/tutor/jadwal/7/link', {
      data: {
        link_kelas: 'http://insecure-meeting.example.com',
      },
      headers: {
        'Accept': 'application/json',
      },
    });
    expect(responseInsecure.status()).toBe(422);

    // Beralih ke tampilan daftar dan buka modal detail kelas Offline (ID 8) untuk verifikasi UI
    await page.locator('#btnToggleDaftar').click();
    const btnDetailOffline = page.locator('button[data-bs-target="#modalDetailJadwal8"]').first();
    await btnDetailOffline.click();

    const modalOffline = page.locator('#modalDetailJadwal8');
    await expect(modalOffline).toBeVisible();
    await expect(modalOffline.locator('#sectionLinkOffline8')).toBeVisible();

    // Ambil screenshot bukti UI kelas offline
    await page.screenshot({ path: 'test-results/b29-ac2-offline-modal.png' });
  });

  test('AC-3: Tutor ditolak oleh server (HTTP 403) jika mencoba mengubah tautan pada jadwal milik Tutor lain', async ({ page }) => {
    // Login sebagai Tutor Arta
    await loginTutor(page);

    // Coba ubah tautan pada Jadwal ID 1 (milik Kak Dimas, bukan Kak Arta)
    const responseIdor = await page.request.post('/api/tutor/jadwal/1/link', {
      data: {
        link_kelas: 'https://meet.google.com/hacked-link',
      },
      headers: {
        'Accept': 'application/json',
      },
    });

    // Server wajib menolak dengan HTTP 403 Forbidden
    expect(responseIdor.status()).toBe(403);
    const bodyIdor = await responseIdor.json();
    expect(bodyIdor.success).toBe(false);
    expect(bodyIdor.message).toContain('HTTP 403');

    // Ambil screenshot bukti keamanan IDOR (status 403)
    await page.screenshot({ path: 'test-results/b29-ac3-forbidden-idor.png' });
  });

});
