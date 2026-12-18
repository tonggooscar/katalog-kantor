# QC_PLAN.md - QC, QA & Bug Hunting: Katalog Kantor

> **Status dokumen:** `APPROVED - DIEKSEKUSI` (QC selesai 18 Desember 2026)
> **Tanggal:** 18 Desember 2026 (diperbarui setelah tooling demo global)
> **Branch aktif:** `feat/api-full-consumption` (HEAD `324e33a` saat QC dimulai; perubahan QC belum di-commit)
> **Branch pembanding:** `feat/api-single-endpoint`
> **Workspace:** `C:\wamp64\www\katalog-kantor`
> **Fase sesi ini:** SELESAI - F0-F6 dieksekusi; dokumen diperbarui dengan hasil dan tooling global Playwright/Chrome DevTools MCP.

---

## 1. Tujuan dan Ruang Lingkup

### 1.1 Tujuan

Melakukan QC (kualitas kode), QA (perilaku aplikasi), dan bug hunting menyeluruh pada **kode dan runtime** aplikasi Katalog Kantor, dengan bukti yang dapat diverifikasi: status HTTP, output test, screenshot, log console/network, dan referensi `file:line`.

Hasil akhir yang diharapkan:

1. Daftar temuan yang terkonfirmasi (bukan dugaan), berprioritas, dengan langkah reproduksi.
2. Perbaikan hanya untuk bug yang terkonfirmasi dan tercantum di plan ini.
3. Regression test untuk setiap bug yang diperbaiki.
4. Laporan akhir di `docs/qa/qc-report-round2.md`.

### 1.2 In scope

- Source PHP: `app/`, `routes/`, `bootstrap/`, `config/`, `database/`, `lang/`.
- Blade shell: `resources/views/`.
- JavaScript frontend: `public/js/*.js` dan interaksinya dengan API.
- Kontrak 12 endpoint API dan 9 route web shell.
- Integritas data: unique code, soft delete, relasi kategori-peralatan, validasi.
- Autentikasi/otorisasi: admin vs viewer, bearer token, status 401/403.
- State UI: loading, empty, error, retry, 401, konfirmasi hapus.
- Keamanan dasar: XSS rendering, token storage, CSRF, mass assignment, rate limit.
- Performa dasar: query N+1, ukuran payload, index database.
- Aksesibilitas dasar dan responsif (semampunya tanpa device asli).
- Konsistensi dokumentasi (`README.md`, `AGENTS.md`, `PLAN.md`, `TASKS.md`, `docs/qa/*`).
- Test suite: cakupan dan celahnya.

### 1.3 Out of scope (tidak dikerjakan tanpa persetujuan baru)

- Registrasi, reset password, fitur baru, atau refactor besar.
- Perubahan arsitektur branch (mis. mengembalikan form web/session).
- Deploy, push, commit, atau switch branch.
- Perubahan `.env`, token, atau kredensial.
- Penambahan dependensi (Composer/npm) baru.
- Uji di device fisik asli atau browser selain yang tersedia di sesi.
- Load testing skala besar, penetration testing formal, atau audit legal.
- Video demo bernarasi (dilewati; sampel bisu sudah ada).

---

## 2. Ringkasan Inspeksi Awal (read-only, sebelum plan ini)

### 2.1 Struktur dan baseline yang terlihat

| Item | Kondisi awal |
|---|---|
| Branch / tree | `feat/api-full-consumption`, bersih, HEAD `324e33a` |
| Route web | 9 route GET shell di `routes/web.php` (tanpa route tulis) |
| Route API | 12 endpoint di `routes/api.php` |
| Test | 3 file: `EquipmentApiTest` (12 test), `CategoryTest` (5), `EquipmentWebTest` (3) = **20 test method** |
| JS | 8 file di `public/js/` |
| Dokumen QA | `qc-report.md`, `api-endpoints.md`, `manual-crud.md`, `responsive.md`, screenshot |
| Middleware admin | `EnsureUserIsAdmin` pada grup tulis API (`routes/api.php:23-31`) |
| `statefulApi()` | Tidak dipanggil di `bootstrap/app.php:16-20` (AGENTS.md menyebut ini sengaja) |

### 2.2 Kandidat ketidakkonsistenan dokumentasi (belum dikonfirmasi sebagai bug)

Ini **bukan** temuan final; akan diverifikasi di F1 dan dicatat dengan ID temuan jika terkonfirmasi.

| # | Observasi | Bukti awal |
|---|---|---|
| D1 | README menyatakan "belum login diarahkan ke halaman login", tetapi route web shell tidak memakai middleware `auth` | `README.md:176`, `routes/web.php:22-29`, `AGENTS.md:23` |
| D2 | `PLAN.md` menyatakan API memakai `statefulApi()`, `AGENTS.md`/README menyatakan sengaja stateless | `PLAN.md:566`, `AGENTS.md:22`, `README.md:25`, `bootstrap/app.php:16-20` |
| D3 | Jumlah test tidak konsisten: 20 vs 23 | `AGENTS.md:120`, `README.md:20`, `docs/qa/qc-report.md:6` vs `PLAN.md:9`, `docs/qa/api-endpoints.md:112` |
| D4 | `api-endpoints.md` dan `manual-crud.md` mendokumentasikan route web tulis/session yang tidak ada di branch ini | `docs/qa/api-endpoints.md:44-67`, `docs/qa/manual-crud.md:3` vs `routes/web.php` |
| D5 | README menyebut halaman 403/404 berpola sama; perlu dicek perilaku untuk guest | `README.md:18`, `resources/views/errors/403.blade.php`, `404.blade.php` |

