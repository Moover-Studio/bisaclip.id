#!/usr/bin/env bash
# Salin Brand kit laptop ini (storage/brandkit.json + gambar template & logo) ke folder brandkit/ di kode aplikasi,
# supaya ikut ter-commit ke GitHub dan otomatis terpasang di laptop tim saat mereka menjalankan install/update-mac.sh.
#
# Jalankan dari folder aplikasi:   bash install/publish-brandkit.sh
# Lalu commit & push folder brandkit/ seperti perubahan kode biasa.
# PERHATIAN: kalau repo GitHub-nya publik, isi Brand kit (desain & logo) ikut bisa dilihat publik.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"
ok()  { printf '    \033[32m✓\033[0m %s\n' "$*"; }
die() { printf '\n\033[31m✗ %s\033[0m\n' "$*"; exit 1; }

[[ -f storage/brandkit.owner || -f storage/owner.key ]] || die "Hanya bisa dijalankan di laptop pemilik (storage/owner.key tidak ada)."
[[ -f storage/brandkit.json ]] || die "Brand kit di laptop ini masih kosong (storage/brandkit.json tidak ada)."
OUT=brandkit
mkdir -p "$OUT/overlays"
cp storage/brandkit.json "$OUT/brandkit.json"
# Gambar yang dipakai Brand kit saja; gambar lama yang sudah tidak dipakai dibuang dari folder kiriman
USED="$(grep -oE '[0-9a-f]{40}\.(png|jpg|webp)' "$OUT/brandkit.json" | sort -u)"
n=0
for f in $USED; do
  [[ -f "previews/overlays/$f" ]] || continue
  [[ -f "$OUT/overlays/$f" ]] || cp "previews/overlays/$f" "$OUT/overlays/$f"
  n=$((n + 1))
done
for f in "$OUT"/overlays/*; do
  [[ -e "$f" ]] || continue
  grep -qx "$(basename "$f")" <<< "$USED" || rm -f -- "$f"
done
kits=$(php -r '$d = json_decode(file_get_contents($argv[1]), true); echo implode(", ", array_column(array_filter($d["kits"] ?? [], fn($k) => empty($k["deleted"])), "name"));' "$OUT/brandkit.json")
ok "Brand kit disalin ke $OUT/ ($n gambar). Akun: ${kits:-–}"
printf '\nLangkah berikutnya: commit & push folder %s/, lalu tim menjalankan bash install/update-mac.sh\n\n' "$OUT"
