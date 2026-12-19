/*
 * Rekaman demo untuk branch feat/api-single-endpoint.
 *
 * Playwright terpasang global di mesin ini (bukan dependensi proyek).
 * Jalankan dengan server aktif di http://127.0.0.1:8000:
 *
 *   $env:NODE_PATH = (npm root -g)
 *   node docs/qa/record-demo-branch1.cjs
 *
 * Output: docs/qa/video/demo-955559.webm dan demo-mobile-955559.webm
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = 'http://127.0.0.1:8000';
const STAMP = Date.now().toString().slice(-6);
const CODE_A = 'DEMO-A-' + STAMP;
const CODE_B = 'DEMO-B-' + STAMP;
const OUT_DIR = path.resolve(__dirname, 'video');
const TMP_DIR = path.join(OUT_DIR, 'tmp-' + process.pid);

function caption(page, text, hold) {
    return page.evaluate((value) => {
        var el = document.getElementById('demo-caption');
        if (!el) {
            el = document.createElement('div');
            el.id = 'demo-caption';
            document.body.appendChild(el);
        }
        el.textContent = value;
        el.style.cssText = [
            'position:fixed', 'left:0', 'right:0', 'bottom:0', 'z-index:99999',
            'background:rgba(17,17,17,.88)', 'color:#fff',
            'font:600 20px/1.5 "Segoe UI",Arial,sans-serif',
            'padding:12px 20px', 'text-align:center', 'pointer-events:none'
        ].join(';');
    }, text).then(function () {
        return page.waitForTimeout(hold || 1200);
    });
}

async function login(page, email) {
    await page.fill('#email', email);
    await page.fill('#password', 'password');
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL('**/equipments');
}

async function recordDesktop(browser) {
    const context = await browser.newContext({
        viewport: { width: 1280, height: 720 },
        recordVideo: { dir: TMP_DIR, size: { width: 1280, height: 720 } }
    });
    const page = await context.newPage();
    const video = page.video();
    let apiListOk = false;

    page.on('response', function (response) {
        if (response.url().indexOf('/api/equipments') !== -1 && response.status() === 200) {
            apiListOk = true;
        }
    });

    await page.goto(BASE + '/login');
    await caption(page, 'Demo branch feat/api-single-endpoint', 1800);
    await caption(page, 'Login web memakai session', 900);
    await login(page, 'admin@kantor.com');
    await caption(page, 'Admin: daftar peralatan dari GET /api/equipments', 1800);

    if (!apiListOk) {
        throw new Error('GET /api/equipments tidak teramati di halaman daftar.');
    }

    await page.getByRole('link', { name: '+ Tambah Peralatan' }).click();
    await page.waitForURL('**/equipments/create');
    await caption(page, 'Tambah peralatan pertama lewat form web', 800);
    await page.fill('#code', CODE_A);
    await page.fill('#name', 'Laptop Demo (akan dihapus)');
    await page.selectOption('#category_id', { index: 1 });
    await caption(page, 'Isi data lalu simpan', 800);
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();
    await page.waitForURL(/\/equipments\/\d+$/);
    await caption(page, 'Data pertama tersimpan', 1000);

    await page.getByRole('link', { name: 'Edit' }).click();
    await page.waitForURL(/\/equipments\/\d+\/edit$/);
    await page.fill('#name', 'Laptop Demo (diubah)');
    await caption(page, 'Ubah nama tanpa mengganti kode', 900);
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await page.waitForURL(/\/equipments\/\d+$/);
    await caption(page, 'Update berhasil meski kode tidak diganti', 1300);

    await page.goto(BASE + '/equipments/create');
    await page.fill('#code', CODE_B);
    await page.fill('#name', 'Monitor Demo Viewer');
    await page.selectOption('#category_id', { index: 1 });
    await caption(page, 'Tambah peralatan kedua untuk viewer', 700);
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();
    await page.waitForURL(/\/equipments\/\d+$/);
    const viewerEquipmentId = page.url().match(/\/equipments\/(\d+)$/)[1];
    await caption(page, 'Data kedua tersimpan', 1000);

    await page.goto(BASE + '/equipments/create');
    await page.fill('#code', CODE_A);
    await page.fill('#name', 'Laptop Duplikat');
    await page.selectOption('#category_id', { index: 1 });
    await caption(page, 'Coba kode yang sudah dipakai', 700);
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await caption(page, 'Kode duplikat ditolak validasi backend', 1700);

    await page.goto(BASE + '/equipments');
    await caption(page, 'Kembali ke daftar', 500);

    const row = page.locator('tr', { hasText: CODE_A }).first();
    await row.getByRole('button', { name: 'Hapus' }).click();
    await page.waitForSelector('#confirmDialog.show');
    await caption(page, 'Konfirmasi hapus: pilih Batal', 800);
    await page.click('#confirmDialog [data-bs-dismiss="modal"]');
    await page.waitForFunction(function () {
        return !document.querySelector('#confirmDialog').classList.contains('show');
    });
    await caption(page, 'Data tetap ada setelah Batal', 800);

    await row.getByRole('button', { name: 'Hapus' }).click();
    await page.waitForSelector('#confirmDialog.show');
    await page.click('#confirmDialog [data-confirm-form] button[type="submit"]');
    await page.waitForURL('**/equipments');
    await caption(page, 'Hapus terkonfirmasi, data kedua tetap ada', 1200);

    await page.getByRole('button', { name: 'Keluar' }).click();
    await page.waitForURL('**/login');
    await caption(page, 'Logout, lalu login sebagai viewer', 800);
    await login(page, 'viewer@kantor.com');
    await caption(page, 'Viewer: daftar terlihat, tanpa tombol tulis', 1500);

    const writeButtons = await page.locator('table tbody a:has-text("Edit"), table tbody button:has-text("Hapus")').count();
    if (writeButtons !== 0) {
        throw new Error('Viewer masih melihat tombol tulis: ' + writeButtons);
    }

    const viewerRows = await page.locator('table tbody tr').count();
    if (viewerRows < 1) {
        throw new Error('Viewer tidak punya data untuk didemokan.');
    }

    await page.locator('tr', { hasText: CODE_B }).first().getByRole('link', { name: 'Detail' }).click();
    await page.waitForURL(new RegExp('/equipments/' + viewerEquipmentId + '$'));
    await caption(page, 'Viewer membuka detail peralatan', 1200);

    const detailWriteButtons = await page.locator('main a:has-text("Edit"), main button:has-text("Hapus")').count();
    if (detailWriteButtons !== 0) {
        throw new Error('Viewer melihat tombol tulis di halaman detail: ' + detailWriteButtons);
    }

    const forbiddenEdit = await page.goto(BASE + '/equipments/' + viewerEquipmentId + '/edit');
    if (forbiddenEdit.status() !== 403) {
        throw new Error('Viewer mengedit data yang ada tidak menghasilkan 403, tetapi ' + forbiddenEdit.status());
    }
    await caption(page, 'Data ada, tapi viewer tidak boleh edit: 403', 2600);

    await page.close();
    await context.close();
    fs.copyFileSync(await video.path(), path.join(OUT_DIR, 'demo-955559.webm'));
    console.log('Video desktop selesai.');
}

