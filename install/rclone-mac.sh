#!/bin/bash
# Pasang rclone (untuk "Kirim ke Drive": BisaClip mengunggah clip langsung ke Google Drive). Aman dijalankan ulang.
#   bash install/rclone-mac.sh
# Diunduh dari situs resmi rclone (versi dikunci), dicek checksum SHA256-nya, lalu disimpan di tools/rclone.
set -euo pipefail

VER="v1.76.0"
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DEST="$APP_DIR/tools/rclone"

if [[ -x "$DEST" ]] && "$DEST" version 2>/dev/null | head -1 | grep -q "rclone $VER"; then
  echo "  ✓ rclone $VER sudah terpasang"
  exit 0
fi

case "$(uname -m)" in
  arm64) ARCH="osx-arm64" ;;
  x86_64) ARCH="osx-amd64" ;;
  *) echo "  ! Arsitektur Mac tidak dikenal: $(uname -m)"; exit 1 ;;
esac
ZIP="rclone-$VER-$ARCH.zip"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "  Mengunduh rclone $VER ($ARCH)…"
curl -fsSL -o "$TMP/$ZIP" "https://downloads.rclone.org/$VER/$ZIP"
curl -fsSL -o "$TMP/SHA256SUMS" "https://downloads.rclone.org/$VER/SHA256SUMS"
WANT="$(grep " $ZIP\$" "$TMP/SHA256SUMS" | awk '{print $1}')"
GOT="$(shasum -a 256 "$TMP/$ZIP" | awk '{print $1}')"
if [[ -z "$WANT" || "$WANT" != "$GOT" ]]; then
  echo "  ! Checksum rclone tidak cocok, unduhan dibatalkan."
  exit 1
fi
unzip -q "$TMP/$ZIP" -d "$TMP"
cp "$TMP/rclone-$VER-$ARCH/rclone" "$DEST"
chmod 755 "$DEST"
xattr -d com.apple.quarantine "$DEST" 2>/dev/null || true
echo "  ✓ rclone $VER terpasang. Hubungkan akun Google Drive dari BisaClip: Beranda → Modal & produksi."
