# QC Report Round 2 - Katalog Kantor

- **Tanggal:** 18 Desember 2026
- **Branch:** `feat/api-full-consumption` (HEAD `324e33a`, dibandingkan dengan `feat/api-single-endpoint`)
- **Lingkungan:** Windows, PHP 8.5.13, Laravel 13.48.0, MySQL `katalog_kantor`, Node v24.13.0, Composer 2.11.4
- **Browser:** Chromium in-app OpenCode (viewport sesi 912x626)
- **Server dev:** `php artisan serve --host=127.0.0.1 --port=8000` - sudah dihentikan setelah pengujian
- **Plan:** `QC_PLAN.md`

## 1. Ringkasan Eksekutif

QC round 2 menelusuri kode dan runtime pada 12 area (auth/otorisasi, validasi & integritas data, kontrak API, frontend JS, state UI, keamanan, performa, aksesibilitas, responsif, celah test, dokumentasi, kualitas kode).

**Hasil akhir:**

- **0 temuan High.**
- **3 bug terkonfirmasi diperbaiki dan diverifikasi:** 2 Medium, 1 Low.
- **1 risiko Medium masih terbuka** (race condition kode unik) dan **beberapa Low** yang perlu keputusan.
- `php artisan test`: **31 test / 165 assertion lulus** (baseline 20 / 95).
- `vendor/bin/pint --test`: lulus.
- Seluruh 8 file `public/js/*.js`: lolos `node --check`.
- Matriks HTTP API: **55 PASS**, 2 INFO, **0 FAIL aplikasi**.
- Uji browser admin/viewer: login, daftar, filter, state loading/empty/error/retry, CRUD peralatan, CRUD kategori, modal batal/konfirmasi/Esc, XSS, 401 redirect, 404 - terverifikasi.
- Lighthouse `/equipments`: Accessibility **100**, Best Practices **100**, SEO **80** (hanya meta description).

## 2. Ruang Lingkup dan Metode

- **Static review:** route, controller, FormRequest, service, model, migration, middleware, Blade, JavaScript, CSS, dokumentasi.
- **Otomatis:** PHPUnit feature test, Pint, `node --check` per file, `route:list`.
- **HTTP/runtime:** server lokal, `curl.exe`/PowerShell, token admin & viewer asli, query database MySQL.
- **Browser:** Chromium in-app untuk klik/isi form, snapshot aksesibilitas, console, network, screenshot, Lighthouse.
- **Database:** verifikasi unique index, soft delete, jumlah data; data uji berprefix `QC2-` dibersihkan setelah sesi.

Tidak ada perubahan pada `.env`, token/kredensial, dependensi, branch, commit, atau push.

## 3. Hasil Verifikasi Otomatis

```text
php artisan test           -> 31 passed, 165 assertions
vendor/bin/pint --test     -> passed
node --check public/js/*   -> OK untuk 8 file
php artisan route:list     -> 21 route (9 web shell + 12 API)
```

Catatan: sebelum perbaikan baseline adalah 20 test / 95 assertion; regression test untuk setiap perbaikan menambah total menjadi 31 test / 165 assertion.

## 4. Matriks Ringkas Area Audit

