import { test, expect } from '@playwright/test';

test.describe('Halaman Autentikasi Raccer', () => {
  test('halaman login terbuka dengan baik dan menampilkan form login', async ({ page }) => {
    await page.goto('/login');

    // Cek judul halaman atau branding
    await expect(page).toHaveTitle(/Login - Racer Robotic/i);
    await expect(page.locator('.login-brand-title')).toContainText('RACER ROBOTIC');

    // Cek tab Pengajar & Wali dan Siswa (PIN)
    await expect(page.locator('#tabBtnGeneral')).toBeVisible();
    await expect(page.locator('#tabBtnSiswa')).toBeVisible();
  });

  test('pengguna dapat beralih ke mode Siswa PIN dan melihat avatar/keypad', async ({ page }) => {
    await page.goto('/login');

    // Klik tab Siswa (PIN Anak)
    await page.click('#tabBtnSiswa');

    // Section siswa harus terlihat
    const sectionSiswa = page.locator('#sectionLoginSiswa');
    await expect(sectionSiswa).toBeVisible();

    // Section pengajar & wali harus tersembunyi
    const sectionGeneral = page.locator('#sectionLoginGeneral');
    await expect(sectionGeneral).toBeHidden();
  });
});
