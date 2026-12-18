/*
 * Checklist UI/UX §7.4-§7.5 (Playwright global, tanpa test runner).
 *
 * Menguji: state loading/empty/error/retry, screenshot 401 API, form mobile,
 * error 422, indikator fokus keyboard, ukuran target sentuh, dan console
 * lintas browser (Chromium, Edge, Firefox).
 *
 * Prasyarat:
 *   - Server dev: php artisan serve --host=127.0.0.1 --port=8000
 *   - Playwright global + Chromium/Edge/Firefox tersedia
 *
 * Menjalankan (PowerShell):
 *   $env:NODE_PATH = (npm root -g)
 *   node docs/qa/ui-checklist.cjs
 *
 * Screenshot: docs/qa/screenshots/round2/ui/
 * Exit code 0 = semua PASS; 1 = ada FAIL.
 */
const fs = require('fs');
const path = require('path');
const { chromium, firefox, request } = require('playwright');

const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:8000';
const ADMIN_EMAIL = process.env.DEMO_ADMIN_EMAIL || 'admin@kantor.com';
const ADMIN_PASSWORD = process.env.DEMO_ADMIN_PASSWORD || 'password';
const OUT = path.join(__dirname, 'screenshots', 'round2', 'ui');

fs.mkdirSync(OUT, { recursive: true });

let pass = 0;
let fail = 0;
let info = 0;

function check(name, condition, detail = '') {
    if (condition) {
        pass++;
        console.log(`[PASS] ${name}${detail ? ' - ' + detail : ''}`);
    } else {
        fail++;
        console.log(`[FAIL] ${name}${detail ? ' - ' + detail : ''}`);
    }
}

function note(name, detail) {
    info++;
    console.log(`[INFO] ${name} - ${detail}`);
}

async function shot(page, name) {
    const target = path.join(OUT, name + '.png');
    await page.screenshot({ path: target, fullPage: true });
    console.log('       screenshot: ' + target);
}

async function makeContext(browser, options, token) {
    const context = await browser.newContext(options);
    if (token) {
        await context.addInitScript(t => sessionStorage.setItem('katalog_api_token', t), token);
    }
    return context;
}

async function crossBrowser(label, launcher, launchOptions, token) {
    let browser;
    try {
        browser = await launcher.launch(launchOptions);
    } catch (error) {
        note(`cross-browser ${label}`, 'SKIP: ' + String(error.message).split('\n')[0]);
        return;
    }

    const context = await makeContext(browser, { viewport: { width: 1280, height: 720 } }, token);
    const page = await context.newPage();
    const consoleErrors = [];
    const pageErrors = [];
    const httpErrors = [];
    page.on('console', m => { if (m.type() === 'error') consoleErrors.push(m.text()); });
    page.on('pageerror', e => pageErrors.push(e.message));
    page.on('response', r => { if (r.status() >= 400) httpErrors.push(r.status() + ' ' + r.url()); });

    try {
        await page.goto(BASE_URL + '/equipments');
        await page.locator('[data-state-data]').waitFor({ state: 'visible', timeout: 15000 });
        const rows = await page.locator('[data-rows] tr').count();
        check(`${label}: daftar termuat`, rows > 0, `rows=${rows}`);
        check(`${label}: tanpa error console`, consoleErrors.length === 0 && pageErrors.length === 0,
            [...consoleErrors, ...pageErrors, ...httpErrors].join(' | ').slice(0, 240) || 'bersih');
    } catch (error) {
        check(`${label}: daftar termuat`, false, String(error.message).split('\n')[0]);
    } finally {
        await context.close();
        await browser.close();
    }
}