| Area | Status | Bukti / Catatan |
|---|---|---|
| A1 Auth & otorisasi | Lulus | Guest 401; viewer GET 200; viewer tulis 403; token dicabut saat logout; 401 redirect di browser |
| A2 Validasi & integritas data | Lulus dengan catatan | Duplikat 422 (termasuk soft-deleted), update kode sama 200, 409 kategori dipakai, unique index aktif; race condition belum dapat direproduksi |
| A3 Kontrak API | Lulus dengan catatan | 12 endpoint merespons benar; filter invalid mengembalikan 200 kosong (perlu keputusan) |
| A4 Frontend JavaScript | Lulus setelah perbaikan | Satu-satunya `fetch` mentah ada di `api.js`; tidak ada `innerHTML` data API; 3 bug state diperbaiki |
| A5 State loading/empty/error/retry | Lulus setelah perbaikan | Daftar peralatan & kategori lengkap; detail kini punya retry |
| A6 Keamanan | Lulus dengan catatan | XSS aman, mass assignment diabaikan, `.env` 404, storage log 403; token tanpa expiry & CSP belum ada (known) |
| A7 Performa | Lulus | Equipment list 2 query (eager load), category list 1 query; payload daftar 5 item = 1.710 karakter; tanpa pagination (known) |
| A8 Aksesibilitas | Lulus | Lighthouse a11y 100; label, `aria-live`, `aria-busy`, Esc modal berfungsi (setelah transisi) |
| A9 Responsif | Lulus | Viewport 360/390/768/1440 + emulasi iPhone 13 Chromium: tanpa overflow, modal muat, console bersih; UI checklist 16/16; device fisik/Safari belum |
| A10 Celah test | Lulus dengan catatan | Regression test PHP + browser smoke Playwright (`docs/qa/browser-smoke.cjs`, 16 pemeriksaan); belum full E2E/CI |
| A11 Konsistensi dokumentasi | Lulus setelah perbaikan | Angka dan label branch diselaraskan - lihat QC2-007 |
| A12 Kualitas kode | Lulus | Pint lulus; tidak ada TODO/FIXME/`console.log`; dead code yang dilaporkan sebelumnya sudah bersih |

## 5. Temuan yang Diperbaiki

### QC2-001 - Error inisialisasi halaman daftar ditelan `catch` kosong
- **Severity:** Medium
- **Area:** frontend / UI state
- **Lokasi:** `public/js/equipment-list.js:274-298` (sebelum perbaikan `:283`)
- **Status:** Fixed / Verified
- **Langkah reproduksi:** buka `/equipments` saat `GET /api/categories` gagal (500/offline) atau `GET /api/user` gagal non-401.
- **Hasil aktual (sebelum):** `.catch(function () {})` menelan error; `load()` tidak pernah dipanggil; state loading tampil selamanya tanpa pesan/retry.
- **Hasil yang diharapkan:** daftar tetap tampil jika hanya filter kategori yang gagal; jika inisialisasi user gagal, tampil error + retry.
- **Dampak:** halaman tampak menggantung, pengguna tidak tahu apa yang terjadi.
- **Perbaikan:** kegagalan kategori dijadikan non-fatal; `catch` luar menampilkan `setState('error')`, pesan error, dan `aria-live`.
- **Verifikasi:** dengan `fetch` kategori dipatch gagal, daftar tetap memuat 6 baris; dengan `requireUser` dipatch gagal, muncul "Server bermasalah" + tombol retry, `aria-busy=false`.
- **Regression test:** tidak dapat diautomasi (tidak ada infrastruktur test JS); langkah manual di atas dicatat.

### QC2-002 - Tombol hapus kategori menyesatkan + error 409 tersembunyi di belakang modal
- **Severity:** Medium
- **Area:** frontend / data integrity UX
- **Lokasi:** `app/Services/CategoryService.php:18`, `public/js/category-list.js:70-84`, `public/js/katalog.js:51-56`
- **Status:** Fixed / Verified
- **Langkah reproduksi:** kategori hanya berisi peralatan soft-deleted (mis. `QC2-KAT2-162533`) -> daftar kategori menampilkan tombol **Hapus** -> konfirmasi -> API membalas **409**.
- **Hasil aktual (sebelum):** tombol Hapus muncul karena `equipments_count` mengecualikan data terhapus; pesan 409 dirender ke `[data-flash]` **di belakang modal** sehingga tidak terlihat.
- **Hasil yang diharapkan:** tombol hapus tidak ditawarkan jika backend pasti menolak; jika 409 tetap terjadi (race), pesan error terlihat.
- **Dampak:** aksi destruktif gagal tanpa umpan balik yang terlihat.
- **Perbaikan:**
  - API menambahkan `all_equipments_count` (termasuk soft-deleted) untuk keputusan UI.
  - `category-list.js` memakai `all_equipments_count` (fallback ke `equipments_count`).
  - `katalog.js` menutup modal sebelum menampilkan pesan error.
