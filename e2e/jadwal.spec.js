import { test, expect } from '@playwright/test';

// Helper memastikan user login sebagai admin
async function ensureAdminLoggedIn(page) {
  await page.goto('/admin');
  if (page.url().includes('/login')) {
    await page.fill('#username', 'admin');
    await page.fill('#password', 'admin123');
    await Promise.all([
      page.waitForURL('**/admin**', { timeout: 15000 }).catch(() => {}),
      page.click('button[type="submit"]')
    ]);
  }
}

test.describe('Testing Visual & E2E Langsung di Web RACER ROBOTIC', () => {

  test('Uji Manual & Visual: Validasi PIN Angka Tepat 6 Digit (Tolak Huruf, Simbol, Kurang / Lebih dari 6 Digit)', async ({ page }) => {
    test.setTimeout(90000);

    // 1. Login sebagai Admin
    await ensureAdminLoggedIn(page);

    // Buka halaman Manajemen Akun Keluarga & Siswa
    await page.goto('/admin/keluarga');
    await expect(page).toHaveURL(/.*\/admin\/keluarga/);

    // Ambil CSRF Token dari halaman aktif
    const csrfToken = await page.evaluate(() => {
      return document.querySelector('input[name="_token"]')?.value || '';
    });

    // =========================================================================
    // SKENARIO 1: TOLAK PIN MENGANDUNG HURUF ("12345a")
    // =========================================================================
    const resHuruf = await page.evaluate(async (token) => {
      const res = await fetch('/api/admin/keluarga/1/siswa', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({
          _token: token,
          nama_lengkap: 'Siswa Uji Huruf',
          jenjang: 'SD',
          username: 'siswa.huruf.e2e',
          pin: '12345a',
        })
      });
      return { status: res.status, data: await res.json() };
    }, csrfToken);

    expect(resHuruf.status).toBe(422);
    expect(resHuruf.data.errors?.pin?.[0]).toContain('PIN harus berupa angka tepat 6 digit');
    await page.waitForTimeout(1000);

    // =========================================================================
    // SKENARIO 2: TOLAK PIN MENGANDUNG SIMBOL ("123@56")
    // =========================================================================
    const resSimbol = await page.evaluate(async (token) => {
      const res = await fetch('/api/admin/keluarga/1/siswa', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({
          _token: token,
          nama_lengkap: 'Siswa Uji Simbol',
          jenjang: 'SD',
          username: 'siswa.simbol.e2e',
          pin: '123@56',
        })
      });
      return { status: res.status, data: await res.json() };
    }, csrfToken);

    expect(resSimbol.status).toBe(422);
    expect(resSimbol.data.errors?.pin?.[0]).toContain('PIN harus berupa angka tepat 6 digit');
    await page.waitForTimeout(1000);

    // =========================================================================
    // SKENARIO 3: TOLAK PIN KURANG DARI 6 DIGIT ("12345" - 5 DIGIT)
    // =========================================================================
    const resKurang = await page.evaluate(async (token) => {
      const res = await fetch('/api/admin/keluarga/1/siswa', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({
          _token: token,
          nama_lengkap: 'Siswa Uji Kurang Digit',
          jenjang: 'SD',
          username: 'siswa.kurang.e2e',
          pin: '12345',
        })
      });
      return { status: res.status, data: await res.json() };
    }, csrfToken);

    expect(resKurang.status).toBe(422);
    expect(resKurang.data.errors?.pin?.[0]).toContain('PIN harus berupa angka tepat 6 digit');
    await page.waitForTimeout(1000);

    // =========================================================================
    // SKENARIO 4: TOLAK PIN LEBIH DARI 6 DIGIT ("1234567" - 7 DIGIT)
    // =========================================================================
    const resLebih = await page.evaluate(async (token) => {
      const res = await fetch('/api/admin/keluarga/1/siswa', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({
          _token: token,
          nama_lengkap: 'Siswa Uji Lebih Digit',
          jenjang: 'SD',
          username: 'siswa.lebih.e2e',
          pin: '1234567',
        })
      });
      return { status: res.status, data: await res.json() };
    }, csrfToken);

    expect(resLebih.status).toBe(422);
    expect(resLebih.data.errors?.pin?.[0]).toContain('PIN harus berupa angka tepat 6 digit');
    await page.waitForTimeout(1000);

    // =========================================================================
    // SKENARIO 5: SUKSES MENERIMA PIN TEPAT 6 DIGIT ANGKA ("654321")
    // =========================================================================
    const randomSuffix = Date.now().toString().slice(-4);
    const validUsername = `siswa.valid.${randomSuffix}`;

    const resValid = await page.evaluate(async ({ token, username }) => {
      const res = await fetch('/api/admin/keluarga/1/siswa', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({
          _token: token,
          nama_lengkap: 'Siswa Uji PIN Valid Sukses',
          jenjang: 'SD',
          username: username,
          pin: '654321',
        })
      });
      return { status: res.status, data: await res.json() };
    }, { token: csrfToken, username: validUsername });

    expect(resValid.status).toBe(201);
    expect(resValid.data.success).toBe(true);
    expect(resValid.data.message).toContain('berhasil ditambahkan');

    // Tunggu sejenak agar hasil visual dapat dilihat dengan jelas di browser
    await page.waitForTimeout(2000);
  });

});