### 2.3 Kandidat area rawan kode (hipotesis, wajib divalidasi runtime)

| # | Hipotesis | Lokasi awal | Cara validasi |
|---|---|---|---|
| H1 | Kegagalan `GET /api/categories` di halaman daftar peralatan bisa meninggalkan UI di state loading tanpa pesan error/retry | `public/js/equipment-list.js:239-252, 274-283` | Browser + matikan/mock endpoint |
| H2 | Tombol hapus kategori muncul untuk kategori yang hanya punya peralatan soft-deleted (`equipments_count` = 0), lalu API membalas 409 | `public/js/category-list.js:70-82`, `app/Services/CategoryService.php:15` | DB + browser |
| H3 | Ringkasan "total/aktif/nonaktif" dihitung dari hasil filter, bukan total katalog | `public/js/equipment-list.js:45-58` | Browser dengan filter |
| H4 | Race condition dua create dengan kode sama bisa menjadi 500 (unique index) alih-alih 422 | `StoreEquipmentRequest.php:19-24`, migration unique index | Analisis statis + uji paralel jika aman |
| H5 | Halaman detail tidak punya tombol retry saat error selain 404 | `public/js/equipment-show.js:64-74`, `resources/views/equipments/show.blade.php` | Static + browser |
| H6 | Login throttled 5/menit dapat mengganggu rangkaian uji runtime | `routes/api.php:10` | Catat dan beri jeda saat eksekusi |
| H7 | Tidak ada test JS/browser otomatis, sehingga state UI hanya terlindungi manual | `tests/Feature/` | Diakui sebagai gap; uji manual terdokumentasi |

> Hipotesis di atas **tidak akan diubah** sebelum terbukti. Jika terbukti, ID temuan dibuat dan dicatat di laporan.

---

## 3. Area Audit

Setiap area punya pertanyaan kunci dan bukti yang harus dikumpulkan.

| # | Area | Pertanyaan kunci | Bukti minimal |
|---|---|---|---|
| A1 | Auth & otorisasi | Apakah guest selalu 401 di API? Apakah viewer 403 di semua tulis? Apakah shell publik tidak membocorkan data? Apakah token dicabut saat logout? | HTTP status, route list, test |
| A2 | Validasi & integritas data | Kode unik (termasuk soft-deleted), update tanpa ganti kode, `category_id` valid, status enum, nama kategori unik, 409 saat kategori dipakai, transaksi/race | 422/409, query DB, unique index |
| A3 | Kontrak API | Bentuk JSON, status code, field, relasi `category`, 404 untuk ID tidak ada, filter search/category/status, error message | Respons JSON mentah per endpoint |
| A4 | Frontend JavaScript | Semua request lewat `KatalogApi`, tanpa `innerHTML` data API, AbortController, state machine, retry, 401 redirect, XSS | Review statis + browser console/network |
| A5 | State loading/empty/error/retry | Setiap halaman (daftar, detail, form, kategori) punya state yang benar dan tidak tumpang tindih | Screenshot + langkah pemicu |
| A6 | Keamanan | XSS, token di `sessionStorage`, CSRF, mass assignment, rate limit, error leakage, header, akses file sensitif | Review kode + uji payload + header |
| A7 | Performa | N+1 pada list/detail, jumlah query, payload tanpa pagination, index `code/category_id/status` | Query log / count, ukuran respons |
| A8 | Aksesibilitas | Label, `aria-live`, `aria-busy`, focus, keyboard modal (Esc/Tab), tombol bermakna | Inspeksi DOM + keyboard test |
| A9 | Responsif | Tidak ada overflow horizontal, tabel/kartu mobile, modal di layar kecil | Screenshot pada lebar yang tersedia + simulasi media query |
| A10 | Celah test | Endpoint/status/kasus yang belum tercakup, tidak ada test JS | Pemetaan skenario vs test yang ada |
| A11 | Konsistensi dokumentasi | README/AGENTS/PLAN/TASKS/docs QA sesuai kode dan jumlah test aktual | Daftar klaim vs kondisi kode |
| A12 | Kualitas kode | Dead code, duplikasi, TODO/FIXME, standar Pint, error handling, log | Pint, grep, review |

---

## 4. Matriks Uji

Metode: **S** = static review, **H** = HTTP/runtime, **B** = browser, **D** = database/query, **T** = test suite.

### 4.1 Baseline otomatis

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| M-01 | Test | `php artisan test` penuh | T | Output lengkap, jumlah test/assertion |
| M-02 | Test | `vendor/bin/pint --test` | T | Output lulus/gagal + file |
| M-03 | JS | `node --check` per file `public/js/*.js` | T | Output per file |
| M-04 | Route | `php artisan route:list --except-vendor` | H/S | Daftar route + middleware |
| M-05 | Test | Petakan setiap skenario di bawah ke test yang ada | S | Tabel gap test |

