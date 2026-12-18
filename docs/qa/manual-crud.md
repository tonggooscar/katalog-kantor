# Bukti Uji CRUD (T16)

> Catatan: dokumen ini dibuat untuk branch `feat/api-single-endpoint` (form web + session). Di branch `feat/api-full-consumption`, CRUD dilakukan JavaScript lewat API; bukti uji API ada di `api-endpoints.md`.

- **Tanggal:** 18 Desember 2026
- **Lingkungan:** Windows, PHP 8.3, MySQL `katalog_kantor`, server `php artisan serve` di `http://127.0.0.1:8000`
- **Browser:** Chromium bawaan OpenCode desktop
- **Skrip:** `docs/qa/manual-crud.ps1`
- **Output mentah:** `docs/qa/manual-crud-raw.txt`
- **Hasil:** **28 pemeriksaan, semuanya lulus** (`SEMUA SKENARIO LULUS`)

## Cara menjalankan

```powershell
php artisan serve --host=127.0.0.1 --port=8000
powershell -NoProfile -ExecutionPolicy Bypass -File .\docs\qa\manual-crud.ps1
```

Skrip memakai cookie jar terpisah untuk admin dan viewer, mengambil token CSRF dari form, lalu mengirim request HTTP sungguhan ke aplikasi yang berjalan.

## Ringkasan skenario

| # | Skenario | Ekspektasi | Hasil |
|---|---|---|---|
| 1 | Guest membuka `/equipments` | 302 ke `/login` | LULUS |
| 2 | Guest membuka `/api/equipments` | 401 JSON | LULUS |
| 3 | Login admin | 302 ke `/equipments` | LULUS |
| 4 | `GET /api/equipments` dengan session web | 200 | LULUS |
| 5 | Halaman daftar berisi root fetch, role admin, dan script daftar | Ada di HTML | LULUS |
| 6 | Tambah peralatan | 302 + data dibuat | LULUS |
| 7 | Tambah kode duplikat | Ditolak, jumlah data tetap 1 | LULUS |
| 8 | Ubah tanpa mengganti kode | 302 + nama/status berubah | LULUS |
| 9 | Hapus peralatan | 302 + data hilang dari daftar API | LULUS |
| 10 | Login viewer | 302 | LULUS |
| 11 | Halaman daftar viewer | `data-is-admin="0"`, tanpa tombol tambah | LULUS |
| 12 | Viewer POST web | 403 | LULUS |
| 13 | Viewer POST API | 403 | LULUS |
| 14 | Filter tanpa hasil | `data` kosong | LULUS |
| 15 | Logout | 302 ke `/login` | LULUS |
| 16 | Akses daftar setelah logout | 302 ke `/login` | LULUS |

## State UI yang diuji lewat browser

| State | Cara memicu | Hasil | Bukti |
|---|---|---|---|
| Daftar admin | Login admin | Tabel terisi dari `GET /api/equipments` (200) | `screenshots/desktop-admin.png` |
| Daftar viewer | Login viewer | Hanya aksi Detail; tanpa tambah/edit/hapus | `screenshots/desktop-viewer.png` |
| Empty | Filter `TIDAK-ADA-999` | "Tidak ada data yang cocok" + saran reset | `screenshots/empty-state.png` |
| Error + retry | `fetch` disimulasikan gagal | "Gagal memuat data" + pesan koneksi + tombol Coba lagi | `screenshots/error-state.png` |
| 401 | `fetch` disimulasikan mengembalikan 401 | "Sesi Anda berakhir. Silakan masuk kembali. Masuk di sini." | Tidak ada screenshot |
| 403 | Viewer membuka `/equipments/1/edit` | Halaman Akses ditolak | `screenshots/forbidden-403.png` |

Catatan:

- Request API terverifikasi di Network tab: `GET /api/equipments` status `200`, tipe `fetch`, tanpa error console.
- State error dipicu dengan mengganti `window.fetch` menjadi promise yang ditolak, bukan mematikan server. Ini menguji jalur `catch` dan tombol retry tanpa mengganggu server.
- Uji ini mengeksekusi alur nyata lewat HTTP, tetapi bukan klik tangan manusia. Spot-check visual akhir tetap disarankan.
