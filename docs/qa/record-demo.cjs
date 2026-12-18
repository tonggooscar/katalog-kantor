/*
 * Perekam video demo Katalog Kantor (Playwright).
 *
 * Prasyarat:
 *   - Server dev berjalan: php artisan serve --host=127.0.0.1 --port=8000
 *   - Database sudah di-seed (akun demo ada).
 *   - Playwright terpasang global + Chromium: playwright.cmd install chromium
 *
 * Menjalankan (PowerShell):
 *   $env:NODE_PATH = (npm.cmd root -g)
 *   node docs/qa/record-demo.cjs
 *
 * Hasil: docs/qa/video/demo-<stamp>.webm dan demo-mobile-<stamp>.webm (WebM, tanpa audio).
 * Catatan: video ini merekam isi halaman, bukan chrome browser/DevTools.
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:8000';
const ADMIN_EMAIL = process.env.DEMO_ADMIN_EMAIL || 'admin@kantor.com';
const ADMIN_PASSWORD = process.env.DEMO_ADMIN_PASSWORD || 'password';
const VIEWER_EMAIL = process.env.DEMO_VIEWER_EMAIL || 'viewer@kantor.com';
const VIEWER_PASSWORD = process.env.DEMO_VIEWER_PASSWORD || 'password';

const stamp = String(Date.now()).slice(-6);
const demoCode = 'DEMO-' + stamp;
const videoDir = path.join(__dirname, 'video');

fs.mkdirSync(videoDir, { recursive: true });

const pause = (page, ms = 700) => page.waitForTimeout(ms);

async function caption(page, text) {
    await page.evaluate((message) => {
        let bar = document.getElementById('demo-caption');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'demo-caption';
            bar.style.cssText = [
                'position:fixed', 'left:0', 'right:0', 'bottom:0', 'z-index:2147483647',
                'background:rgba(17,24,39,.94)', 'color:#fff', 'padding:14px 20px',
                'font:600 18px/1.4 ui-sans-serif,system-ui,sans-serif', 'text-align:center',
                'pointer-events:none'
            ].join(';');
            document.body.appendChild(bar);
        }
        bar.textContent = message;
    }, text);
}

async function login(page, email, password, captionText) {
    await page.goto(BASE_URL + '/login');
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Kata sandi').fill(password);
    await caption(page, captionText);
    await pause(page, 800);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL('**/equipments');
    await page.locator('[data-state-data]').waitFor({ state: 'visible' });
}

async function saveVideo(video, prefix) {
    const saved = await video.path();
    const target = path.join(videoDir, `${prefix}-${stamp}.webm`);
    fs.renameSync(saved, target);
    console.log('VIDEO=' + target);
    return target;
}