### 4.2 Auth & otorisasi

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| A-01 | Auth | Guest `GET /api/equipments` | H | 401 JSON |
| A-02 | Auth | Guest `GET /api/categories` | H | 401 JSON |
| A-03 | Auth | Guest `GET /api/user` | H | 401 JSON |
| A-04 | Auth | Login admin valid | H/B | 200 + token + data user |
| A-05 | Auth | Login viewer valid | H/B | 200 + role viewer |
| A-06 | Auth | Login password salah | H/B | 401, pesan benar (bukan "sesi berakhir") |
| A-07 | Auth | Login field kosong/invalid email | H | 422 |
| A-08 | Auth | Rate limit login (5/menit) | H | 429 + pesan Indonesia di UI |
| A-09 | Auth | Viewer POST/PUT/DELETE equipment | H | 403 |
| A-10 | Auth | Viewer POST/PUT/DELETE category | H | 403 |
| A-11 | Auth | Viewer GET list/detail equipment | H | 200 |
| A-12 | Auth | Viewer GET categories | H | 200 |
| A-13 | Auth | Logout bearer token lalu pakai token lagi | H | 200 logout, request berikutnya 401 |
| A-14 | Auth | Logout lewat session (jika relevan) | H | Tidak 500 |
| A-15 | Auth | Akses shell `/equipments` sebagai guest | B/H | Perilaku sesuai desain branch, dicek tidak bocor data |
| A-16 | Auth | Token palsu/kedaluwarsa di `sessionStorage` | B | 401 → token dibersihkan → `/login` |
| A-17 | Auth | Viewer membuka `/equipments/create` dan `/categories/create` | B | Shell tampil, UI menolak dengan pesan jelas; API tetap 403 |

### 4.3 Integritas data & validasi

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| V-01 | Data | Create equipment valid | H/D | 201 + baris DB |
| V-02 | Data | Create kode duplikat (aktif) | H/D | 422 + tidak ada baris baru |
| V-03 | Data | Create kode milik data soft-deleted | H/D | 422 |
| V-04 | Data | Update tanpa ganti kode | H/D | 200, nama/status berubah |
| V-05 | Data | Update ke kode milik equipment lain | H/D | 422 |
| V-06 | Data | Update code soft-deleted milik sendiri? | H/D | Perilaku sesuai aturan ignore |
| V-07 | Data | Field wajib kosong (create) | H | 422 per field |
| V-08 | Data | `category_id` tidak ada | H | 422 |
| V-09 | Data | `status` di luar `aktif/nonaktif` | H | 422 |
| V-10 | Data | `code`/`name` melebihi max | H | 422 |
| V-11 | Data | Kode duplikat saat update via DB constraint | D/S | Unique index aktif |
| V-12 | Data | Hapus equipment → soft delete, hilang dari list | H/D | `deleted_at` terisi, list tidak memuat |
| V-13 | Data | Hapus equipment lalu GET detail | H | 404 |
| V-14 | Data | Create category valid / nama duplikat | H | 201 / 422 |
| V-15 | Data | Update category valid / duplikat | H | 200 / 422 |
| V-16 | Data | Hapus category kosong | H | 200 + hilang |
| V-17 | Data | Hapus category dipakai equipment aktif | H | 409 |
| V-18 | Data | Hapus category hanya dipakai equipment soft-deleted | H/D | 409, equipment tetap |
| V-19 | Data | Update/delete ID tidak ada (equipment & category) | H | 404 |
| V-20 | Data | Mass assignment field liar (`id`, `deleted_at`, `role`) | H/D | Diabaikan/ditolak |
| V-21 | Data | Race condition create kode sama (jika aman diuji) | H/D | 422 atau 409 terkontrol, bukan 500 tanpa pesan |

### 4.4 Kontrak API

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| C-01 | API | `GET /api/equipments` admin: struktur `data[]`, field, relasi category, urutan | H | JSON + schema checklist |
| C-02 | API | Filter `search` (kode/nama), `category_id`, `status`, kombinasi | H | JSON tiap kombinasi |
| C-03 | API | Filter tanpa hasil | H | `data: []`, 200 |
| C-04 | API | Filter nilai tidak valid (`status=xxx`, `category_id=abc`) | H | 200 kosong atau 422 (diputuskan), tidak 500 |
| C-05 | API | `GET /api/equipments/{id}` admin/viewer | H | 200 + relasi |
| C-06 | API | `GET /api/equipments/{id}` tidak ada | H | 404 JSON |
| C-07 | API | `POST /api/equipments` 201 + `message` + `data` | H | JSON |
| C-08 | API | `PUT /api/equipments/{id}` 200 | H | JSON |
| C-09 | API | `DELETE /api/equipments/{id}` 200 | H | JSON |
| C-10 | API | `GET /api/categories`: `equipments_count` benar | H/D | JSON vs count DB |
| C-11 | API | `POST/PUT/DELETE /api/categories` | H | 201/200/200 |
| C-12 | API | `DELETE` category terpakai | H | 409 + pesan Indonesia |
| C-13 | API | `GET /api/user` bentuk user | H | id/name/email/role |
| C-14 | API | `POST /api/login` bentuk respons | H | access_token, token_type, user |
| C-15 | API | `POST /api/logout` | H | 200 + token dicabut |
| C-16 | API | Error 404/403/409/422/429 berbahasa Indonesia | H | Body message |

