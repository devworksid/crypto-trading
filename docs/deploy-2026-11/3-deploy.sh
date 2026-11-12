#!/bin/bash
# INDAXTC.COM - deploy paket perbaikan 2 Nov 2026 (11 isu)
#
# Cara pakai (di folder Laravel server, folder yang berisi file "artisan"):
#   bash 3-deploy.sh
# File 3-paket-perbaikan-2026-11-02.zip harus ada di folder yang sama.
#
# Urutan kerja, berhenti otomatis kalau ada langkah yang gagal:
#   1. Cek jejak webshell (hanya membaca, hasil disimpan)
#   2. Pastikan file di server = kode lama yang kita kenal (kalau beda: STOP, tidak ada yang diubah)
#   3. Backup file yang akan ditimpa + backup database
#   4. Pasang paket, migrasi database, bersihkan cache
#   5. Verifikasi
# Semua backup dan hasil disimpan di ~/backup-indaxtc-<waktu>/ (di luar folder web).
# Untuk membatalkan: bash ~/backup-indaxtc-<waktu>/rollback.sh

set -u
PKG=3-paket-perbaikan-2026-11-02.zip
APP=$(pwd)
TS=$(date +%Y%m%d-%H%M%S)
BK="$HOME/backup-indaxtc-$TS"

stop() { echo; echo "!! STOP: $1"; echo "!! Website tidak diubah setelah titik ini. Kirim seluruh tampilan layar ini ke developer."; exit 1; }
step() { echo; echo "=================================================="; echo "== $1"; echo "=================================================="; }
art()  { timeout "${2:-120}" php artisan $1 --no-ansi < /dev/null 2>&1; }

[ -f artisan ] || stop "jalankan dari folder yang berisi file artisan (sekarang di $APP)"
[ -f "$PKG" ]  || stop "file $PKG tidak ditemukan di $APP"
command -v php >/dev/null || stop "perintah php tidak ditemukan"
mkdir -p "$BK" || stop "tidak bisa membuat folder backup $BK"
chmod 700 "$BK"
exec > >(tee -a "$BK/log-deploy.txt") 2>&1

echo "Aplikasi : $APP"
echo "Backup   : $BK"
echo "PHP      : $(timeout 20 php -v < /dev/null 2>/dev/null | head -1)"
echo "Laravel  : $(art --version 30)"

# ---------------------------------------------------------------
step "1/5 Cek jejak webshell (hanya membaca)"
if [ -f 2-cek-jejak-php2shell.sh ]; then
  bash 2-cek-jejak-php2shell.sh > "$BK/hasil-jejak.txt" 2>&1
  echo "Hasil disimpan di $BK/hasil-jejak.txt (dibahas bersama developer)."
else
  echo "Lewati: 2-cek-jejak-php2shell.sh tidak ada di folder ini."
fi