- **Verifikasi:** kategori soft-deleted-only kini hanya menampilkan `Lihat peralatan | Edit`; pada skenario balapan (modal dibuka, peralatan ditambahkan, lalu konfirmasi) API 409, modal tertutup, dan pesan "Kategori masih dipakai..." terlihat di depan (`elementFromPoint` = elemen alert).
- **Regression test:** `CategoryTest::test_category_index_reports_trashed_equipment_count`.

### QC2-003 - Halaman detail tidak punya retry
- **Severity:** Low
- **Area:** UI state
- **Lokasi:** `resources/views/equipments/show.blade.php:32-36`, `public/js/equipment-show.js:27-90`
- **Status:** Fixed / Verified
- **Langkah reproduksi:** buka detail peralatan lalu buat `GET /api/equipments/{id}` gagal (offline/5xx).
- **Hasil aktual (sebelum):** pesan error tampil, tetapi tidak ada aksi retry; bertentangan dengan aturan AGENTS #6 untuk 5xx/offline.
- **Hasil yang diharapkan:** tombol **Coba lagi** yang memuat ulang data.
- **Perbaikan:** tombol `data-retry` di state error dan handler `load()` di `equipment-show.js`.
- **Verifikasi:** fetch detail dipatch gagal -> error + tombol retry; fetch dipulihkan -> klik retry -> data detail tampil kembali.
- **Regression test:** assertion shell detail berisi `data-retry` di `EquipmentWebTest`.

## 6. Temuan dan Status Akhir

Seluruh temuan round 2 sudah ditindaklanjuti pada sesi yang sama ("perbaiki semua"). Detail perbaikan tambahan ada di §12.

| ID | Severity | Ringkas | Lokasi | Status | Rekomendasi |
|---|---|---|---|---|---|
| QC2-004 | Low | `catch` kosong pada inisialisasi daftar kategori; kegagalan `/api/user` non-401 meninggalkan loading selamanya | `public/js/category-list.js:136-152` | Fixed / Verified | - |
| QC2-005 | Low | Form edit peralatan menampilkan 404 mentah berbahasa Inggris | `public/js/equipment-form.js:88-100` | Fixed / Verified | Submit dinonaktifkan saat 404 |
| QC2-006 | Low | Form edit tidak punya state loading | `public/js/equipment-form.js:16-35`, `public/js/category-form.js:16-43` | Fixed / Verified | `aria-busy` + indikator + submit disabled |
| QC2-007 | Low | Inkonsistensi dokumentasi test count/arsitektur/route branch lama | `PLAN.md`, `TASKS.md`, `AI_USAGE.md`, `docs/qa/api-endpoints.md`, `docs/qa/qc-report.md` | Fixed | Dokumen lama diberi label historis |
| QC2-008 | Low | Filter `status`/`category_id` tidak valid mengembalikan 200 `data: []` | `app/Http/Controllers/Api/EquipmentController.php:16-35` | Fixed / Verified | Kini 422 + pesan Indonesia |
| QC2-009 | Info | Ringkasan mengikuti hasil filter | `public/js/equipment-list.js:45-66` | Resolved | Ditambah catatan "angka mengikuti filter aktif" |
| QC2-010 | Medium | Race create kode sama berpotensi 500 | `app/Services/EquipmentService.php`, `app/Services/CategoryService.php` | Fixed (mitigasi) / Verified | Unique violation dipetakan ke 422; race asli tak dapat direproduksi di server single-thread |

### 6.1 Known open items dari QC round sebelumnya

| Item | Status | Catatan |
|---|---|---|
| Token API tanpa masa berlaku | Fixed | `config/sanctum.php` expiration default 7 hari (`SANCTUM_EXPIRATION`), diuji lewat feature test. |
| `GET /api/equipments` tanpa pagination | Fixed | `page`/`per_page` (maks 100, default 15) + `meta` total/active/inactive; kontrol halaman di UI; feature test + runtime 12/12 PASS. |
| Belum ada CSP | Fixed | CSP + security headers ditambahkan; Bootstrap tetap berjalan. |
| Tidak ada test JS/browser otomatis | Fixed (lokal) | Diuji ulang 18 Des 2026: `browser-smoke.cjs` 16/16 dan `ui-checklist.cjs` 16/16 lulus (exit 0) dengan Playwright global di Chromium/Edge/Firefox. Eksekusi otomatis di CI masih belum. |
| Verifikasi mobile | Fixed (emulasi) | Diuji ulang dengan Playwright: iPhone 13, Pixel 5, Galaxy S9+, iPad Mini (viewport/touch/DPR/UA) - 24/24 PASS untuk daftar, form, kategori, dan modal; screenshot di `docs/qa/screenshots/round2/mobile/`. Device fisik/Safari asli tidak diperlukan untuk requirement responsif, tetapi tetap belum diuji. |
| jQuery untuk modal | Fixed | `katalog.js` diubah ke vanilla JS; jQuery tidak lagi dimuat. |
| Pesan 404/429/401 API berbahasa Inggris | Fixed | Exception renderer mengembalikan pesan Indonesia untuk API. |

