/*
 * Browser smoke test Katalog Kantor (Playwright global, tanpa test runner).
 *
 * Prasyarat:
 *   - Server dev: php artisan serve --host=127.0.0.1 --port=8000
 *   - Database seed (akun demo)
 *   - Playwright global + Chromium: playwright install chromium
 *
 * Menjalankan (PowerShell):
 *   $env:NODE_PATH = (npm root -g)
 *   node docs/qa/browser-smoke.cjs
 *
 * Exit code 0 = semua pemeriksaan lulus; 1 = ada kegagalan.
 * Skrip ini tidak menghapus atau mengubah data; modal hanya dibuka lalu dibatalkan.
 */
const { chromium } = require('playwright');

const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:8000';
const ADMIN_EMAIL = process.env.DEMO_ADMIN_EMAIL || 'admin@kantor.com';
const ADMIN_PASSWORD = process.env.DEMO_ADMIN_PASSWORD || 'password';
const VIEWER_EMAIL = process.env.DEMO_VIEWER_EMAIL || 'viewer@kantor.com';
const VIEWER_PASSWORD = process.env.DEMO_VIEWER_PASSWORD || 'password';

let passed = 0;

function check(name, condition, detail) {
    if (!condition) {
        throw new Error(`${name}${detail ? ' -> ' + detail : ''}`);
    }
    passed++;
    console.log(`[PASS] ${name}`);
}

async function login(page, email, password) {
    await page.goto(BASE_URL + '/login');
    await page.locator('[data-login-form]').waitFor({ state: 'visible' });
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Kata sandi').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL('**/equipments');
    await page.locator('[data-state-data]').waitFor({ state: 'visible' });
}

(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
    const page = await context.newPage();
    const consoleErrors = [];
    const equipmentResponses = [];

    page.on('console', (message) => {
        if (message.type() === 'error') {
            consoleErrors.push(message.text());
        }
    });
    page.on('response', (response) => {
        if (response.url().includes('/api/equipments') && response.request().method() === 'GET') {
            equipmentResponses.push(response.status());
        }
    });

    try {
        // Halaman login.
        await page.goto(BASE_URL + '/login');
        check('halaman login tampil', await page.locator('[data-login-form]').isVisible());
        check('jQuery tidak dimuat', await page.evaluate(() => typeof window.jQuery === 'undefined'));

        // Admin.
        await login(page, ADMIN_EMAIL, ADMIN_PASSWORD);
        check('role admin dirender', (await page.locator('[data-current-role]').textContent()).trim() === 'Admin');
        check('daftar peralatan berisi data', (await page.locator('[data-rows] tr').count()) > 0);
        check('tombol tambah terlihat untuk admin', await page.locator('[data-admin-only]').isVisible());
        check('aksi hapus tersedia untuk admin', (await page.locator('[data-rows] [data-confirm-url]').count()) > 0);

        await page.reload();
        await page.locator('[data-state-data]').waitFor({ state: 'visible' });
        check('GET /api/equipments membalas 200', equipmentResponses.includes(200), 'status: ' + equipmentResponses.join(','));

        // Modal konfirmasi: buka, cek, batal (tidak menghapus).
        await page.locator('[data-rows] [data-confirm-url]').first().click();
        await page.locator('#confirmDialog.show').waitFor({ state: 'visible' });
        check('modal konfirmasi terbuka', await page.locator('#confirmDialog').getByRole('button', { name: 'Batal' }).isVisible());
        await page.locator('#confirmDialog').getByRole('button', { name: 'Batal' }).click();
        await page.locator('#confirmDialog').waitFor({ state: 'hidden' });
        check('modal konfirmasi bisa dibatalkan', true);

        // Logout.
        await page.getByRole('button', { name: 'Keluar' }).click();
        await page.waitForURL('**/login');
        check('logout kembali ke login', page.url().endsWith('/login'));

        // Viewer.
        await login(page, VIEWER_EMAIL, VIEWER_PASSWORD);
        check('role viewer dirender', (await page.locator('[data-current-role]').textContent()).trim() === 'Viewer');
        check('tombol tambah tersembunyi untuk viewer', !(await page.locator('[data-admin-only]').isVisible()));
        check('tidak ada aksi tulis untuk viewer', (await page.locator('[data-rows] [data-confirm-url]').count()) === 0);

        await page.goto(BASE_URL + '/equipments/create');
        await page.locator('[data-form-error]').waitFor({ state: 'visible' });
        check('viewer ditolak saat membuka form', (await page.locator('[data-form-error]').textContent()).includes('Akses ditolak'));
        check('submit form viewer nonaktif', await page.locator('[data-equipment-form] button[type="submit"]').isDisabled());

        check('tidak ada error console', consoleErrors.length === 0, consoleErrors.join(' | '));

        console.log(`\n== BROWSER SMOKE: ${passed} pemeriksaan LULUS ==`);
    } catch (error) {
        console.error(`\n[FAIL] ${error.message}`);
        process.exitCode = 1;
    } finally {
        await context.close();
        await browser.close();
    }
})();