# ---------------------------------------------------------------
step "2/5 Cocokkan file server dengan kode lama"
# kolom: md5-lama  md5-baru  path   (md5-lama "-" = file baru)
# Sidik dihitung setelah CRLF dibuang, jadi beda akhir baris tidak dihitung beda.
LIST=$(cat <<'LIST'
- ac02756151ca44ef1850009a3407b94b app/Http/Controllers/StorageFileController.php
791d7bff54b923f057e4f0beb6e942da 817b86b378790f5ae124670c4dfa6f44 app/Http/Controllers/User/WithdrawalPasswordController.php
- fead58e09da3ab0788cd769080db8c5d app/Http/Middleware/SecurityHeaders.php
5a34f074928e3783c7ef047856fe4781 14e9f5a87652cbe80cbe75d34f7e740a app/Models/ChatMessage.php
3ae4d2efb26ddf66071932e3087edec3 3d896c1cb980a0a9400ebc09a9ede3bb app/Models/Deposit.php
0dd5db20eb856e1935d3febf082bdd65 c2daad4fe9635eb515f9de71ed561fe3 app/Models/FastTrade.php
9faa92246673291bc44c11c83c9ae43e 1e79a6fa89aaaf13349871960d6d368a app/Models/KycSubmission.php
a736c1d8041c429acb2fad6315d7ba8c bffd90585c9374651bc72afe944f3532 app/Models/Withdrawal.php
b1f5bd92c415338112239cee7946ce21 605285e65d6ad828ef1d0311d6ab3a78 app/Services/MarketData/IndodaxMarketDataProvider.php
d69e8c7f29d54a8f1ab97e223c631a17 26c81dab61957e9669e2d1ff47d866c0 app/Services/Trading/FastTradingService.php
2277dead262ef1667a7c1eb5a33f6343 e030c69549e49df5287ca3e85ba4ed87 app/Services/Trading/TradingService.php
62096b83a6c9a3e05275d7d85a7815e8 fa239e22561b9e73078fc1068e781129 app/Services/Withdrawal/WithdrawalService.php
a7ee78a3a25c68ae9e8a0aa0f6b798da 73bb09d6d5508be86938701406d7fa04 app/Support/helpers.php
- e4f9d4dd3b3ab07ffb584af53975a3f2 app/Support/WithdrawalPinGuard.php
dadfd9b27052d3c29567965f4f574bb2 f6f556aea44e63f6d14ae9bbab5bd9d7 bootstrap/app.php
- 03278239226846c0ae29e6bf20b437e4 database/migrations/2026_11_02_000000_fix_fast_trades_payout_precision_and_expiry.php
- 29e1cb247d5543b29baee6778bdd5cd2 public/favicon.ico
e0a5a9576739449385030da9f1669a64 b0a81052ba87d5ce427d8534e6f2324b resources/views/cara-kerja.blade.php
9a8785d54a90c6431a75c1071476ec3e 5c00f1aa605bdee2e6787ce70ee7ded7 resources/views/components/app-logo.blade.php
f10506dc1eb85fdf4563bbd61522fc02 9ba6da3fc656077633492a89dc31a88d resources/views/components/auth-split-layout.blade.php
3c0d5488e3aaa3110baca93884a475fa 51968eb9bb40438fce12946c76326671 resources/views/fitur.blade.php
23af3b8e57aa74893ca722be58ddd268 56d5041bd206a93360a99ca4a80c85f3 resources/views/landing.blade.php
a5bbca98149f3722620c989c7d228f75 115850eeaaff22b2f0eb14a62330c73b resources/views/layouts/admin.blade.php
07bb6201d7f161c7509df20095f399a4 02fb62cacff39afd8f7a3f5c58654f6c resources/views/layouts/app.blade.php
5734504232300870004dfe75b04d67c0 3a5b8448fc41a4639be0a4283c1ea3f8 resources/views/layouts/guest.blade.php
a7c5acecf0256d19d101684bb8ac23c7 df714917f27796ef84f89c254621c5ff resources/views/layouts/users.blade.php
d89062f4a1d0369dccf088a2b52187e5 ba4666ba91789b1daeb25b3a47950385 resources/views/partials/guest-footer.blade.php
9f7fda29998c46b2c07e6c44066a5049 3f8269d7e75ad6d87d354037333b5e9f resources/views/partials/guest-navbar.blade.php
534242233de84db843d9923e75d075c6 04c5d01cdbb4adc3310a3cdd6c1060f5 resources/views/pasar.blade.php
97c30e278753e0bb4a5c80655c834ae7 738aa8383035eed3e844bb30dfc32940 resources/views/trading.blade.php
53f45326859326ca20be8bb5e1571e50 2904fea84e7dc6c17d58c24c6a20ff8e resources/views/welcome.blade.php
6c729eca7ae8a73b376ff9a8238ec53f 7a37965e1a6074e5d9615192dd42a501 routes/console.php
94214ce16b598f94e5cc2ce67a20fcb8 bc2f6bbd88cfdcfe4105427d64c40c00 routes/web.php
LIST
)
old=0; new=0; bad=0; EXISTING=()
while read -r h_old h_new path; do
  if [ -f "$path" ]; then
    EXISTING+=("$path")
    h=$(tr -d '\r' < "$path" | md5sum | cut -d' ' -f1)
    if [ "$h" = "$h_new" ]; then new=$((new+1))
    elif [ "$h" = "$h_old" ]; then old=$((old+1))
    elif [ "$h_old" = "-" ] && [ "$path" = "public/favicon.ico" ]; then old=$((old+1))   # favicon lama boleh apa saja
    else echo "BEDA  $path"; bad=$((bad+1)); fi
  elif [ "$h_old" = "-" ]; then old=$((old+1))
  else echo "TIDAK ADA  $path"; bad=$((bad+1)); fi