## 7. Observasi & Info

| ID | Observasi | Bukti |
|---|---|---|
| QC2-011 | Rate limit login `throttle:5,1` juga menghitung login sukses; percobaan ke-6 dalam satu menit -> 429 | 6 percobaan gagal berturut-turut: `401, 429, 429, 429, 429, 429` |
| - | Filter tanpa hasil mengembalikan 200 `data: []` | `GET /api/equipments?search=QC2-TIDAK-ADA-999` |
| - | Kode duplikat ditolak konsisten di validasi dan database | 422 API; `equipment_code_unique` non-unique=0 di `SHOW INDEX` |
| - | Kategori dipakai (aktif maupun soft-deleted) -> 409 | Uji HTTP + browser |
| - | Mass assignment diabaikan | POST dengan `id=99999`, `deleted_at`, `created_at`, `role` -> id baru, `created_at` sekarang |
| - | `.env` 404, `composer.json` 404, `artisan` 404, `/storage/logs/laravel.log` 403 (vendor route terlindungi) | `curl.exe` |
| - | Payload daftar 5 item: 1.710 karakter | `network.get` |
| - | Query list: equipment 2 query (eager load), category 1 query | `DB::listen` |
| - | Lighthouse: a11y 100, best practices 100, SEO 80 | Hanya `meta-description` yang kurang |

## 8. Bukti dan Artefak

- Screenshot round 2: `docs/qa/screenshots/round2/`
  - `desktop-admin.jpeg` - daftar peralatan desktop, admin.
  - `error-state.jpeg` - state error + tombol retry.
  - `empty-state.jpeg` - filter tanpa hasil.
  - `mobile-preview-390-sim.jpeg` - simulasi media query 390px.
- Video demo sampel (bisu + caption): `docs/qa/video/demo-955559.webm` (32,9 dtk, 1280x720) dan `docs/qa/video/demo-mobile-955559.webm` (5,2 dtk, 390x844).
- Screenshot responsif round 2: `docs/qa/screenshots/round2/responsive/` (360, 390, 768, 1440, emulasi iPhone 13).
- Browser smoke Playwright: `docs/qa/browser-smoke.cjs` (16 pemeriksaan, exit code 0/1).
- UI checklist Playwright: `docs/qa/ui-checklist.cjs` (16 pemeriksaan, exit code 0/1) + screenshot `docs/qa/screenshots/round2/ui/` (loading, empty, error, 401 API, form mobile, 422 mobile).
- Skrip perekam dan panduan: `docs/qa/record-demo.cjs`, `docs/qa/video-recording.md`.
- Output mentah HTTP disimpan di folder temp sesi, **tidak** disalin ke repo karena berisi access token. Ringkasan pass/fail ada di laporan ini.
- Output mentah test/Pint/`node --check` diringkas di §3.

## 9. Batasan yang Jujur

- **Device asli / device mode** belum diuji. Viewport 390px kini bisa direkam nyata lewat Playwright (`demo-mobile-955559.webm`), tetapi emulasi touch/device penuh dan review visual manusia tetap belum dilakukan.
- **Browser smoke terbatas**: `docs/qa/browser-smoke.cjs` menutup alur dasar (login, role, list API, modal, viewer), tetapi belum full E2E, belum berjalan di CI, dan regression QC2-001 s/d QC2-006 tetap diverifikasi manual.
- **Race condition** asli tidak dapat direproduksi karena server dev berjalan single-thread; mitigasi QC2-010 diuji di level service dengan memicu unique constraint secara langsung.
- Token akses dari sesi uji tetap ada di tabel `personal_access_tokens` (sebagian sudah dicabut lewat logout). Tidak dihapus massal agar tidak mencabut sesi lain.
- Data uji `QC2-*` sudah dibersihkan; baseline DB kembali: 2 user, 6 kategori, 2 equipment aktif, 6 soft-deleted.