async function recordDesktop(browser) {
    const context = await browser.newContext({
        viewport: { width: 1280, height: 720 },
        recordVideo: { dir: videoDir, size: { width: 1280, height: 720 } }
    });
    const page = await context.newPage();
    const video = page.video();

    try {
        await login(page, ADMIN_EMAIL, ADMIN_PASSWORD, 'Login admin - Katalog Kantor');
        await caption(page, 'Daftar peralatan dimuat dari GET /api/equipments');
        await pause(page, 1300);

        // Tambah peralatan.
        await page.goto(BASE_URL + '/equipments/create');
        await page.waitForFunction(() =>
            document.querySelector('[data-field="category_id"]')?.options.length > 1);
        await page.locator('[data-field="code"]').fill(demoCode);
        await page.locator('[data-field="name"]').fill('Laptop Demo QC');
        await page.locator('[data-field="category_id"]').selectOption({ index: 1 });
        await caption(page, 'Tambah peralatan: ' + demoCode);
        await pause(page, 900);
        await page.getByRole('button', { name: 'Simpan' }).click();
        await page.waitForURL(/\/equipments\/\d+$/);
        await page.locator('[data-state-content]').waitFor({ state: 'visible' });
        await caption(page, 'Data tersimpan dan tampil di halaman detail');
        await pause(page, 1200);

        // Kode duplikat.
        await page.goto(BASE_URL + '/equipments/create');
        await page.waitForFunction(() =>
            document.querySelector('[data-field="category_id"]')?.options.length > 1);
        await page.locator('[data-field="code"]').fill(demoCode);
        await page.locator('[data-field="name"]').fill('Duplikat Demo');
        await page.locator('[data-field="category_id"]').selectOption({ index: 1 });
        await caption(page, 'Coba kode duplikat - harus ditolak');
        await pause(page, 700);
        await page.getByRole('button', { name: 'Simpan' }).click();
        await page.locator('[data-error-for="code"]').waitFor({ state: 'visible' });
        await caption(page, 'Ditolak 422: ' + await page.locator('[data-error-for="code"]').textContent());
        await pause(page, 1400);

        // Ubah tanpa ganti kode.
        await page.goto(BASE_URL + '/equipments');
        await page.locator('[data-state-data]').waitFor({ state: 'visible' });
        await page.locator('[data-rows] tr', { hasText: demoCode }).getByRole('link', { name: 'Edit' }).click();
        await page.waitForFunction(() =>
            document.querySelector('[data-field="code"]')?.value !== '');
        await page.locator('[data-field="name"]').fill('Laptop Demo QC (diubah)');
        await caption(page, 'Ubah nama tanpa mengganti kode');
        await pause(page, 700);
        await page.getByRole('button', { name: 'Simpan perubahan' }).click();
        await page.waitForURL(/\/equipments\/\d+$/);
        await page.locator('[data-state-content]').waitFor({ state: 'visible' });
        await caption(page, 'Update berhasil - kode tetap sama');
        await pause(page, 1200);

        // Hapus: batal lalu konfirmasi.
        await page.goto(BASE_URL + '/equipments');
        await page.locator('[data-state-data]').waitFor({ state: 'visible' });
        const row = page.locator('[data-rows] tr', { hasText: demoCode });
        await row.getByRole('button', { name: 'Hapus' }).click();
        await page.locator('#confirmDialog.show').waitFor({ state: 'visible' });
        await caption(page, 'Konfirmasi hapus - coba Batal');
        await pause(page, 900);
        await page.locator('#confirmDialog').getByRole('button', { name: 'Batal' }).click();
        await page.locator('#confirmDialog').waitFor({ state: 'hidden' });
        await caption(page, 'Data masih ada setelah Batal');
        await pause(page, 900);
        await row.getByRole('button', { name: 'Hapus' }).click();
        await page.locator('#confirmDialog.show').waitFor({ state: 'visible' });
        await caption(page, 'Konfirmasi hapus');
        await pause(page, 700);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'load' }),
            page.locator('#confirmDialog').getByRole('button', { name: 'Hapus' }).click()
        ]);
        await page.locator('[data-state-data]').waitFor({ state: 'visible' });
        await caption(page, 'Data berhasil dihapus');
        await pause(page, 1100);

        // Viewer.
        await page.getByRole('button', { name: 'Keluar' }).click();
        await page.waitForURL('**/login');
        await login(page, VIEWER_EMAIL, VIEWER_PASSWORD, 'Login viewer');
        await caption(page, 'Viewer: tombol tambah/edit/hapus tidak muncul');
        await pause(page, 1200);
        await page.goto(BASE_URL + '/equipments/create');
        await page.locator('[data-form-error]').waitFor({ state: 'visible' });
        await caption(page, 'Paksa URL form: akses ditolak');
        await pause(page, 1400);
    } catch (error) {
        console.error('DESKTOP_RECORDING_FAILED', error);
        process.exitCode = 1;
    } finally {
        await context.close();
        await saveVideo(video, 'demo');
    }
}

async function recordMobile(browser) {
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        recordVideo: { dir: videoDir, size: { width: 390, height: 844 } }
    });
    const page = await context.newPage();
    const video = page.video();

    try {
        await login(page, VIEWER_EMAIL, VIEWER_PASSWORD, 'Login viewer (390px)');
        await caption(page, 'Tampilan 390px: daftar menjadi kartu vertikal');
        await pause(page, 1800);
    } catch (error) {
        console.error('MOBILE_RECORDING_FAILED', error);
        process.exitCode = 1;
    } finally {
        await context.close();
        await saveVideo(video, 'demo-mobile');
    }
}

(async () => {
    const browser = await chromium.launch({ slowMo: 120 });

    try {
        await recordDesktop(browser);
        await recordMobile(browser);
    } finally {
        await browser.close();
    }
})();
