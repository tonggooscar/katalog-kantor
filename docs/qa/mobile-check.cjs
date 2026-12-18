/*
 * Cek responsif mobile dengan emulasi device Playwright (Chromium).
 *
 * Prasyarat:
 *   - Server dev: php artisan serve --host=127.0.0.1 --port=8000
 *   - Playwright global + Chromium
 *
 * Menjalankan:
 *   $env:NODE_PATH = (npm root -g)
 *   node docs/qa/mobile-check.cjs
 *
 * Screenshot: docs/qa/screenshots/round2/mobile/
 * Exit code 0 = semua PASS.
 *
 * Batasan: emulasi Chromium (viewport, touch, DPR, UA) - bukan Safari/iOS asli
 * atau perangkat fisik.
 */
const fs = require('fs');
const path = require('path');
const { chromium, devices, request } = require('playwright');

const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:8000';
const OUT = path.join(__dirname, 'screenshots', 'round2', 'mobile');
const DEVICE_NAMES = ['iPhone 13', 'Pixel 5', 'Galaxy S9+', 'iPad Mini'];

fs.mkdirSync(OUT, { recursive: true });

let pass = 0;
let fail = 0;

function check(name, condition, detail = '') {
    if (condition) { pass++; console.log(`[PASS] ${name}${detail ? ' - ' + detail : ''}`); }
    else { fail++; console.log(`[FAIL] ${name}${detail ? ' - ' + detail : ''}`); }
}

async function metrics(page) {
    return page.evaluate(() => {
        const main = document.querySelector('main');
        const table = document.querySelector('.table');
        return {
            vw: window.innerWidth,
            vh: window.innerHeight,
            docScrollWidth: document.documentElement.scrollWidth,
            mainScrollWidth: main.scrollWidth,
            mainClientWidth: main.clientWidth,
            tableDisplay: table ? getComputedStyle(table).display : null
        };
    });
}

(async () => {
    const api = await request.newContext({ baseURL: BASE_URL });
    const login = await api.post('/api/login', { data: { email: 'admin@kantor.com', password: 'password' } });
    if (!login.ok()) throw new Error('Login gagal: HTTP ' + login.status());
    const token = (await login.json()).access_token;

    const browser = await chromium.launch();

    try {
        for (const deviceName of DEVICE_NAMES) {
            const descriptor = devices[deviceName];
            if (!descriptor) {
                console.log(`[INFO] Device "${deviceName}" tidak tersedia di Playwright`);
                continue;
            }

            const context = await browser.newContext(descriptor);
            await context.addInitScript(t => sessionStorage.setItem('katalog_api_token', t), token);
            const page = await context.newPage();
            const consoleErrors = [];
            page.on('console', m => { if (m.type() === 'error') consoleErrors.push(m.text()); });

            const label = `${deviceName} (${descriptor.viewport.width}x${descriptor.viewport.height}, touch=${!!descriptor.hasTouch})`;

            // Daftar peralatan.
            await page.goto(BASE_URL + '/equipments');
            await page.locator('[data-state-data]').waitFor({ state: 'visible', timeout: 15000 });
            const list = await metrics(page);
            check(`${label} daftar: tanpa overflow`, list.docScrollWidth <= list.vw + 1 && list.mainScrollWidth <= list.mainClientWidth + 1, JSON.stringify(list));
            check(`${label} daftar: kartu mobile`, descriptor.viewport.width >= 576 || list.tableDisplay === 'block', 'table=' + list.tableDisplay);
            await page.screenshot({ path: path.join(OUT, `${deviceName.replace(/\s+/g, '-')}-list.png`), fullPage: true });

            // Modal konfirmasi.
            await page.locator('[data-rows] [data-confirm-url]').first().click();
            await page.locator('#confirmDialog.show').waitFor({ state: 'visible' });
            await page.waitForTimeout(400);
            const modal = await page.evaluate(() => {
                const d = document.getElementById('confirmDialog');
                const rect = d.querySelector('.modal-dialog').getBoundingClientRect();
                return {
                    width: Math.round(rect.width),
                    left: Math.round(rect.left),
                    right: Math.round(rect.right),
                    vw: window.innerWidth,
                    buttonsVisible: Array.from(d.querySelectorAll('.modal-footer button')).every(b => b.getBoundingClientRect().width > 0)
                };
            });
            check(`${label} modal: muat & tombol terlihat`, modal.left >= 0 && modal.right <= modal.vw && modal.buttonsVisible, JSON.stringify(modal));
            await page.keyboard.press('Escape');
            await page.locator('#confirmDialog').waitFor({ state: 'hidden' });

            // Form tambah.
            await page.goto(BASE_URL + '/equipments/create');
            await page.waitForFunction(() => document.querySelector('[data-field="category_id"]')?.options.length > 1);
            const form = await metrics(page);
            check(`${label} form: tanpa overflow`, form.docScrollWidth <= form.vw + 1 && form.mainScrollWidth <= form.mainClientWidth + 1, JSON.stringify(form));
            await page.screenshot({ path: path.join(OUT, `${deviceName.replace(/\s+/g, '-')}-form.png`), fullPage: true });

            // Daftar kategori.
            await page.goto(BASE_URL + '/categories');
            await page.locator('[data-state-data]').waitFor({ state: 'visible', timeout: 15000 });
            const categories = await metrics(page);
            check(`${label} kategori: tanpa overflow`, categories.docScrollWidth <= categories.vw + 1 && categories.mainScrollWidth <= categories.mainClientWidth + 1, JSON.stringify(categories));

            check(`${label} console bersih`, consoleErrors.length === 0, consoleErrors.join(' | ').slice(0, 200));

            await context.close();
        }
    } finally {
        await browser.close();
        await api.dispose();
    }

    console.log(`\n== MOBILE CHECK: PASS=${pass} FAIL=${fail} ==`);
    process.exit(fail ? 1 : 0);
})().catch(error => { console.error(error); process.exit(1); });