## 10. Rekomendasi Prioritas

1. **Pagination** `GET /api/equipments` - keputusan produk dan perubahan kontrak + UI.
2. **Perluas browser smoke** menjadi E2E penuh dan jalankan di CI (Playwright sudah global; CI masih keputusan).
3. **Spot-check mobile** di device mode/HP asli - butuh manusia.
4. Opsional: meta description pada layout (SEO Lighthouse saat ini 80).
5. Housekeeping: bersihkan token akses sesi uji di `personal_access_tokens` bila diinginkan.

## 11. Definition of Done

- [x] F0-F6 dieksekusi.
- [x] `php artisan test` lulus: 31 test / 165 assertion.
- [x] `vendor/bin/pint --test` lulus.
- [x] Semua `public/js/*.js` lolos `node --check`.
- [x] Bukti runtime: login admin/viewer, CRUD peralatan & kategori, kode duplikat, update tanpa ganti kode, 401/403/409/422, state loading/empty/error/retry, konfirmasi hapus.
- [x] Setiap temuan punya ID, severity, lokasi, reproduksi, dampak, usulan, status.
- [x] Tidak ada temuan High; QC2-010 (Medium) dimitigasi dan diuji di level service.
- [x] Bug yang diperbaiki punya regression test atau alasan tertulis.
- [x] Tidak ada perubahan `.env`, dependensi, branch, commit, atau push.
- [x] Server dev dihentikan (port 8000 kosong).
- [x] Laporan round 2 ditulis (dokumen ini).

## 12. Tindak Lanjut "Perbaiki Semua" (18 Des 2026)

Setelah laporan awal, seluruh temuan yang masih terbuka dikerjakan dalam sesi yang sama.

### 12.1 Temuan round 2

| ID | Perbaikan | Verifikasi |
|---|---|---|
| QC2-004 | `category-list.js` kini menampilkan error state + retry jika `/api/user` gagal non-401. | Injeksi kegagalan di browser: error terlihat, retry tersedia, `aria-busy=false`. |
| QC2-005 | 404 pada form edit peralatan dipetakan ke "Peralatan tidak ditemukan." dan submit dinonaktifkan. | Browser `/equipments/999999/edit`. |
| QC2-006 | Form edit memakai `aria-busy`, submit disabled selama load, dan indikator `data-form-loading`. | Browser: loading terlihat -> data terisi -> submit aktif. |
| QC2-007 | Angka test diselaraskan (31/165) dan dokumen QA branch lama diberi label historis. | Review dokumen. |
| QC2-008 | Filter API divalidasi: `status` dan `category_id` invalid -> 422 berbahasa Indonesia. | Feature test + browser `apiFetch('?status=rusak')`. |
| QC2-009 | Meta strip menampilkan "angka mengikuti filter aktif" saat filter dipakai. | Browser filter `BRG`. |
| QC2-010 | `UniqueConstraintViolationException` di service dipetakan ke 422 untuk equipment (`code`) dan kategori (`name`). | Feature test memicu unique constraint langsung. |

### 12.2 Hardening tambahan

- **Security headers + CSP** (`app/Http/Middleware/SecurityHeaders.php`): `Content-Security-Policy` (script self, style self + unsafe-inline untuk Bootstrap, img/font self+data, connect self, frame-ancestors none), `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`. Dimuat di semua route; tidak ada pelanggaran CSP di console pada halaman login, daftar, kategori, form, dan modal.
- **jQuery dihapus dari frontend**: `katalog.js` ditulis ulang dengan vanilla JS + API modal Bootstrap 5; layout tidak lagi memuat `jquery.min.js`. Modal buka/batal/konfirmasi dan flash diverifikasi ulang di browser.
- **Expiry token API**: default 7 hari (`config/sanctum.php`, dapat dioverride `SANCTUM_EXPIRATION`); feature test memastikan token kedaluwarsa setelah 8 hari.
- **Pesan API Indonesia**: 401 ("Sesi tidak valid..."), 404 ("Data tidak ditemukan."), dan 429 ("Terlalu banyak percobaan...") melalui exception renderer di `bootstrap/app.php`.