### 4.5 Frontend, state UI, dan browser

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| B-01 | UI | Login admin → redirect `/equipments` → user/role tampil | B | Screenshot + network |
| B-02 | UI | Login viewer → header viewer, aksi tulis tersembunyi | B | Screenshot |
| B-03 | UI | Daftar equipment: loading terlihat → data | B | Screenshot/observasi |
| B-04 | UI | Daftar equipment: empty (data kosong / filter tanpa hasil) | B | Screenshot + teks |
| B-05 | UI | Daftar equipment: error jaringan → pesan → retry → sukses | B | Screenshot + console |
| B-06 | UI | Daftar equipment: 401 → token hilang → `/login` | B | Screenshot/URL |
| B-07 | UI | Daftar equipment: 403 (jika bisa dipicu) | B | Pesan akses |
| B-08 | UI | Filter + reset + URL query sinkron | B | URL + screenshot |
| B-09 | UI | Ringkasan total/aktif/nonaktif | B/D | Angka vs DB |
| B-10 | UI | Tambah equipment valid via form | B | Redirect detail + flash |
| B-11 | UI | Tambah equipment kode duplikat → error per field | B | Screenshot |
| B-12 | UI | Edit tanpa ganti kode → sukses | B | Screenshot |
| B-13 | UI | Edit dengan 422 → error per field, input lama tetap | B | Screenshot |
| B-14 | UI | Detail equipment admin: data + tombol edit/hapus setelah load | B | Screenshot |
| B-15 | UI | Detail equipment viewer: tanpa tombol tulis | B | Screenshot |
| B-16 | UI | Detail 404 → pesan tidak ditemukan | B | Screenshot |
| B-17 | UI | Hapus equipment: modal muncul, Batal → data tetap | B | Screenshot |
| B-18 | UI | Hapus equipment: konfirmasi → data hilang | B | Screenshot + DB |
| B-19 | UI | Category list: loading/empty/error/retry | B | Screenshot |
| B-20 | UI | Tambah/edit kategori valid & duplikat | B | Screenshot |
| B-21 | UI | Hapus kategori kosong: modal Batal/konfirmasi | B | Screenshot |
| B-22 | UI | Hapus kategori terpakai: tombol tersembunyi atau 409 ditampilkan | B/H | Bukti |
| B-23 | UI | Logout → `/login`, token & flash dibersihkan | B | URL + sessionStorage |
| B-24 | UI | XSS: nama equipment `<img src=x onerror=alert(1)>` tidak dieksekusi | B | Console bersih + DOM text |
| B-25 | UI | Tidak ada error console di alur utama | B | Console log |
| B-26 | UI | `noscript` / JS mati: pesan masuk akal | B/S | Screenshot/HTML |
| B-27 | UI | Semua request frontend lewat `KatalogApi` (tidak ada `fetch` mentah) | S | `grep` |
| B-28 | UI | Tidak ada `innerHTML` dengan data API | S | `grep` |

### 4.6 Keamanan, performa, aksesibilitas, responsif

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| S-01 | Security | XSS stored pada semua field yang dirender JS | B/S | Payload + console |
| S-02 | Security | Token hanya di `sessionStorage`, bukan `localStorage`/cookie JS | S/B | DevTools |
| S-03 | Security | CSRF: request state-changing tanpa token (jika session dipakai) | S/H | Status |
| S-04 | Security | Mass assignment | H/D | Field tidak berubah |
| S-05 | Security | Rate limit login | H | 429 |
| S-06 | Security | Error tidak membocorkan stack trace/SQL/path saat `APP_DEBUG=false`? | S/H | Body respons |
| S-07 | Security | `.env`, token, file sensitif tidak terekspos lewat web/route | S/H | 404/403 |
| S-08 | Security | Header dasar (CSP belum ada - dicatat, bukan wajib) | H | Header |
| P-01 | Performa | Jumlah query list equipment (N+1 category) | D | Query count |
| P-02 | Performa | Jumlah query category list (`withCount`) | D | Query count |
| P-03 | Performa | Payload tanpa pagination pada data besar | D/S | Ukuran + rekomendasi |
| P-04 | Performa | Index untuk `code`, `category_id`, `status`, `deleted_at` | D | Skema/index |
| P-05 | Performa | Waktu respons endpoint utama (data kecil) | H | Ukuran/ms kasar |
| U-01 | A11y | Label form, `aria-live`, `aria-busy`, `aria-hidden` state | S/B | DOM |
| U-02 | A11y | Keyboard: Tab order, Enter submit, Esc modal | B | Observasi |
| U-03 | A11y | Pesan error dikaitkan ke input (`aria-describedby`/visible) | S/B | DOM |
| U-04 | A11y | Kontras dasar & target sentuh (review) | S | Catatan |
| R-01 | Responsif | Desktop tersedia (lebar window sesi) | B | Screenshot |
| R-02 | Responsif | 390px via simulasi media query / device mode jika memungkinkan | B/S | Screenshot + batasan |
| R-03 | Responsif | 360/768 static review CSS | S | Catatan |
| R-04 | Responsif | Modal konfirmasi di layar sempit | B/S | Screenshot |
| R-05 | Responsif | Tidak ada overflow horizontal pada konten utama | B/S | Screenshot + `scrollWidth` |