done <<< "$LIST"
echo "Kode lama=$old  Sudah versi baru=$new  Tidak dikenal=$bad"
[ "$bad" -eq 0 ] || stop "ada $bad file di server yang berbeda dari kode yang kita kenal. Bisa jadi ada perubahan dari developer lain atau penyusup; jangan ditimpa sebelum dicek."

# ---------------------------------------------------------------
step "3/5 Backup"
tar -czf "$BK/file-lama.tar.gz" "${EXISTING[@]}" .env 2>/dev/null || stop "backup file gagal"
echo "File lama  : $BK/file-lama.tar.gz ($(du -h "$BK/file-lama.tar.gz" | cut -f1))"

envval() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/" -e 's/\r$//'; }
DB_HOST=$(envval DB_HOST); DB_PORT=$(envval DB_PORT); DB_DATABASE=$(envval DB_DATABASE); DB_USERNAME=$(envval DB_USERNAME)
if [ "${SKIP_DB_BACKUP:-0}" = "1" ]; then
  echo "Database   : DILEWATI (SKIP_DB_BACKUP=1, pastikan sudah backup lewat hPanel)"
else
  command -v mysqldump >/dev/null || stop "mysqldump tidak ada. Backup database lewat hPanel > Database > phpMyAdmin/Backup, lalu jalankan: SKIP_DB_BACKUP=1 bash 3-deploy.sh"
  MYSQL_PWD=$(envval DB_PASSWORD) timeout 600 mysqldump --single-transaction --no-tablespaces --routines \
    -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "$DB_USERNAME" "$DB_DATABASE" < /dev/null 2> "$BK/mysqldump-error.txt" | gzip > "$BK/database.sql.gz"
  [ "${PIPESTATUS[0]}" -eq 0 ] || { cat "$BK/mysqldump-error.txt"; stop "backup database gagal (lihat pesan di atas). Bisa backup lewat hPanel lalu jalankan: SKIP_DB_BACKUP=1 bash 3-deploy.sh"; }
  echo "Database   : $BK/database.sql.gz ($(du -h "$BK/database.sql.gz" | cut -f1))"
fi

# Folder web publik terpisah dari APP/public? (pola umum Hostinger: public_html berisi isi folder public)
WEBROOT=""
for d in "$APP/../public_html" "$HOME/domains/indaxtc.com/public_html" "$HOME/public_html"; do
  [ -d "$d" ] || continue
  [ "$(cd "$d" && pwd -P)" = "$(cd public && pwd -P)" ] && break
  if [ -f "$d/index.php" ] && grep -q "bootstrap/app.php" "$d/index.php" 2>/dev/null; then WEBROOT=$(cd "$d" && pwd -P); break; fi
done
if [ -n "$WEBROOT" ]; then
  echo "Folder web : $WEBROOT (terpisah, favicon akan disalin juga ke sini)"
  [ -f "$WEBROOT/favicon.ico" ] && cp -p "$WEBROOT/favicon.ico" "$BK/webroot-favicon.ico"
fi

CACHED=0
[ -f bootstrap/cache/config.php ] && CACHED=1
echo "Cache konfigurasi aktif sebelum deploy: $([ $CACHED = 1 ] && echo ya || echo tidak)"

