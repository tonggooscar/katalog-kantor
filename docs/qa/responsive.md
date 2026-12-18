# Bukti Uji Responsif (T17)

- **Tanggal:** 18 Desember 2026
- **Browser:** Chromium bawaan OpenCode desktop
- **Ukuran window saat uji:** 912 x 626 (tidak dapat diubah oleh agent; `window.resizeTo` tidak berpengaruh)
- **Kesimpulan:** layout desktop terverifikasi visual. Layout ponsel diverifikasi dengan menerapkan aturan media query mobile ke halaman dan membatasi lebar konten ke 390px. Emulasi device sebenarnya tetap perlu dicek manusia.

## Yang diperiksa

| Viewport target | Cara | Hasil |
|---|---|---|
| Desktop ~1440px | Screenshot browser (912px window) | Rapi: header, filter, tabel, aksi admin |
| Tablet 768px | Static review CSS | Grid Bootstrap membungkus; `.table-responsive` aktif |
| Ponsel 390px | Media query mobile diterapkan + shell dibatasi 390px | Kartu vertikal, label kiri, nilai kanan, tanpa tabel melebar |
| Ponsel 360px | Static review CSS | Tidak ada lebar tetap selain label 6.5rem; sisa ruang fleksibel |
| Modal konfirmasi | Static review + Bootstrap modal-responsive | `modal-sm` di dalam `modal-dialog-centered` |
| Halaman 403 | Screenshot | Panel membungkus rapi |
| Halaman login | Screenshot | Kartu `max-width: 360px` di tengah |

## Bukti

- `screenshots/desktop-admin.png`
- `screenshots/desktop-viewer.png`
- `screenshots/mobile-preview.png`
- `screenshots/forbidden-403.png`
- `screenshots/empty-state.png`
- `screenshots/error-state.png`

## Temuan dan perbaikan

1. **Bug ditemukan:** selector CSS mobile memakai `.table > tbody > td`, padahal `td` adalah anak dari `tr`. Akibatnya kartu mobile tidak aktif dan kolom tabel berdesakan.
2. **Perbaikan:** selector diubah menjadi `.table > tbody > tr > td` (termasuk `[data-label]` dan `::before`).
3. **Verifikasi ulang:** `td` terhitung `display: flex`, `::before` menampilkan label ("Kode"), lebar label 104px, dan screenshot mobile-preview menunjukkan kartu yang rapi.

## Batasan jujur

- Window browser agent tidak bisa di-resize, sehingga media query asli pada lebar 390px belum diuji langsung oleh agent.
- Simulasi mobile menerapkan aturan media query yang sama secara manual; grid responsif Bootstrap tidak ikut tersimulasi, sehingga form filter pada screenshot simulasi tampak melebar. Pada viewport ponsel sebenarnya, `col-6`/`col-12` Bootstrap akan membungkus form.
- Perlu spot-check manusia di Chrome DevTools device mode (360, 390, 768) sebelum submit.