### 4.7 Celah test & dokumentasi

| ID | Area | Skenario | Metode | Bukti |
|---|---|---|---|---|
| G-01 | Test gap | Endpoint/status belum ada test (detail 200/404, category update duplikat, 404 update/delete, filter invalid, logout token revoke, throttle) | S | Tabel gap |
| G-02 | Test gap | Tidak ada test JS/browser | S | Diakui; rencana mitigasi manual |
| G-03 | Test gap | Test menggunakan `Sanctum::actingAs`, bukan alur token/session nyata | S | Catatan risiko |
| G-04 | Docs | Semua klaim README/AGENTS/PLAN/TASKS/docs QA vs kode | S | Tabel D1-D5 diperbarui |
| G-05 | Docs | Jumlah test, arsitektur auth, dan route web sesuai branch | S | Rekomendasi koreksi |
| G-06 | Kode | TODO/FIXME/dead code/duplikasi | S | `grep` |

---

## 5. Urutan Eksekusi dan Estimasi

Eksekusi hanya dimulai setelah approval. Setiap fase memperbarui status di dokumen ini.

| Fase | Aktivitas | Output | Estimasi |
|---|---|---|---|
| **F0** | Persiapan: konfirmasi branch bersih, cek tool (`php`, `composer`, `node`, browser), catat baseline DB/server | Catatan lingkungan | 15 menit |
| **F1** | Static review: route, controller, request, service, model, migration, middleware, Blade, JS, dokumentasi | Daftar kandidat temuan + gap test | 60 menit |
| **F2** | Automated: `php artisan test`, `pint --test`, `node --check` per file, `route:list` | Output mentah | 20 menit |
| **F3** | HTTP/API matrix: auth, CRUD, 401/403/404/409/422/429, filter, kontrak JSON, integritas DB | Log HTTP + query DB | 60 menit |
| **F4** | Browser/UI matrix: login, daftar, detail, form, kategori, state, modal, XSS, a11y dasar, responsif | Screenshot + console/network | 90 menit |
| **F5** | Triase temuan, konfirmasi reproduksi, perbaikan bug yang tercantum, regression test | Diff + test baru | 90-150 menit |
| **F6** | Re-verifikasi penuh, update status plan, tulis `docs/qa/qc-report-round2.md` | Laporan akhir | 45 menit |

**Total estimasi:** sekitar 6-7 jam kerja efektif (termasuk buffer). Bisa dipotong menjadi sekitar 4 jam jika hanya fokus area wajib (auth, integritas data, kontrak API, state UI, 12 endpoint).

### 5.1 Aturan eksekusi

1. Satu fase selesai dan bukti tersimpan sebelum lanjut.
2. Temuan baru di luar plan: **dilaporkan dulu**, tidak langsung diubah.
3. Setiap perbaikan wajib punya regression test dan bukti sebelum/sesudah.
4. Jika server harus jalan: hanya `127.0.0.1:8000`, dan wajib dihentikan setelah selesai.
5. Jika browser tool tidak bisa melakukan sesuatu (mis. resize viewport), dokumentasikan batasannya, jangan diklaim sudah diuji.

---

## 6. Lingkungan, Data, dan Alat

### 6.1 Alat yang direncanakan

| Alat | Penggunaan | Catatan |
|---|---|---|
| `php artisan test` | Test suite | SQLite in-memory via `phpunit.xml` |
| `vendor/bin/pint --test` | Format | Tidak mengubah file |
| `node --check` | Sintaks JS per file | PowerShell loop per file |
| `php artisan route:list --except-vendor` | Kontrak route | Read-only |
| `php artisan serve --host=127.0.0.1 --port=8000` | Runtime HTTP/browser | Hanya saat F3/F4; wajib dihentikan |
| Browser tool sesi ini | Uji UI, screenshot, console, network | Viewport mungkin terbatas; dicatat |
| `curl.exe`/PowerShell HTTP | Uji API | Token admin/viewer |
| Query DB | Verifikasi integritas | Read-only kecuali data uji yang dibuat lewat API |

### 6.2 Data runtime

- **Default:** gunakan database dev yang sudah dikonfigurasi `.env`, tanpa mengubah `.env`.
- Data uji dibuat dengan prefix yang jelas (mis. `QC2-...`) dan dihapus/di-soft-delete setelah uji bila aman.
- **Dilarang** menjalankan `migrate:fresh`, `db:wipe`, atau operasi destruktif pada database dev tanpa izin eksplisit.
- Jika isolasi penuh dibutuhkan, usulkan database SQLite sementara lewat environment variable saat menjalankan server (bukan dengan mengedit `.env`) dan minta approval sebelum dipakai.

