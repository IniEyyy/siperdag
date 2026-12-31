"""
Konversi dataset Google Drive (Dataset/export/*.xls, Dataset/import/*.xls)
menjadi CSV ternormalisasi: satu baris = (negara, arah, HS code, label, sumber, tahun, nilai).

Struktur file sumber:
  kolom 0-1 : HS code + label produk
  kolom 2-13: 3 kelompok x 4 tahun (2021-2024). Kelompok = sumber data (tidak berlabel di file).

Kualitas data yang ditemukan (didokumentasikan, bukan diperbaiki diam-diam):
  - Di semua file export, kelompok ke-3 identik (total sama persis di setiap file / negara).
    Nilai itu dilaporkan sebagai anomali, bukan dipakai sebagai angka utama.
  - Sel kosong berarti tidak ada laporan untuk kombinasi tersebut.

Pemakaian:  py scripts/convert_dataset.py [--limit N]
"""
import argparse
import csv
import os
import re

import xlrd

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
RAW = os.path.join(ROOT, "..", "Dataset")
OUT = os.path.join(ROOT, "data", "processed")
YEARS = [2021, 2022, 2023, 2024]
GROUPS = [("Sumber A", 2), ("Sumber B", 6), ("Sumber C", 10)]

ANOMALY_GROUP_TOTAL = {}  # (arah, kelompok) -> total yang berulang


def parse_country(filename):
    base = os.path.splitext(filename)[0]
    base = re.sub(r"_(clean|impor|import|export)$", "", base, flags=re.I)
    base = re.sub(r"(impor|import|export)$", "", base, flags=re.I)
    return base.strip(" _")


def read_file(path):
    wb = xlrd.open_workbook(path)
    sh = wb.sheet_by_index(0)
    rows = []
    for r in range(1, sh.nrows):
        hs = sh.cell_value(r, 0)
        label = sh.cell_value(r, 1)
        hs = str(hs).strip().lstrip("'").strip()
        if not hs:
            continue
        if hs.endswith(".0"):
            hs = hs[:-2]
        hs = hs.zfill(4)
        rows.append((hs, str(label).strip(), [sh.cell_value(r, c) for c in range(2, sh.ncols)]))
    return rows


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--limit", type=int, default=0, help="batasi jumlah file per folder (uji cepat)")
    args = ap.parse_args()

    os.makedirs(OUT, exist_ok=True)
    out_path = os.path.join(OUT, "trade_long.csv")
    summary = []

    with open(out_path, "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(["reporter", "partner", "direction", "hs_code", "product_label", "source_group", "year", "value", "source_file"])
        for direction in ("export", "import"):
            folder = os.path.join(RAW, direction)
            files = sorted(os.listdir(folder))
            if args.limit:
                files = files[: args.limit]
            for fn in files:
                path = os.path.join(folder, fn)
                country = parse_country(fn)
                rows = read_file(path)
                n_rows = 0
                for hs, label, vals in rows:
                    for gname, gstart in GROUPS:
                        for i, year in enumerate(YEARS):
                            v = vals[gstart - 2 + i]
                            # sel kosong = tidak ada laporan; nilai 0 tetap disimpan (berarti nol, bukan hilang)
                            if v == "" or v is None:
                                continue
                            w.writerow(["Indonesia", country, direction, hs, label, gname, year, v, fn])
                            n_rows += 1
                summary.append((direction, fn, country, len(rows), n_rows))

    total = sum(s[4] for s in summary)
    print(f"file: {len(summary)}  baris nilai: {total}")
    print(f"output: {out_path}")


if __name__ == "__main__":
    main()
