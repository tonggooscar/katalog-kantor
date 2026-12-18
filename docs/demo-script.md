# Skrip Video Demo (2-3 menit)

> **Status 18 Des 2026:** persiapan selesai. Skrip perekam otomatis tersedia di `docs/qa/record-demo.cjs` (lihat `docs/qa/video-recording.md`). **Narasi suara dilewati** karena video demo hanya item opsional, bukan requirement; teks narasi di bawah dipertahankan sebagai referensi jika suatu saat dibutuhkan.

Dipersiapkan untuk T18 (opsional). Sampel video bisu dibuat otomatis; narasi suara tidak diperlukan.

## Persiapan sebelum rekaman

- [ ] Aplikasi berjalan (`php artisan serve`) dan database sudah di-seed.
- [ ] Ada minimal 2 peralatan dan 2 kategori.
- [ ] Login admin di tab pertama, viewer di tab kedua (incognito).
- [ ] DevTools Network tab terbuka dan tidak memfilter request.
- [ ] Ukuran browser desktop rapi; siapkan mode responsive untuk adegan terakhir.
- [ ] Notifikasi pribadi dimatikan; data sensitif tidak terlihat.
- [ ] Rekaman tanpa edit berat; lebih baik jujur daripada terlihat palsu.

## Storyboard

| Waktu | Adegan | Yang ditampilkan | Narasi |
|---|---|---|---|
| 0:00-0:15 | Pembuka | Halaman login | "Ini Katalog Kantor, aplikasi Laravel untuk mendata peralatan dengan dua peran: admin dan viewer." |
| 0:15-0:35 | Login admin + daftar | Login `admin@kantor.com`, halaman daftar | "Admin bisa melihat daftar. Perhatikan Network tab: halaman daftar mengambil data dari endpoint `GET /api/equipments`, bukan render server." |
| 0:35-1:00 | Tambah | Form tambah, isi kode/nama/kategori/status, simpan | "Admin menambah peralatan. Kode, nama, dan kategori divalidasi di backend." |
| 1:00-1:20 | Kode duplikat | Isi kode yang sudah ada, simpan | "Kode duplikat ditolak. Pesannya berbahasa Indonesia dan muncul di field yang salah." |
| 1:20-1:40 | Ubah tanpa ganti kode | Edit nama/status, kode dibiarkan, simpan | "Mengubah data tanpa mengganti kode tetap berhasil - tidak ada false positive dari aturan unik." |
| 1:40-2:00 | Hapus + konfirmasi | Klik hapus, modal muncul, batal, lalu konfirmasi | "Hapus selalu lewat konfirmasi. Setelah dikonfirmasi, data hilang dari daftar." |
| 2:00-2:20 | Viewer | Login viewer, daftar, paksa URL edit | "Viewer hanya bisa melihat. Tombol aksi tidak ada, dan memaksa URL edit tetap ditolak 403 oleh backend." |
| 2:20-2:35 | Responsif | Resize ke 390px | "Di ponsel daftar berubah menjadi kartu vertikal dan form tetap nyaman dipakai." |
| 2:35-2:50 | Test | Terminal `php artisan test` | "Semua test lulus, termasuk tiga skenario wajib: viewer ditolak, kode duplikat ditolak, dan update tanpa ganti kode berhasil." |

## Teks narasi lengkap

> "Ini Katalog Kantor, aplikasi Laravel untuk mendata peralatan kantor. Ada dua peran: admin yang bisa menambah, mengubah, dan menghapus, serta viewer yang hanya bisa melihat.
>
> Saya masuk sebagai admin. Di Network tab terlihat halaman daftar mengambil data dari endpoint `/api/equipments` lewat fetch, jadi daftar ini benar-benar API-driven.
>
> Saya tambahkan peralatan baru. Kode, nama, dan kategori wajib diisi, dan validasinya dilakukan di backend.
>
> Kalau saya mencoba kode yang sudah dipakai, permintaan ditolak dengan pesan validasi.
>
> Sekarang saya ubah nama dan status tanpa mengganti kode. Penyimpanan tetap berhasil karena kode milik peralatan itu sendiri dikecualikan dari aturan unik.
>
> Untuk menghapus, selalu ada konfirmasi. Saya batalkan dulu, lalu konfirmasi.
>
> Saya keluar dan masuk sebagai viewer. Viewer hanya bisa melihat; tombol aksi tidak muncul. Saya paksa membuka URL edit, dan backend tetap menolak dengan 403 - bukan hanya menyembunyikan tombol.
>
> Di layar ponsel, daftar berubah menjadi kartu dan form tetap nyaman digunakan.
>
> Terakhir, seluruh test otomatis lulus, termasuk tiga skenario wajib dari take-home test."

## Jika demo live gagal

1. Jangan merekam kegagalan infrastruktur sebagai inti video.
2. Rekam ulang memakai aplikasi lokal (lebih stabil).
3. Tampilkan state gagal memuat data + tombol coba lagi sebagai bukti bahwa UI menangani error - ini justru nilai tambah.

## Checklist hasil akhir

- [ ] Durasi 2-3 menit.
- [ ] Network tab memperlihatkan `GET /api/equipments`.
- [ ] Tiga skenario wajib terlihat.
- [ ] Narasi jelas, tidak ada data sensitif.
- [ ] Video diunggah (YouTube unlisted/Drive) dan link ditambahkan ke README.
