# Laporan Singkat: Yang Diminta vs Yang Dibuat

- **Tanggal:** 18 Desember 2026
- **Proyek:** Katalog Kantor (Laravel)
- **Branch:** `feat/api-full-consumption`

Dokumen ini menjelaskan dengan bahasa sederhana apa yang sudah dikerjakan sesuai permintaan, apa yang melebihi permintaan, dan apa yang belum dibuat beserta alasannya.

## 1. Yang Diminta, dan Semuanya Sudah Ada

| Permintaan | Status | Arti sederhananya |
|---|---|---|
| Login dua peran: admin & viewer | Selesai | Admin bisa masuk dan mengelola, viewer cuma bisa lihat. |
| Admin bisa tambah, lihat, ubah, hapus peralatan | Selesai | Semua operasi dasar data peralatan tersedia. |
| Viewer hanya bisa melihat | Selesai | Tombol tulis tidak muncul, dan tetap ditolak di sistem. |
| Pembatasan di sistem, bukan cuma sembunyikan tombol | Selesai | Viewer yang mencoba menyelinap lewat jalur lain tetap ditolak. |
| Data: kode, nama, kategori, status | Selesai | Keempat kolom ada dan divalidasi. |
| Kode harus unik | Selesai | Kode yang sudah dipakai ditolak, termasuk milik data yang sudah dihapus. |
| Kategori diisi lewat seeder | Selesai | Kategori awal otomatis tersedia saat aplikasi disiapkan. |
| Halaman daftar + form tambah/ubah | Selesai | Ada halaman untuk melihat dan mengelola data. |
| API JSON yang aman | Selesai | 12 jalur data yang dilindungi login. |
| Halaman daftar mengambil data lewat API | Selesai | Tabel diambil dari jalur data, bukan ditanam langsung dari server. |
| Tampilan rapi & responsif | Selesai | Diuji di 4 ukuran layar dan 4 model HP/tablet (emulasi). |
| Pesan validasi, sukses, kosong, gagal | Selesai | Semua kondisi punya pesan yang jelas. |
| Konfirmasi sebelum hapus | Selesai | Muncul dialog Batal/Hapus. |
| 3 test otomatis wajib | Selesai | Viewer ditolak, kode duplikat ditolak, update tanpa ganti kode berhasil. |
| Uji manual CRUD + desktop/ponsel | Selesai | Sudah diuji dan didokumentasikan. |

## 2. Yang Dibuat Melebihi Permintaan

### Biar makin enak dipakai

- Kelola kategori penuh (tambah, ubah, hapus), bukan cuma kategori dari seeder.
- Halaman detail peralatan.
- Pencarian dan filter kategori/status - padahal di dokumen malah ditulis "tidak perlu".
- Ringkasan jumlah peralatan dan kategori.
- Tampilan error 403/404 yang dibuat khusus, bukan halaman bawaan.
- Pesan aplikasi berbahasa Indonesia.

### Biar data dan akses lebih aman

- Kode unik dijaga di dua lapis: pengecekan aplikasi dan aturan database.
- Soft delete: data yang dihapus tetap tersimpan untuk jejak audit.
- Batas percobaan login (anti tebak password).
- Token login punya masa berlaku.
- Tambahan pengamanan browser (CSP dan header keamanan).
- Pagination: data besar tidak dikirim sekaligus.
- Viewer benar-benar dibatasi di sistem, bukan hanya tombolnya disembunyikan.

### Biar gampang dipercaya dan dirawat

- 31 test otomatis (lebih dari 3 yang diminta).
- Test browser otomatis dengan Playwright, termasuk lintas Chromium/Edge/Firefox.
- Laporan QC lengkap (`docs/qa/qc-report.md`, `docs/qa/qc-report-round2.md`).
- Koleksi Postman untuk mencoba API.
- CI GitHub Actions (pemeriksa otomatis saat kode diunggah).
- Dockerfile dan manifest Kubernetes sebagai persiapan deploy.

### Biar presentasi gampang

- Screenshot desktop, mobile, serta state kosong/error.
- Skrip dan storyboard video demo.
- Perekam video demo otomatis (`docs/qa/record-demo.cjs`) - sudah terbukti menghasilkan video bisu 32,9 detik + mobile 5,2 detik.
- Panduan tool demo (`docs/qa/video-recording.md`).

## 3. Yang Belum Dibuat, dan Kenapa

- **Registrasi / lupa password** - memang tidak diminta.
- **Live demo online** - tidak diminta; deploy bukan bagian tugas.
- **Narasi suara video demo** - dilewati karena video hanya opsional.
- **Menjalankan CI di GitHub** - butuh push dan izin; file CI-nya sudah ada.
- **Uji di HP asli / Safari** - sudah diemulasi di Chromium untuk 4 device; perangkat fisik hanya nice-to-have, bukan wajib.

## 4. Ringkasan Satu Kalimat

> Semua yang diminta recruiter sudah selesai, plus banyak tambahan di sisi keamanan, test, dokumentasi, dan presentasi - tanpa mengerjakan hal yang memang tidak diminta seperti registrasi atau live demo.
