#!/usr/bin/env bash
# Update BisaClip ke versi terbaru dari GitHub TANPA menyentuh data di Mac ini.
# Jalankan dari folder aplikasi:   bash install/update-mac.sh
#
# Yang diganti hanya kode aplikasi. Yang tidak disentuh sama sekali:
#   storage/    preset, preset brand, library musik & SFX (daftar), API key, room, project, model AI
#   previews/   file musik, SFX, gambar preset, hasil render
#   downloads/  video unduhan        avatars/   foto
# Brand kit tim (folder brandkit/ dari laptop developer) digabung: akun & template baru ditambahkan.
# Sebelum update, daftar & pengaturan penting (file .json dan .key) dicadangkan ke ~/BisaClip-backup/.
# Setelah kode diperbarui, semua tool (yt-dlp, ffmpeg, deno, whisper, Python + paket OpenCV) ikut di-upgrade ke versi terbaru.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPO=Moover-Studio/bisaclip.id
BRANCH=main

say()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
ok()   { printf '    \033[32m✓\033[0m %s\n' "$*"; }
die()  { printf '\n\033[31m✗ %s\033[0m\n' "$*"; exit 1; }

[[ $EUID -ne 0 ]] || die "Jangan pakai sudo. Jalankan: bash install/update-mac.sh"
[[ -f "$APP_DIR/config.php" ]] || die "Folder aplikasi tidak valid: $APP_DIR"
cd "$APP_DIR"

# Setelah kode diperbarui, skrip ini menjalankan ulang dirinya versi BARU (--lanjut) untuk langkah 3 dst.
# Tanpa ini bash meneruskan salinan lama yang sudah dimuat, jadi langkah baru (mis. Brand kit) baru jalan di update berikutnya.
if [[ "${1:-}" != "--lanjut" ]]; then
# ---------- 1. Cadangan data penting ----------
say "Mencadangkan preset & pengaturan…"
BK="$HOME/BisaClip-backup/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BK"
find storage -maxdepth 1 -type f \( -name '*.json' -o -name '*.key' \) -exec cp -p {} "$BK/" \; 2>/dev/null || true
ok "Cadangan: $BK"

# ---------- 2. Ambil kode terbaru ----------
if [[ -d .git ]] && git remote get-url origin >/dev/null 2>&1; then
  say "Mengambil update lewat git…"
  # Folder data tidak dilacak git (.gitignore), jadi tidak ikut berubah
  git pull --ff-only origin "$BRANCH" || die "Update git gagal (ada perubahan kode lokal?). Data kamu aman; cek dengan: git status"
else
  say "Mengunduh versi terbaru dari GitHub…"
  TMP="$(mktemp -d)"
  trap 'rm -rf "$TMP"' EXIT
  curl -fL --progress-bar -o "$TMP/app.zip" "https://codeload.github.com/$REPO/zip/refs/heads/$BRANCH" \
    || die "Gagal mengunduh. Periksa internet lalu coba lagi."
  unzip -q "$TMP/app.zip" -d "$TMP/x"
  SRC="$(find "$TMP/x" -mindepth 1 -maxdepth 1 -type d | head -1)"
  [[ -f "$SRC/config.php" ]] || die "File unduhan tidak valid."
  # Salin kode saja; folder data & file lokal dikecualikan (tidak ditimpa, tidak dihapus)
  rsync -a \
    --exclude 'storage/' --exclude 'previews/' --exclude 'downloads/' --exclude 'avatars/' \
    --exclude 'tools/superres' --exclude '.git/' --exclude '*.tar.gz' \
    "$SRC/" "$APP_DIR/"
fi
ok "Kode aplikasi diperbarui"
exec bash "$APP_DIR/install/update-mac.sh" --lanjut
fi

# ---------- 3. Pasang kebutuhan baru (kalau ada) & cek ----------
say "Memeriksa kebutuhan aplikasi…"
bash install/setup-mac.sh --no-library

# ---------- 3b. Perbarui semua tool ke versi terbaru ----------
# yt-dlp terutama harus selalu terbaru: YouTube sering berubah, versi lama cepat kena error / blokir "not a bot".
# Gagal di langkah ini tidak menghentikan update (tool versi lama tetap bisa dipakai).
say "Memperbarui tool (yt-dlp, ffmpeg, deno, whisper, python)…"
eval "$(/opt/homebrew/bin/brew shellenv)"
TOOLS=(yt-dlp deno ffmpeg ffmpeg-full whisper-cpp python@3.15)
brew update --quiet >/dev/null 2>&1 || printf '    ! brew update gagal (internet?), memakai daftar versi terakhir\n'
OUT="$(brew outdated --formula --quiet "${TOOLS[@]}" 2>/dev/null || true)"
if [[ -n "$OUT" ]]; then
  # shellcheck disable=SC2086
  brew upgrade --formula $OUT && ok "Diperbarui: $(echo $OUT)" || printf '    ! Sebagian tool gagal diperbarui, coba lagi nanti: brew upgrade %s\n' "$(echo $OUT)"
else
  ok "Semua tool sudah versi terbaru"
fi
ok "yt-dlp $(/opt/homebrew/bin/yt-dlp --version 2>/dev/null || echo '?')"
# Cache yt-dlp (kode pemutar YouTube) dibuang supaya versi baru mulai bersih
rm -rf storage/cache/yt-dlp 2>/dev/null || true

# Paket Python (deteksi wajah & transisi)
if [[ -x storage/venv/bin/pip ]]; then
  if storage/venv/bin/pip install -q --upgrade pip opencv-python-headless numpy fonttools >/dev/null 2>&1; then
    ok "Paket Python diperbarui (OpenCV $(storage/venv/bin/python -c 'import cv2;print(cv2.__version__)' 2>/dev/null || echo '?'))"
  else
    printf '    ! Paket Python gagal diperbarui (versi lama tetap dipakai)\n'
  fi
fi

# ---------- 4. Brand kit tim (folder brandkit/ dari install/publish-brandkit.sh) ----------
if [[ -f brandkit/brandkit.json ]]; then
  say "Memasang Brand kit tim…"
  /Applications/XAMPP/xamppfiles/bin/php install/merge-brandkit.php "$APP_DIR" \
    || printf '    ! Brand kit belum terpasang dari sini; aplikasi akan memasangnya otomatis saat menu Brand kit / editor dibuka\n'
fi

# ---------- 5. rclone untuk "Kirim ke Drive" (upload clip langsung ke Google Drive) ----------
say "Memeriksa rclone (Kirim ke Drive)…"
bash install/rclone-mac.sh || printf '    ! rclone belum terpasang; jalankan: bash install/rclone-mac.sh\n'