### 6.3 Akun uji

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@kantor.com` | `password` |
| Viewer | `viewer@kantor.com` | `password` |

Kredensial ini hanya untuk lokal/demo dan tidak akan ditulis ke dokumen baru di luar referensi yang sudah ada.

---

## 7. Risiko, Asumsi, dan Stop Conditions

### 7.1 Risiko

| # | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R1 | Login rate limit 5/menit mengganggu uji | Uji tertahan 429 | Kelompokkan uji per sesi, jeda 60 detik, catat sebagai bukti 429 |
| R2 | Browser tool tidak bisa resize/emulasi device | Responsif tidak terbukti penuh | Screenshot pada lebar tersedia + simulasi media query; tandai butuh manusia |
| R3 | Database dev berisi data penting | Risiko data hilang | Tidak ada operasi destruktif; data uji berprefix dan dibersihkan hati-hati |
| R4 | `Sanctum::actingAs` di test tidak mewakili alur token nyata | Bug auth bisa lolos test | Wajib uji HTTP/browser dengan token asli |
| R5 | Perbaikan bug kecil bisa memicu regresi | Kualitas turun | Regression test + full suite setiap perbaikan |
| R6 | Dokumentasi saling bertentangan | Bingung menentukan "benar" | Perlakukan sebagai temuan dokumentasi, minta keputusan jika menyangkut arsitektur |
| R7 | Waktu sesi terbatas | Plan tidak selesai | Prioritaskan P0: auth, integritas data, kontrak API, state UI, 12 endpoint |

### 7.2 Asumsi

1. Branch aktif tetap `feat/api-full-consumption` selama sesi.
2. `.env` dev valid dan database bisa diakses tanpa perubahan konfigurasi.
3. Kredensial demo di atas masih berlaku.
4. Arsitektur API-first + bearer token adalah keputusan yang disengaja untuk branch ini.
5. Browser tool sesi ini tersedia untuk navigasi dan screenshot, meskipun viewport terbatas.

### 7.3 Stop conditions (berhenti dan lapor ke manusia)

- Perbaikan membutuhkan keputusan bisnis/arsitektur (mis. apakah shell web harus dilindungi `auth`).
- Temuan hanya bisa dibuktikan dengan device asli, deploy, atau browser lain.
- Diperlukan perubahan `.env`, kredensial, dependensi, branch, commit, atau push.
- Database dev tidak bisa diakses tanpa operasi berisiko.
- Server tidak bisa bind ke `127.0.0.1:8000`.
- Bug baru di luar plan berisiko tinggi (data loss/security) dan perbaikannya tidak sepele.
- Waktu habis sebelum semua area wajib selesai.

---

## 8. Format Laporan Temuan

Setiap temuan final ditulis dengan format berikut (di `QC_PLAN.md` saat eksekusi dan di `docs/qa/qc-report-round2.md`):

```markdown
### QC2-001 - Judul singkat temuan
- **Severity:** High / Medium / Low
- **Area:** auth | data | api | frontend | ui-state | security | performance | a11y | responsive | test-gap | docs
- **Lokasi:** `path/file.php:123` atau `METHOD /api/endpoint`
- **Status:** Open | Confirmed | Fixed | Verified | Needs human | Won't fix
- **Lingkungan:** PHP 8.3, Laravel 13, SQLite/MySQL, browser X, branch ...
- **Langkah reproduksi:**
  1. ...
  2. ...
