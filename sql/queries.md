# SQL: Kumpulan Query Analitik + Hasil Simulasi

Hasil di bawah dijalankan pada database SQLite aplikasi yang sudah memuat dataset asli
(sumber utama **Sumber B**). Aturan publikasi yang dipakai semua query: hanya baris
**`status = 'approved'` AND `is_current = 1`** (data terverifikasi versi terkini).

Kolom `trade_value` disimpan sebagai DECIMAL(20,2); satuan nilai tidak dijelaskan
oleh dataset (lihat `docs/DATASET_NOTES.md`), sehingga hasil ditampilkan apa adanya.

---

## 1. Identifikasi data duplikat

Duplikat persis = kombinasi (negara mitra, produk, tahun, jenis aliran, sumber) yang
muncul lebih dari satu kali sebagai versi terpublikasi. Pada desain ini seharusnya
**tidak pernah** terjadi karena ada unique index versi + aturan verifikasi.

```sql
SELECT partner_id, product_id, year, trade_flow, source_id, COUNT(*) AS jumlah
FROM trade_records
WHERE status = 'approved' AND is_current = 1
GROUP BY partner_id, product_id, year, trade_flow, source_id
HAVING COUNT(*) > 1
ORDER BY jumlah DESC;
```

## 2. Perbedaan nilai antar sumber (Sumber A vs B vs C)

```sql
SELECT c.name AS partner, p.hs_code, r.year, r.trade_flow,
       SUM(CASE WHEN s.code = 'SA' THEN r.trade_value END) AS sumber_a,
       SUM(CASE WHEN s.code = 'SB' THEN r.trade_value END) AS sumber_b,
       SUM(CASE WHEN s.code = 'SC' THEN r.trade_value END) AS sumber_c
FROM trade_records r
JOIN sources s   ON s.id = r.source_id
JOIN countries c ON c.id = r.partner_id
JOIN products p  ON p.id = r.product_id
WHERE r.status = 'approved' AND r.is_current = 1
GROUP BY c.name, p.hs_code, r.year, r.trade_flow
HAVING COUNT(DISTINCT s.code) > 1
LIMIT 20;
```

## 3. Top 3 produk ekspor dengan pertumbuhan tertinggi 2024 vs 2023

```sql
SELECT p.hs_code, p.label,
       SUM(CASE WHEN r.year = 2023 THEN r.trade_value END) AS nilai_2023,
       SUM(CASE WHEN r.year = 2024 THEN r.trade_value END) AS nilai_2024,
       ROUND((SUM(CASE WHEN r.year = 2024 THEN r.trade_value END)
            - SUM(CASE WHEN r.year = 2023 THEN r.trade_value END)) * 100.0
            / SUM(CASE WHEN r.year = 2023 THEN r.trade_value END), 2) AS pertumbuhan_persen
FROM trade_records r
JOIN products p ON p.id = r.product_id
WHERE r.status = 'approved' AND r.is_current = 1
  AND r.trade_flow = 'export'
  AND r.year IN (2023, 2024)
GROUP BY p.hs_code, p.label
HAVING SUM(CASE WHEN r.year = 2023 THEN r.trade_value END) > 0
ORDER BY pertumbuhan_persen DESC
LIMIT 3;
```

## 4. Neraca perdagangan Indonesia per negara mitra

```sql
SELECT c.name AS partner,
       SUM(CASE WHEN r.trade_flow = 'export' THEN r.trade_value ELSE 0 END) AS ekspor,
       SUM(CASE WHEN r.trade_flow = 'import' THEN r.trade_value ELSE 0 END) AS impor,
       SUM(CASE WHEN r.trade_flow = 'export' THEN r.trade_value ELSE -r.trade_value END) AS neraca
FROM trade_records r
JOIN countries c ON c.id = r.partner_id
WHERE r.status = 'approved' AND r.is_current = 1
GROUP BY c.name
ORDER BY neraca DESC
LIMIT 10;
```

## 5. Riwayat perubahan nilai (versi) untuk satu kombinasi data

Versi lama tetap tersimpan dengan `is_current = 0`; revisi menunjuk ke versi lama lewat `revision_of`.

```sql
SELECT r.id, r.trade_value, r.status, r.is_current, r.revision_of,
       u.name AS diajukan_oleh, v.name AS diverifikasi_oleh, r.verified_at, r.created_at
FROM trade_records r
LEFT JOIN users u ON u.id = r.submitted_by
LEFT JOIN users v ON v.id = r.verified_by
WHERE (r.id = 1 OR r.revision_of = 1 OR r.id IN (SELECT revision_of FROM trade_records WHERE id = 1))
ORDER BY r.id;
```

---

## Hasil Simulasi (data asli)

Dijalankan pada database hasil `dataset:import` (Sumber B): **1.574.195 baris** dataset
+ 6 baris contoh PDF, total nilai Sumber B = **187.303.952.787**.

**1. Duplikat.** `0` kombinasi terpublikasi yang duplikat. Karena unique index versi + alur
verifikasi mencegahnya, hasil 0 sesuai harapan.

**2. Beda antar sumber.** 5 contoh (China/Jepang, HS 1511 & 2701):
`China | 1511 | 2024 | export | (A kosong) | 3.382.460`, `Japan | 2701 | 2023 | export | 41.839.279`, dst.
Catatan: dataset hanya dimuat untuk Sumber B sehingga kolom Sumber A/C kosong; pasangan yang
muncul berasal dari baris contoh PDF (nama sumber berbeda) dibandingkan data dataset. Untuk
perbandingan A vs B vs C penuh, jalankan `dataset:import --multi-source`.

**3. Top 3 produk ekspor, pertumbuhan 2024 vs 2023:**

| HS | Produk | 2023 | 2024 | Pertumbuhan |
|----|--------|------|------|-------------|
| 1802 | Cocoa shells, husks, skins ... | 27.797 | 111.318 | +300,47% |
| 2802 | Sulphur, sublimed or precipitated ... | 70.223 | 205.782 | +193,04% |
| 1804 | Cocoa butter, fat and oil | 5.887.579 | 13.593.197 | +130,88% |

**4. Neraca per mitra** (tertinggi): United_States_of_America (ekspor 12.842.710.255,
impor 7.893.252.089, neraca +4.949.458.166); Hongkong (+2.737.508.856); Taipei_Chinese (+1.555.810.905);
United_Kingdom (+1.087.631.221); India (+959.164.209).
Terendah: Hong_Kong__China (-2.500.350.338); China (-3.391.447.740).

> Temuan: nama negara mitra tidak konsisten di dataset (mis. `Hongkong` dan `Hong_Kong__China`,
> `Taipei_Chinese`). Konsekuensinya satu negara bisa terpecah menjadi beberapa baris agregasi.
> Ini dicatat di `docs/DATASET_NOTES.md` dan tidak diperbaiki otomatis karena pemetaan nama
> bersifat tafsiran.

**5. Riwayat versi record #1:**

| id | nilai | status | is_current | revisi dari | diajukan | diverifikasi |
|----|-------|--------|-----------|-------------|----------|--------------|
| 1 | 850.000 | approved | 0 | - | Operator Demo | Verifikator Demo |
| 6 | 880.000 | approved | 1 | 1 | Operator Demo | Verifikator Demo |

Terlihat revisi #6 menggantikan #1 sebagai versi terkini, sementara #1 tetap tersimpan.
