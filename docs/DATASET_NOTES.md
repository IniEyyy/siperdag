# Catatan Dataset

Sumber: folder Drive "Dataset" - `Dataset/export` (193 file XLS) dan `Dataset/import` (192 file XLS).
Satu file = satu negara mitra + satu arah. Tidak ada data Pakistan impor (192 vs 193 file).

## Struktur file

Setiap file XLS memiliki 14 kolom:

| Kolom | Isi |
|-------|-----|
| `HsCode`, `Label` | kode HS (string, contoh `'0101`) dan nama produk |
| 3 kelompok `Value in 2021..2024` tanpa nama kolom | tiga sumber nilai berbeda (disebut **Sumber A, B, C** sesuai urutan) |

Karena kelompok nilai tidak diberi label, aplikasi memberi kode `SA`, `SB`, `SC` dan
mendokumentasikannya sebagai asumsi (bukan fakta dari dataset). Ketiga kelompok bisa berbeda nilainya
untuk produk yang sama.

## Fakta terukur

- Tahun data: **2021-2024** (dipakai apa adanya; tidak menambah tahun lain).
- Total baris panjang hasil konversi (`scripts/convert_dataset.py`): **5.353.435** baris.
- Sel kosong dilewati, nilai 0 tetap disimpan sebagai 0 (negara memang tidak melaporkan atau nol).
- Kode HS dinormalisasi 4 digit dengan `zfill(4)`.

## Anomali kualitas data

1. **Kelompok nilai ke-3 (Sumber C) pada semua file ekspor identik** - total 1.047.067.559 untuk
   setiap negara. Nilai yang sama persis di 193 file berarti kolom ini kemungkinan bukan data per negara
   (salah salin/kolom total). Aplikasi menampilkan peringatan di dashboard dan tidak memakai Sumber C
   sebagai sumber utama.
2. **Nama file tidak konsisten**: sebagian `_clean.xls`, sebagian `_impor`/`_import`/`_export`.
   Konversi membersihkan akhiran ini sebelum mengambil nama negara.
3. **Satuan nilai tidak dijelaskan** (USD? ribuan?). Aplikasi tidak menebak satuan.
4. Perbedaan nilai antar sumber untuk kombinasi yang sama - tidak dianggap duplikat (disimpan per sumber).
5. **Nama negara mitra tidak konsisten** (mis. `Hongkong` vs `Hong_Kong__China`, `Taipei_Chinese`,
   `United_States_of_America`). Satu negara bisa terpecah menjadi beberapa baris agregasi. Pemetaan
   nama tidak dilakukan otomatis karena bersifat tafsiran; dicatat agar pengguna bisa menggabungkannya
   bila perlu.

## Ambiguitas dari PDF contoh

PDF contoh menyebut ID 8 sebagai revisi ID 1, tetapi ID 2 berisi kombinasi dan nilai yang sama
dengan ID 1 (kiriman ulang). Secara data, ID 8 adalah revisi **ID 2**. Aplikasi memakai interpretasi
berbasis data, dan perbedaan ini disimpan sebagai asumsi di aplikasi.