async function recordMobile(browser) {
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        isMobile: true,
        hasTouch: true,
        recordVideo: { dir: TMP_DIR, size: { width: 390, height: 844 } }
    });
    const page = await context.newPage();
    const video = page.video();

    await page.goto(BASE + '/login');
    await caption(page, 'Tampilan 390px: login viewer', 1000);
    await login(page, 'viewer@kantor.com');
    await page.waitForSelector('table tbody tr', { timeout: 10000 });
    await caption(page, 'Daftar viewer di ponsel', 2500);

    const detailHref = await page.locator('table tbody a:has-text("Detail")').first().getAttribute('href');
    const editUrl = new URL(detailHref, BASE).toString() + '/edit';
    const forbidden = await page.goto(editUrl);
    if (forbidden.status() !== 403) {
        throw new Error('Paksa URL edit di ponsel tidak menghasilkan 403, tetapi ' + forbidden.status());
    }
    await caption(page, 'Paksa edit data: 403 dari backend', 2200);

    await page.close();
    await context.close();
    fs.copyFileSync(await video.path(), path.join(OUT_DIR, 'demo-mobile-955559.webm'));
    console.log('Video mobile selesai.');
}

(async function () {
    fs.mkdirSync(TMP_DIR, { recursive: true });

    const browser = await chromium.launch();

    try {
        await recordDesktop(browser);
        await recordMobile(browser);
    } finally {
        await browser.close();
        try {
            fs.rmSync(TMP_DIR, { recursive: true, force: true });
        } catch (cleanupError) {
            console.warn('Folder sementara belum bisa dihapus: ' + TMP_DIR);
        }
    }

    console.log('Selesai: video branch single-endpoint direkam ulang.');
})().catch(function (error) {
    console.error(error);
    process.exit(1);
});