cat > "$BK/rollback.sh" <<ROLLBACK
#!/bin/bash
# Kembalikan ke kondisi sebelum deploy $TS
cd "$APP" || exit 1
echo "Mengembalikan file..."
timeout 120 php artisan migrate:rollback --no-ansi --path=database/migrations/2026_11_02_000000_fix_fast_trades_payout_precision_and_expiry.php --force < /dev/null
rm -f app/Http/Controllers/StorageFileController.php app/Http/Middleware/SecurityHeaders.php app/Support/WithdrawalPinGuard.php database/migrations/2026_11_02_000000_fix_fast_trades_payout_precision_and_expiry.php
tar -xzf "$BK/file-lama.tar.gz" --exclude=.env
[ -n "$WEBROOT" ] && [ -f "$BK/webroot-favicon.ico" ] && cp -p "$BK/webroot-favicon.ico" "$WEBROOT/favicon.ico"
timeout 120 php artisan optimize:clear --no-ansi < /dev/null
[ "$CACHED" = 1 ] && timeout 120 php artisan optimize --no-ansi < /dev/null
echo "Selesai. Database lengkap ada di $BK/database.sql.gz bila perlu dipulihkan manual."
ROLLBACK
chmod 700 "$BK/rollback.sh"
echo "Rollback   : bash $BK/rollback.sh"

# ---------------------------------------------------------------
step "4/5 Pasang paket"
if command -v unzip >/dev/null; then
  unzip -oq "$PKG" -d "$APP" || stop "gagal membuka paket"
else
  php -r '$z=new ZipArchive; if($z->open($argv[1])!==true||!$z->extractTo($argv[2])) exit(1);' "$PKG" "$APP" < /dev/null || stop "gagal membuka paket"
fi
[ -n "$WEBROOT" ] && cp -p public/favicon.ico "$WEBROOT/favicon.ico"
echo "33 file terpasang."

fail=0
echo "-- migrasi database"
art "migrate --force" 300 || fail=1
echo "-- bersihkan cache"
art optimize:clear || fail=1
if [ "$CACHED" = 1 ]; then
  echo "-- buat ulang cache"
  art optimize || { echo "Cache gagal dibuat, dibiarkan tanpa cache (website tetap jalan)."; art optimize:clear >/dev/null; }
fi
if [ "$fail" = 1 ]; then
  echo; echo "!! Ada langkah yang gagal. Mengembalikan kondisi lama..."
  bash "$BK/rollback.sh"
  stop "deploy dibatalkan dan sudah dikembalikan. Kirim tampilan layar ini ke developer."
fi

# ---------------------------------------------------------------
step "5/5 Verifikasi"
ok=0; tot=0
chk() { tot=$((tot+1)); if eval "$2" >/dev/null 2>&1; then echo "OK    $1"; ok=$((ok+1)); else echo "GAGAL $1"; fi; }
chk "migrasi tercatat"            "art migrate:status | grep 2026_11_02_000000 | grep -qi ran"
chk "rute file privat terdaftar"  "art 'route:list --name=files.secure' | grep -q secure-files"
chk "rute file publik terdaftar"  "art 'route:list --name=files.serve' | grep -q files.serve"
chk "aplikasi bisa dimuat"        "art about | grep -qi environment"
URL=$(envval APP_URL)
if command -v curl >/dev/null && [ -n "$URL" ]; then
  H=$(curl -sI --max-time 20 "$URL/?v=$TS" 2>/dev/null)
  chk "website merespons"         "echo \"\$H\" | head -1 | grep -qE ' (200|301|302)'"
  chk "header keamanan aktif"     "echo \"\$H\" | grep -qi '^x-frame-options'"
fi

step "Cron Laravel (proses latar: settle fast trade, harga, dll.)"
if timeout 10 crontab -l < /dev/null 2>/dev/null | grep -q "schedule:run"; then
  echo "Sudah ada cron schedule:run:"
  timeout 10 crontab -l < /dev/null 2>/dev/null | grep "schedule:run"
else
  echo "BELUM ADA. Tambahkan di hPanel > Tingkat Lanjut > Cron Job > Kustom, jadwal setiap menit (* * * * *), perintah:"
  echo
  echo "  $(command -v php) $APP/artisan schedule:run >> /dev/null 2>&1"
fi

echo
echo "=================================================="
echo "SELESAI: $ok dari $tot pemeriksaan OK."
echo "Log lengkap: $BK/log-deploy.txt"
echo "Hasil cek webshell: $BK/hasil-jejak.txt"
echo "Batalkan deploy: bash $BK/rollback.sh"
echo "Hapus file unggahan dari folder aplikasi: rm $APP/$PKG $APP/1-cek-server.sh $APP/2-cek-jejak-php2shell.sh $APP/3-deploy.sh"
echo "=================================================="
