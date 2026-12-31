# SIPERDAG

Sistem informasi manajemen data perdagangan internasional Indonesia. Aplikasi web untuk mengelola data ekspor dan impor per negara mitra, produk (kode HS), tahun, dan sumber nilai, dengan alur verifikasi berjenjang, audit log, dashboard analitik, dan asisten data berbasis query tetap.

![Dashboard SIPERDAG](docs/screenshots/02-dashboard.png)

## Fitur

- **Data ber-versi**: baris lama tidak ditimpa. Setiap revisi disimpan sebagai baris baru dengan penanda `is_current` dan `revision_of`.
- **Unggah CSV/Excel**: berkas divalidasi sebelum impor (hash anti-unggah ganda, format kolom, duplikat per baris), lalu masuk sebagai data pending.
- **Verifikasi dua jenjang**: operator mengajukan, verifikator menyetujui atau menolak dengan alasan wajib. Pengaju tidak dapat menyetujui datanya sendiri.
- **Akses berbasis peran**: operator, verifikator, dan viewer, diperiksa di server pada setiap aksi.
- **Dashboard analitik**: ringkasan ekspor, impor, dan neraca; grafik negara mitra, tren tahunan, produk, dan perbandingan sumber nilai.
- **Asisten Data**: tanya jawab dengan kumpulan query tetap (tanpa SQL bebas). Setiap jawaban menampilkan SQL dan baris bukti.
- **Audit log**: siapa, kapan, aksi apa, dan dari IP mana.
- **REST API** read-only publik untuk data yang sudah terverifikasi.

## Tangkapan layar

![Daftar data](docs/screenshots/06-records.png)
![Verifikasi](docs/screenshots/07-verification.png)
![Asisten Data dengan SQL](docs/screenshots/05-assistant-sql.png)

## Teknologi

| Bagian | Pilihan |
|--------|---------|
| Backend | PHP 8.3, Laravel |
| Tampilan | Blade, Chart.js |
| Basis data | SQLite |
| Pengujian | PHPUnit |

## Data

Dataset perdagangan 193 negara mitra tahun 2021-2024 dengan tiga kelompok sumber nilai. Dataset penuh berisi 1.574.195 baris terpublikasi. Dashboard memakai tabel ringkasan sehingga tetap di bawah 0,5 detik pada volume tersebut. Satuan nilai tidak dijelaskan oleh sumber dan ditampilkan apa adanya.

## Dokumentasi

- `docs/DATABASE_DESIGN.md`: skema, relasi, dan aturan integritas
- `docs/DATASET_NOTES.md`: struktur dataset dan anomali kualitas data
- `docs/API.md`: kontrak REST API
- `sql/queries.md`: query analitik dan hasilnya pada dataset penuh
- `docs/screenshots/`: tangkapan layar antarmuka