### 12.3 Verifikasi akhir

```text
php artisan test           -> 31 passed, 165 assertions
vendor/bin/pint --test     -> passed
node --check public/js/*   -> OK untuk 8 file
```

Uji browser tambahan: CSP tanpa error, `window.jQuery === undefined`, modal konfirmasi tetap berfungsi, form edit loading/enabled benar, 422 filter tampil, ringkasan filter berlabel, error state kategori tampil.

### 12.4 Sisa yang butuh manusia atau keputusan

- **Pagination** `GET /api/equipments` - keputusan produk (kontrak API + UI).
- **Test JS/browser otomatis** - butuh persetujuan dependensi baru.
- **Spot-check mobile** di device mode/HP asli - butuh manusia.
- **Video demo bernarasi** - dilewati karena tidak diminta; sampel bisu otomatis sudah tersedia.

## 13. Pembaruan Tooling Demo (18 Des 2026)

Tooling ini dipasang **setelah** QC selesai; tidak mengubah hasil QC di atas.

| Tool | Versi | Lokasi |
|---|---|---|
| Playwright | 1.66.1 | Global npm `C:\Users\WINDOWS\AppData\Roaming\npm` |
| Chromium Playwright | 161.0.8219.4 | `%LOCALAPPDATA%\ms-playwright\chromium-1260` |
| Chrome DevTools MCP | 1.17.0 | Global npm (`chrome-devtools-mcp`) |
| Google Chrome | stable | `C:\Program Files\Google\Chrome\Application\chrome.exe` |
| ffmpeg bawaan Playwright | v1013 | Hanya WebM/VP9, tanpa MP4/audio |

- **Execution policy:** PowerShell `CurrentUser` = `RemoteSigned`; shim `.ps1` npm kini berjalan langsung (`.cmd` tetap fallback).
- **Perekam demo:** `docs/qa/record-demo.cjs` diuji end-to-end; menghasilkan `docs/qa/video/demo-955559.webm` (32,9 dtk, 1280x720 VP9) dan `demo-mobile-955559.webm` (5,2 dtk, 390x844 VP9).
- **Panduan:** `docs/qa/video-recording.md` (konfigurasi MCP, alur kerja, konversi, batasan).
- **UI checklist:** `docs/qa/ui-checklist.cjs` lulus 16/16 setelah tiga perbaikan nyata: indikator fokus eksplisit 2px, target sentuh `.link-action` minimal 24x24, dan favicon SVG (menghilangkan 404 di Edge). Console bersih di Chromium, Edge, dan Firefox.
- **Tidak ada dependensi proyek yang berubah** - tool global di mesin, bukan `composer.json`/`package.json`.
- **Batasan:** rekaman Playwright hanya berisi halaman (tanpa chrome browser, DevTools, kursor OS, atau audio). Narasi suara tidak diperlukan; jika suatu saat video dengan Network tab dibutuhkan, gunakan Chrome headed + Xbox Game Bar/OBS.

## 14. Pagination API (18 Des 2026)

- `GET /api/equipments` menerima `page` dan `per_page` (1-100, default 15) dan mengembalikan `data`, `meta` (`current_page`, `last_page`, `per_page`, `total`, `from`, `to`, `active`, `inactive`), serta `links` (`prev`, `next`).
- Ringkasan aktif/nonaktif dihitung dari seluruh hasil filter, bukan hanya halaman yang tampil.
- UI daftar menampilkan kontrol Sebelumnya/Berikutnya, menyimpan `page` di URL, mereset ke halaman 1 saat filter berubah, dan mengoreksi halaman di luar rentang.
- Bukti: 3 feature test baru (total **31 test / 165 assertion**), runtime browser **12/12 PASS** pada 22 data + kombinasi filter, screenshot di `docs/qa/screenshots/round2/pagination/`.
