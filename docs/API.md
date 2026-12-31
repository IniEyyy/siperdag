# API Dokumentasi

Base URL: `/api`

Data yang dikembalikan hanya baris **terpublikasi** (`status = approved` dan `is_current = 1`),
yaitu data yang sudah diverifikasi verifikator dan merupakan versi terkini.

## GET /api/trade-records

Daftar data terpublikasi dengan filter dan pagination. Tidak memerlukan login.

| Parameter | Tipe | Keterangan |
|-----------|------|------------|
| `reporter` | string | Filter nama negara pelapor (LIKE) |
| `partner` | string | Filter nama negara mitra (LIKE) |
| `year` | integer | 2000-2100 |
| `hs_code` | string | Awal kode HS (LIKE `hs_code%`) |
| `trade_flow` | `export` \| `import` | Jenis aliran |
| `source` | string | Kode sumber (`SA`, `SB`, `SC`) |
| `per_page` | integer | 1-100 (default 25) |

Contoh:

```bash
curl "/api/trade-records?partner=Japan&year=2024&per_page=2"
```

```json
{
  "data": [
    {
      "id": 101,
      "reporter": "Indonesia",
      "partner": "Japan",
      "hs_code": "0901",
      "product_label": "Coffee, ...",
      "year": 2024,
      "trade_flow": "export",
      "trade_value": 1234567.0,
      "source": "Sumber B",
      "verified_at": "2026-12-30T02:11:00+07:00"
    }
  ],
  "meta": { "current_page": 1, "per_page": 2, "total": 1, "last_page": 1 }
}
```

## GET /api/trade-records/{id}

Detail satu data terpublikasi. Mengembalikan **404** jika data belum disetujui atau bukan versi terkini.

## POST /api/trade-records

Endpoint tulis. Memerlukan sesi login (cookie web). Aturan:

| Kondisi | Status |
|---------|--------|
| Belum login | `401` (JSON, bukan redirect) |
| Login sebagai viewer/verifikator | `403` |
| Login sebagai operator | `202` (disarankan memakai aplikasi web agar melewati verifikasi) |

Endpoint tulis memakai sesi login dan token CSRF seperti form web biasa.

## Kode Error Umum

| Status | Arti |
|--------|------|
| 401 | Belum login (endpoint tulis) |
| 403 | Role tidak berhak |
| 404 | Data tidak ditemukan / belum terpublikasi |
| 422 | Parameter filter tidak valid |
| 429 | Rate limit API publik terlampaui (60 permintaan/menit per IP) |

## Rate Limit

Endpoint `GET` publik dibatasi **60 permintaan per menit per IP**. Permintaan melebihi batas
dijawab `429 Too Many Requests`. Klien yang mengambil banyak halaman sebaiknya memberi jeda
atau mempersempit filter (mis. `year`, `partner`) untuk mengurangi jumlah permintaan.
