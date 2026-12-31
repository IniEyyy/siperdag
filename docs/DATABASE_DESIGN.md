# Desain Database

## ERD (ringkas)

```
users
  id, name, email, password, role (operator|verifikator|viewer)

countries                 products                 sources
  id, name, iso_code        id, hs_code, label        id, code (SA|SB|SC), name, is_active
      ▲                         ▲                        ▲
      │                         │                        │
      └─────────────┬───────────┴────────────┬───────────┘
                    │                        │
              trade_records ◄── revision_of ─┘ (self FK)
                    │  id, reporter_id, partner_id, product_id, source_id,
                    │  year, trade_flow(export|import), trade_value,
                    │  status(pending|approved|rejected), is_current,
                    │  revision_of, rejection_reason, submitted_by, verified_by,
                    │  verified_at, upload_batch_id, checksum, timestamps
                    │
              upload_batches            audit_logs
                id, user_id, file_name,   id, user_id, action, entity,
                file_hash (sha256),       entity_id, changes(json), ip_address
                total/valid/duplicate/
                invalid_rows, status
```

## Tabel dan alasannya

| Tabel | Isi | Alasan |
|-------|-----|--------|
| `countries` | negara pelapor & mitra | menghindari teks negara berulang jutaan kali; nama dinormalisasi sekali |
| `products` | HS code + label | HS code adalah kunci alami; label panjang tidak perlu disimpan per baris |
| `sources` | Sumber A/B/C | dataset punya 3 kelompok nilai tanpa nama; sumber dibuat eksplisit agar perbedaannya bisa dibandingkan |
| `trade_records` | setiap **versi** data | menyimpan riwayat, bukan menimpa; satu tabel untuk pending/approved/rejected |
| `upload_batches` | satu baris per file yang diunggah | hash file mencegah unggah ganda; menyimpan ringkasan hasil validasi |
| `audit_logs` | jejak aksi | siapa, kapan, dari IP, dan apa yang berubah |

## Kunci Primer & Foreign Key

- `trade_records.id` (PK auto-increment). FK: `reporter_id`, `partner_id` -> `countries.id`;
  `product_id` -> `products.id`; `source_id` -> `sources.id`; `submitted_by`, `verified_by` -> `users.id`;
  `upload_batch_id` -> `upload_batches.id`; `revision_of` -> `trade_records.id` (self reference).
- `verified_by` dan `upload_batch_id` memakai `nullOnDelete` agar log/versi lama tidak hilang bila user dihapus.

## Aturan Integritas

1. **Unique versi**: `(reporter, partner, product, source, year, trade_flow, revision_of)` - satu versi per kombinasi per rantai revisi.
2. **Satu kebenaran publikasi**: aplikasi hanya membaca baris `status='approved' AND is_current=1`.
   Saat revisi disetujui, versi lama di-set `is_current=0` dalam transaksi yang sama.
3. **Tidak menyetujui sendiri**: ditegakkan di policy dan service (`submitted_by != verifier`).
4. **Penolakan beralasan**: `rejection_reason` wajib diisi saat menolak.
5. **Unggah ganda**: unique `(user_id, file_hash)` pada `upload_batches`.
6. `trade_value` boleh NULL (negara tidak melaporkan), tetapi nilai 0 tetap disimpan sebagai 0.

## Interpretasi Data dari PDF

PDF contoh menyebut ID 8 sebagai revisi ID 1. Namun ID 2 memuat kombinasi (negara, produk, tahun,
sumber) dan nilai yang sama dengan ID 1 (kiriman ulang), sehingga ID 8 secara data adalah revisi
**ID 2**. Aplikasi memakai interpretasi berbasis data ini; seeder contoh menandai ID 8 sebagai revisi ID 2
dan menonaktifkan ID 2. Perbedaan dengan teks PDF dicatat sebagai ambiguitas di `docs/DATASET_NOTES.md`.

## Keterbatasan

- **Satuan nilai** tidak dijelaskan dataset (mungkin USD, ribuan USD, atau lainnya); aplikasi tidak menebak.
- SQLite tidak memiliki tipe ENUM/CHECK ketat seperti MySQL; nilai enum divalidasi di level aplikasi + migrasi.
- Angka desimal besar: DECIMAL(20,2) cukup untuk nilai maksimum dataset (lihat DATASET_NOTES).
