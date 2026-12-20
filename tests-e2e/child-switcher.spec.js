import { test, expect } from '@playwright/test';

test.describe('B-42 Melihat profil anak dan beralih antar-anak (Child Switcher)', () => {

  // Helper login orang tua
  async function loginOrangTua(page) {
    await page.goto('/login');
    await page.waitForLoadState('networkidle');

    // Pastikan berada di tab umum (Pengajar & Wali)
    await page.click('#tabBtnGeneral');

    // Isi username & password
    await page.fill('#generalUsername', 'wali.budi');
    await page.fill('#generalPassword', 'RacerWali2026!');

    // Klik tombol Masuk
    await Promise.all([
      page.waitForURL('**/orang-tua**', { timeout: 15000 }),
      page.click('button.btn-login-submit'),
    ]);

    // Verifikasi sampai di halaman /orang-tua
    expect(page.url()).toContain('/orang-tua');
  }

  test('AC-1: Menampilkan profil anak pertama secara default saat masuk beranda', async ({ page }) => {
    await loginOrangTua(page);

    // Verifikasi judul / header data siswa
    await expect(page.locator('#sectionDataAnak')).toBeVisible();

    // Verifikasi anak pertama aktif secara default (Andi Santoso)
    const firstChildPane = page.locator('.child-card-pane').first();
    await expect(firstChildPane).toBeVisible();

    // Detail anak pertama sesuai AC: nama lengkap, panggilan, jenjang, status keaktifan
    await expect(firstChildPane.locator('.child-nama-lengkap')).toContainText('Andi Santoso');
    await expect(firstChildPane.locator('.child-nama-panggilan')).toContainText('Andi');
    await expect(firstChildPane.locator('.child-jenjang')).toContainText('SD');
    await expect(firstChildPane.locator('.child-status-keaktifan')).toContainText('Aktif');

    // Ambil screenshot bukti pengujian AC-1
    await page.screenshot({ path: 'test-results/b42-ac1-default-first-child.png', fullPage: true });
  });

  test('AC-2: Tersedia child switcher jika >1 anak dan beralih profil secara instan tanpa re-login', async ({ page }) => {
    await loginOrangTua(page);

    // Verifikasi komponen child switcher tampil jika keluarga punya >1 anak
    const childSwitcher = page.locator('#childSwitcher');
    await expect(childSwitcher).toBeVisible();

    const switchButtons = page.locator('.child-tab-btn');
    const buttonCount = await switchButtons.count();
    expect(buttonCount).toBeGreaterThan(1);

    // Tombol anak pertama harus berstatus aktif (aria-selected = true)
    await expect(switchButtons.first()).toHaveAttribute('aria-selected', 'true');

    // Klik tombol anak kedua (Kenzo Pratama)
    const secondChildBtn = switchButtons.nth(1);
    const secondChildId = await secondChildBtn.getAttribute('data-child-id');
    await secondChildBtn.click();

    // Verifikasi status tombol kedua langsung aktif
    await expect(secondChildBtn).toHaveAttribute('aria-selected', 'true');
    await expect(switchButtons.first()).toHaveAttribute('aria-selected', 'false');

    // Verifikasi kartu profil anak kedua langsung tampil seketika (instan)
    const secondChildPane = page.locator(`#child-pane-${secondChildId}`);
    await expect(secondChildPane).toBeVisible();

    // Verifikasi kartu profil anak pertama menjadi tersembunyi
    const firstChildPane = page.locator('.child-card-pane').first();
    await expect(firstChildPane).toBeHidden();

    // Verifikasi data kartu profil anak kedua (nama lengkap, panggilan, jenjang, keaktifan)
    await expect(secondChildPane.locator('.child-nama-lengkap')).toContainText('Kenzo');
    await expect(secondChildPane.locator('.child-jenjang')).toContainText('SD');
    await expect(secondChildPane.locator('.child-status-keaktifan')).toBeVisible();

    // Ambil screenshot bukti pengujian AC-2
    await page.screenshot({ path: 'test-results/b42-ac2-switched-child.png', fullPage: true });
  });

  test('AC-3: Server menolak akses ID anak milik keluarga lain dengan HTTP 403 (IDOR Protection)', async ({ page }) => {
    await loginOrangTua(page);

    // Coba akses anak ID 2 (milik Keluarga 2, bukan Keluarga 1 milik wali.budi)
    const response = await page.goto('/orang-tua?anak_id=2');

    // Server harus mengembalikan status HTTP 403 Forbidden
    expect(response.status()).toBe(403);

    // Ambil screenshot bukti pengujian AC-3 (halaman 403)
    await page.screenshot({ path: 'test-results/b42-ac3-forbidden-idor.png' });
  });

  test('AC-4: Tampilan child switcher dan kartu profil rapi dan tidak terpotong pada layar mobile (390px)', async ({ page }) => {
    // Set viewport ke ukuran mobile standar 390px x 844px (iPhone / Pixel)
    await page.setViewportSize({ width: 390, height: 844 });

    await loginOrangTua(page);

    // Periksa komponen profil anak dan switcher tetap rapi
    const section = page.locator('#sectionDataAnak');
    await expect(section).toBeVisible();

    const switcher = page.locator('#childSwitcher');
    await expect(switcher).toBeVisible();

    const activeCard = page.locator('.child-profile-card').first();
    await expect(activeCard).toBeVisible();

    // Pastikan tidak ada horizontal scroll yang bocor
    const scrollWidth = await page.evaluate(() => document.body.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 5);

    // Ambil screenshot tampilan mobile responsif 390px
    await page.screenshot({ path: 'test-results/b42-ac4-mobile-390px.png', fullPage: true });
  });

});