(async () => {
    const api = await request.newContext({ baseURL: BASE_URL });
    const login = await api.post('/api/login', {
        data: { email: ADMIN_EMAIL, password: ADMIN_PASSWORD }
    });
    if (!login.ok()) {
        throw new Error(`Login gagal: HTTP ${login.status()} - ${await login.text()}`);
    }
    const token = (await login.json()).access_token;

    const browser = await chromium.launch();

    try {
        const context = await makeContext(browser, { viewport: { width: 1280, height: 720 } }, token);
        const page = await context.newPage();

        // Loading state (tunda respons API).
        await page.route('**/api/equipments*', async route => {
            await new Promise(resolve => setTimeout(resolve, 1200));
            await route.continue();
        });
        await page.goto(BASE_URL + '/equipments');
        await page.locator('[data-state-loading]').waitFor({ state: 'visible' });
        await page.waitForFunction(() => document.querySelector('[data-equipment-index]')?.getAttribute('aria-busy') === 'true');
        check('loading state terlihat', true, 'aria-busy=' + await page.locator('[data-equipment-index]').getAttribute('aria-busy'));
        await shot(page, 'loading-state');
        await page.locator('[data-state-data]').waitFor({ state: 'visible', timeout: 15000 });
        await page.unroute('**/api/equipments*');

        // Empty state.
        await page.goto(BASE_URL + '/equipments?search=QC2-ZERO-RESULT');
        await page.locator('[data-state-empty]').waitFor({ state: 'visible' });
        check('empty state tampil', true, (await page.locator('[data-state-empty]').innerText()).replace(/\n/g, ' | '));
        await shot(page, 'empty-state');

        // Error state + retry.
        await page.route('**/api/equipments*', route => route.abort('failed'));
        await page.goto(BASE_URL + '/equipments');
        await page.locator('[data-state-error]').waitFor({ state: 'visible' });
        check('error state tampil', true, await page.locator('[data-error-message]').innerText());
        await shot(page, 'error-state');
        await page.unroute('**/api/equipments*');
        await page.locator('[data-retry]').click();
        await page.locator('[data-state-data]').waitFor({ state: 'visible' });
        check('retry memulihkan data', true, 'rows=' + await page.locator('[data-rows] tr').count());

        await context.close();

        // 401 API mentah.
        const context401 = await browser.newContext({ viewport: { width: 1280, height: 720 } });
        const page401 = await context401.newPage();
        const response401 = await page401.goto(BASE_URL + '/api/equipments');
        const body401 = await page401.locator('body').innerText();
        check('401 API tampil', response401.status() === 401, 'status=' + response401.status() + ' body=' + body401.slice(0, 120));
        await shot(page401, 'api-401');
        await context401.close();

        // Form mobile + error 422.
        const mobileContext = await makeContext(browser, {
            viewport: { width: 390, height: 844 },
            isMobile: true,
            hasTouch: true,
            deviceScaleFactor: 2
        }, token);
        const mobile = await mobileContext.newPage();

        await mobile.goto(BASE_URL + '/equipments/create');
        await mobile.waitForFunction(() => document.querySelector('[data-field="category_id"]')?.options.length > 1);
        const formWidth = await mobile.evaluate(() => ({ doc: document.documentElement.scrollWidth, vw: window.innerWidth }));
        check('form mobile tidak overflow', formWidth.doc <= formWidth.vw + 1, JSON.stringify(formWidth));
        const labelsOk = await mobile.evaluate(() =>
            Array.from(document.querySelectorAll('label[for]')).every(l => !!document.getElementById(l.getAttribute('for'))));
        check('semua label terhubung ke input', labelsOk);
        await shot(mobile, 'form-mobile');

        await mobile.locator('[data-field="code"]').fill('BRG-001');
        await mobile.locator('[data-field="name"]').fill('QC2 Form Mobile');
        await mobile.locator('[data-field="category_id"]').selectOption({ index: 1 });
        await mobile.getByRole('button', { name: 'Simpan' }).click();
        await mobile.locator('[data-error-for="code"]').waitFor({ state: 'visible' });
        const errorBox = await mobile.evaluate(() => {
            const el = document.querySelector('[data-error-for="code"]');
            const r = el.getBoundingClientRect();
            return { text: el.textContent, left: r.left, right: r.right, bottom: r.bottom, vw: window.innerWidth, vh: window.innerHeight };
        });
        check('pesan 422 tampil tanpa terpotong',
            errorBox.left >= 0 && errorBox.right <= errorBox.vw && errorBox.bottom <= errorBox.vh + 1,
            JSON.stringify(errorBox));
        await shot(mobile, 'form-mobile-422');

        // Indikator fokus keyboard.
        await mobile.goto(BASE_URL + '/equipments');
        await mobile.locator('[data-state-data]').waitFor({ state: 'visible' });
        const focusSamples = [];
        for (let i = 0; i < 5; i++) {
            await mobile.keyboard.press('Tab');
            focusSamples.push(await mobile.evaluate(() => {
                const el = document.activeElement;
                const style = getComputedStyle(el);
                return {
                    tag: el.tagName,
                    text: (el.innerText || el.value || '').trim().slice(0, 25),
                    outline: style.outlineWidth,
                    boxShadow: style.boxShadow !== 'none'
                };
            }));
        }
        check('indikator fokus terlihat saat Tab',
            focusSamples.every(f => f.outline !== '0px' || f.boxShadow),
            JSON.stringify(focusSamples));

        // Ukuran target sentuh.
        const targets = await mobile.evaluate(() => {
            const elements = Array.from(document.querySelectorAll(
                'main button, main a.btn, main .link-action, main .form-control, main .form-select'
            )).filter(el => el.offsetParent !== null);
            return elements.map(el => {
                const r = el.getBoundingClientRect();
                return { text: (el.innerText || el.name || el.tagName).trim().slice(0, 20), w: Math.round(r.width), h: Math.round(r.height) };
            });
        });
        const tooSmall = targets.filter(t => t.w < 24 || t.h < 24);
        check('target sentuh minimal 24x24', tooSmall.length === 0,
            tooSmall.length ? JSON.stringify(tooSmall) : `${targets.length} elemen diperiksa`);

        await mobileContext.close();

        // Console lintas browser.
        await crossBrowser('Chromium', chromium, {}, token);
        await crossBrowser('Edge', chromium, { channel: 'msedge' }, token);
        await crossBrowser('Firefox', firefox, {}, token);
    } finally {
        await api.dispose();
        await browser.close();
    }

    console.log(`\n== UI CHECKLIST: PASS=${pass} FAIL=${fail} INFO=${info} ==`);
    process.exit(fail ? 1 : 0);
})().catch(error => {
    console.error(error);
    process.exit(1);
});
