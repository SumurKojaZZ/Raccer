import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  timeout: 60000, // 60 detik agar slowMo visual berjalan santai tanpa timeout
  fullyParallel: false,
  reporter: 'list',
  use: {
    baseURL: 'http://raccer.test',
    trace: 'off',
    screenshot: 'off',
    video: 'off', // Matikan video agar tidak butuh ffmpeg
    headless: false, // Buka browser visual di layar
    launchOptions: {
      slowMo: 600, // Beri jeda 600ms per klik/ketik agar gerakan terlihat jelas oleh mata
    },
  },
  projects: [
    {
      name: 'chromium',
      use: { 
        ...devices['Desktop Chrome'],
        channel: 'chrome', // Pakai Google Chrome yang sudah ada di laptop Anda
      },
    },
  ],
});