- **Hasil aktual:** ...
- **Hasil yang diharapkan:** ...
- **Dampak:** ...
- **Bukti:** status HTTP / output test / screenshot / console / query DB
- **Usulan perbaikan:** ...
- **Regression test:** nama test atau "tidak bisa diautomasi (alasan)"
```

### 8.1 Definisi severity

| Severity | Kriteria | Contoh |
|---|---|---|
| **High** | Kehilangan data, bypass auth/otorisasi, kebocoran data, fitur wajib tidak berfungsi, crash | Viewer bisa menulis; duplikat kode lolos; hapus kategori menghapus permanen |
| **Medium** | Perilaku salah yang memengaruhi alur utama, state UI rusak, kontrak API menyimpang, dokumentasi menyesatkan | Error state tidak muncul; 404 jadi 500; dokumen route tidak ada |
| **Low** | Kosmetik, typo, pesan kurang tepat, edge case minor, konsistensi | Label salah; angka ringkasan membingungkan |

### 8.2 Aturan status

- **Open:** belum direproduksi.
- **Confirmed:** sudah direproduksi dengan bukti.
- **Fixed:** sudah diperbaiki, menunggu verifikasi ulang.
- **Verified:** perbaikan lolos regression test dan re-check.
- **Needs human:** butuh device asli, keputusan bisnis, atau akses yang tidak tersedia.
- **Won't fix:** disepakati tidak diperbaiki (alasan wajib ditulis).

---

## 9. Definition of Done

QC dinyatakan selesai hanya jika:

- [x] Semua fase F0-F6 dieksekusi atau ditandai `blocked` dengan alasan.
- [x] `php artisan test` lulus (baseline 20 + regression test baru = 31 test / 165 assertion).
- [x] `vendor/bin/pint --test` lulus.
- [x] Semua `public/js/*.js` lolos `node --check`.
- [x] Bukti runtime tersedia untuk: login admin/viewer, CRUD peralatan dan kategori, kode duplikat, update tanpa ganti kode, 401/403/409/422, state loading/empty/error/retry, dan konfirmasi hapus.
- [x] Setiap temuan punya ID, severity, lokasi, reproduksi, dampak, usulan, dan status.
- [x] Tidak ada temuan **High** atau **Medium** berstatus `Open`/`Confirmed` tanpa keputusan eksplisit.
- [x] Setiap bug yang diperbaiki punya regression test (atau alasan tertulis kenapa tidak bisa).
- [x] Perubahan hanya pada temuan/perbaikan yang disetujui.
- [x] Tidak ada perubahan `.env`, token, kredensial, dependensi proyek, branch, commit, atau push.
- [x] Server dev sudah dihentikan.
- [x] `docs/qa/qc-report-round2.md` ditulis dan taut ke bukti mentah.

> **Status akhir 18 Des 2026:** seluruh butir terpenuhi; hasil otomatis terakhir 31 test / 165 assertion.

---

## 10. Status Eksekusi

> Diperbarui selama sesi eksekusi. Legenda: `DONE`, `IN PROGRESS`, `PENDING`, `BLOCKED`.

| Fase | Status | Bukti / Catatan |
|---|---|---|
| F0 Persiapan | DONE | Branch `feat/api-full-consumption`, tree bersih saat QC dimulai (hanya `QC_PLAN.md`), PHP 8.5.13, Node v24.13.0, Composer 2.11.4, DB MySQL dapat diakses, port 8000 bebas |
| F1 Static review | DONE | Review route, controller, request, service, model, migration, middleware, Blade, JS, CSS, dokumentasi; kandidat H1-H7 dan D1-D5 dicatat |
| F2 Automated | DONE | Baseline awal `php artisan test` = 20 test / 95 assertion lulus (akhir 31/165); `pint --test` lulus; 8 file JS lolos `node --check`; `route:list` = 21 route (9 web + 12 API) |
| F3 HTTP/API matrix | DONE | 55 PASS, 2 INFO, 0 FAIL aplikasi (3 FAIL awal adalah bug skrip uji; follow-up viewer 7/7 PASS) |
| F4 Browser/UI matrix | DONE | Login admin/viewer, daftar, filter, loading/empty/error/retry, CRUD peralatan & kategori, modal batal/konfirmasi/Esc, XSS, 401 redirect, 404; Lighthouse a11y 100 |
| F5 Triase + perbaikan | DONE | QC2-001 s/d QC2-010 ditindaklanjuti (3 perbaikan awal + tindak lanjut "perbaiki semua"), hardening CSP/header, hapus jQuery, expiry token, pesan API Indonesia |
| F6 Re-verifikasi + laporan | DONE | 31 test / 165 assertion, Pint lulus, JS valid; `docs/qa/qc-report-round2.md` ditulis; server dihentikan; data uji dibersihkan |

### 10.1 Log temuan

| ID | Severity | Ringkas | Lokasi | Status | Catatan |
|---|---|---|---|---|---|
| QC2-001 | Medium | Error inisialisasi (`/api/user` atau `/api/categories` gagal non-401) ditelan `catch` kosong; halaman daftar berhenti di loading tanpa pesan/retry | `public/js/equipment-list.js:274-298` | Fixed / Verified | H1; kegagalan kategori kini non-fatal, error user tampil + retry |
| QC2-002 | Medium | Kategori yang hanya punya peralatan soft-deleted menampilkan tombol Hapus; confirm menghasilkan 409 dan pesan error tampil di belakang modal | `app/Services/CategoryService.php:18`, `public/js/category-list.js:70-84`, `public/js/katalog.js:51-56` | Fixed / Verified | H2; `all_equipments_count` + modal ditutup sebelum error; regression test |
| QC2-003 | Low | Halaman detail tidak punya tombol/aksi retry saat error (jaringan/5xx), bertentangan dengan aturan AGENTS #6 | `resources/views/equipments/show.blade.php:32-36`, `public/js/equipment-show.js:27-90` | Fixed / Verified | H5; retry memuat ulang detail; assertion shell |
| QC2-004 | Low | Pola `catch` kosong yang sama pada inisialisasi daftar kategori; kegagalan `/api/user` non-401 meninggalkan loading selamanya | `public/js/category-list.js:136-152` | Fixed / Verified | Error state + retry; diuji via injeksi kegagalan di browser |
| QC2-005 | Low | Form edit peralatan menampilkan pesan 404 mentah berbahasa Inggris (`No query results for model ...`) | `public/js/equipment-form.js:88-100` | Fixed / Verified | 404 dipetakan ke "Peralatan tidak ditemukan." + submit dinonaktifkan |
| QC2-006 | Low | Form edit tidak punya state loading; field kosong dan bisa disubmit sebelum data async termuat | `public/js/equipment-form.js:16-35`, `public/js/category-form.js:16-43` | Fixed / Verified | `aria-busy`, submit disabled, indikator `data-form-loading`; diuji di browser |
| QC2-007 | Low | Inkonsistensi dokumentasi: jumlah test 20 vs 23, `statefulApi()` dipakai vs tidak, route web tulis di dokumen QA branch lama | `PLAN.md`, `docs/qa/api-endpoints.md`, `AI_USAGE.md`, `TASKS.md` | Fixed | Angka disamakan ke kondisi terkini; dokumen QA lama diberi label historis |
| QC2-008 | Low | Filter `status`/`category_id` tidak valid membalas 200 dengan `data: []` | `app/Http/Controllers/Api/EquipmentController.php:16-35` | Fixed / Verified | Kini 422 dengan pesan Indonesia; feature test |
| QC2-009 | Info | Ringkasan total/aktif/nonaktif mengikuti hasil filter, bukan total katalog | `public/js/equipment-list.js:45-66` | Resolved | Ditambahkan catatan "angka mengikuti filter aktif"; keputusan produk total katalog tetap terbuka |
| QC2-010 | Medium | Race dua create dengan kode sama berpotensi 500 (unique index) alih-alih 422 | `app/Services/EquipmentService.php`, `app/Services/CategoryService.php` | Fixed (mitigasi) / Verified | `UniqueConstraintViolationException` dipetakan ke 422; diuji di level service. Race asli tetap tidak dapat direproduksi di server single-thread |
| QC2-011 | Info | Rate limit login 429 terkonfirmasi setelah 5 request/menit | `routes/api.php:10` | Confirmed (expected) | Bukan bug; throttle juga menghitung login sukses |
| QC2-012 | Invalid | 3 FAIL awal viewer detail/PUT/DELETE | Skrip uji | Invalid | Bug skrip PowerShell sendiri; setelah diperbaiki 7/7 PASS |
| QC2-013 | Medium | `GET /api/equipments` mengembalikan seluruh data tanpa pagination | `app/Http/Controllers/Api/EquipmentController.php`, `app/Services/EquipmentService.php`, `public/js/equipment-list.js` | Fixed / Verified | `page`/`per_page` + meta total/active/inactive, kontrol halaman UI; 31 test / runtime 12/12 PASS |

### 10.2 Ringkasan bukti otomatis dan runtime

| Bukti | Hasil |
|---|---|
| `php artisan test` | 31 test / 165 assertion lulus (baseline 20 / 95 + regression) |
| `vendor/bin/pint --test` | Lulus |
| `node --check` 8 file JS | Semua OK |
| HTTP API matrix | 55 PASS, 2 INFO, 0 FAIL aplikasi |
| Browser admin/viewer | Login, daftar, filter, empty, error, retry, loading, CRUD peralatan, CRUD kategori, modal batal/konfirmasi, Esc, XSS aman, 401 redirect, 404, CSP tanpa pelanggaran, modal tanpa jQuery - terverifikasi |
| Lighthouse `/equipments` | Accessibility 100, Best Practices 100, SEO 80 (meta description) |
| Query list | Equipment 2 query (eager load category), Category 1 query |
| Responsif | Desktop 912px visual; 390px simulasi media query (device asli belum) |

### 10.3 Pembaruan pasca-QC: tooling demo global (18 Des 2026)

| Item | Nilai | Catatan |
|---|---|---|
| Playwright | 1.66.1 (global npm) | Chromium Playwright 161 terpasang di `%LOCALAPPDATA%\ms-playwright`. |
| Chrome DevTools MCP | 1.17.0 (global npm) | Chrome stable di `C:\Program Files\Google\Chrome\Application\chrome.exe`. |
| PowerShell execution policy | `CurrentUser` = `RemoteSigned` | Shim `.ps1` npm kini bisa dipanggil langsung; `.cmd` tetap fallback. |
| Perekam demo | `docs/qa/record-demo.cjs` | Panduan: `docs/qa/video-recording.md`. |
| UI checklist | `docs/qa/ui-checklist.cjs` | 16/16 lulus; screenshot di `docs/qa/screenshots/round2/ui/`. |
| Mobile emulation | `docs/qa/mobile-check.cjs` | 24/24 lulus (iPhone 13, Pixel 5, Galaxy S9+, iPad Mini); screenshot di `docs/qa/screenshots/round2/mobile/`. |
| Sampel video | `docs/qa/video/demo-955559.webm` (32,9 dtk, 1280x720), `demo-mobile-955559.webm` (5,2 dtk, 390x844) | Video bisu + caption; narasi suara dilewati (tidak diminta). |

Tidak ada dependensi proyek yang berubah; tool ini global di mesin. Hasil QC otomatis tetap 31 test / 165 assertion.

---

## 11. Approval Gate

Saya berhenti di sini. Sebelum eksekusi, saya butuh persetujuan untuk:

1. **Rencana keseluruhan dan prioritas** di dokumen ini.
2. **Penggunaan server dev** `127.0.0.1:8000` selama F3/F4 (dan penghentian setelahnya).
3. **Strategi data runtime:** memakai database dev dengan data uji berprefix (default) atau database sementara terisolasi (butuh review).
4. **Ruang gerak perbaikan:** hanya bug `Confirmed` yang tercantum; temuan baru dilaporkan dulu.

Setelah approval, saya akan mengeksekusi F0-F6 secara berurutan, memperbarui status di `QC_PLAN.md`, dan menyusun `docs/qa/qc-report-round2.md`.

> **Approval diberikan 18 Des 2026** ("tolong jalankan QC_PLAN.md"). Eksekusi F0-F6, tindak lanjut "perbaiki semua", dan pembaruan tooling demo sudah selesai.
