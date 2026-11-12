#!/bin/bash
# INDAXTC.COM - deploy paket perbaikan v2 (@@STAMP@@)
# Isi: 11 perbaikan November 2026 + ISU-12 (health check /up) + ISU-01 (.user.ini)
# Dibuat otomatis oleh build-paket.py; jangan edit daftar sidik dengan tangan.
#
# Cara pakai (di folder Laravel server, folder yang berisi file "artisan"):
#   bash 3-deploy.sh
# File @@PKG@@ dan 2-cek-jejak-php2shell.sh harus ada di folder yang sama.
#
# Urutan kerja, berhenti otomatis kalau ada langkah yang gagal:
#   1. Cek jejak webshell. Ada file PHP asing / kode mencurigakan: STOP.
#   2. Pastikan file di server = kode yang kita kenal (beda: STOP, tidak ada yang diubah)
#   3. Backup file yang akan ditimpa + backup database
#   4. Pasang paket, .user.ini, migrasi database, bersihkan cache
#   5. Verifikasi
# Semua backup dan hasil disimpan di ~/backup-indaxtc-<waktu>/ (di luar folder web).
# Untuk membatalkan: bash ~/backup-indaxtc-<waktu>/rollback.sh
#
# Pilihan:
#   JEJAK_OK=1        lanjut walau cek jejak ada temuan (hanya setelah temuan dicek developer)
#   SKIP_DB_BACKUP=1  lewati backup database (pastikan sudah backup lewat hPanel)

set -u
PKG=@@PKG@@
MIG=2026_11_02_000000_fix_fast_trades_payout_precision_and_expiry
USERINI_LINE='@@USERINI@@'
APP=$(pwd)
TS=$(date +%Y%m%d-%H%M%S)
BK="$HOME/backup-indaxtc-$TS"

stop() { echo; echo "!! STOP: $1"; echo "!! Website tidak diubah setelah titik ini. Kirim seluruh tampilan layar ini ke developer."; exit 1; }
step() { echo; echo "=================================================="; echo "== $1"; echo "=================================================="; }
art()  { timeout "${2:-120}" php artisan $1 --no-ansi < /dev/null 2>&1; }

[ -f artisan ] || stop "jalankan dari folder yang berisi file artisan (sekarang di $APP)"
[ -f "$PKG" ]  || stop "file $PKG tidak ditemukan di $APP"
[ -f 2-cek-jejak-php2shell.sh ] || stop "file 2-cek-jejak-php2shell.sh tidak ditemukan di $APP"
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
bash 2-cek-jejak-php2shell.sh > "$BK/hasil-jejak.txt" 2>&1
echo "Hasil lengkap: $BK/hasil-jejak.txt"
section() { awk -v s="== $1." -v e="== $2." 'index($0,s)==1{f=1;next} index($0,e)==1{f=0} f && NF' "$BK/hasil-jejak.txt"; }
TEMUAN=$( { section 2 3; section 3 4; grep '^BERISI auto_' "$BK/hasil-jejak.txt"; } )
echo "-- Akun admin dan cron (periksa manual, pastikan semua dikenal):"
section 7 8 | sed 's/^/   /'
section 8 'Selesai' | sed 's/^/   /'
if [ -n "$TEMUAN" ]; then
  echo "-- TEMUAN (file PHP di folder upload/publik, kode mencurigakan, atau auto_prepend):"
  echo "$TEMUAN" | sed 's/^/   /'
  [ "${JEJAK_OK:-0}" = "1" ] || stop "cek jejak menemukan hal di atas. Developer cek dulu; bila aman jalankan: JEJAK_OK=1 bash 3-deploy.sh"
  echo "JEJAK_OK=1: lanjut atas keputusan developer."
else
  echo "Tidak ada file PHP asing, kode mencurigakan, maupun auto_prepend."
fi

# ---------------------------------------------------------------
step "2/5 Cocokkan file server dengan kode yang kita kenal"
# kolom: sidik-lama[,sidik-v1]  sidik-baru  path   ("-" = file belum ada)
# Sidik dihitung setelah CRLF dibuang, jadi beda akhir baris tidak dihitung beda.
LIST=$(cat <<'LIST'
@@LIST@@
LIST
)
old=0; new=0; bad=0; EXISTING=(); CREATED=()
while read -r known h_new path; do
  if [ -f "$path" ]; then
    EXISTING+=("$path")
    h=$(tr -d '\r' < "$path" | md5sum | cut -d' ' -f1)
    if [ "$h" = "$h_new" ]; then new=$((new+1))
    elif [[ ",$known," == *",$h,"* ]]; then old=$((old+1))
    elif [ "$known" = "-" ] && [ "$path" = "public/favicon.ico" ]; then old=$((old+1))   # favicon lama boleh apa saja
    else echo "BEDA  $path"; bad=$((bad+1)); fi
  elif [[ ",$known," == *",-,"* ]]; then old=$((old+1)); CREATED+=("$path")
  else echo "TIDAK ADA  $path"; bad=$((bad+1)); fi
done <<< "$LIST"
echo "Kode lama=$old  Sudah versi baru=$new  Tidak dikenal=$bad"
[ "$bad" -eq 0 ] || stop "ada $bad file di server yang berbeda dari kode yang kita kenal. Bisa jadi ada perubahan dari developer lain atau penyusup; jangan ditimpa sebelum dicek."

# ---------------------------------------------------------------
step "3/5 Backup"
tar -czf "$BK/file-lama.tar.gz" "${EXISTING[@]}" .env 2>/dev/null || stop "backup file gagal"
echo "File lama  : $BK/file-lama.tar.gz ($(du -h "$BK/file-lama.tar.gz" | cut -f1))"
printf '%s\n' "${CREATED[@]}" > "$BK/file-baru.txt"

envval() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/" -e 's/\r$//'; }
DB_HOST=$(envval DB_HOST); DB_PORT=$(envval DB_PORT); DB_DATABASE=$(envval DB_DATABASE); DB_USERNAME=$(envval DB_USERNAME)
if [ "${SKIP_DB_BACKUP:-0}" = "1" ]; then
  echo "Database   : DILEWATI (SKIP_DB_BACKUP=1, pastikan sudah backup lewat hPanel)"
else
  command -v mysqldump >/dev/null || stop "mysqldump tidak ada. Backup database lewat hPanel > Database > phpMyAdmin/Backup, lalu jalankan: SKIP_DB_BACKUP=1 bash 3-deploy.sh"
  MYSQL_PWD=$(envval DB_PASSWORD) timeout 600 mysqldump --single-transaction --no-tablespaces --routines \
    -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "$DB_USERNAME" "$DB_DATABASE" < /dev/null 2> "$BK/mysqldump-error.txt" | gzip > "$BK/database.sql.gz"
  [ "${PIPESTATUS[0]}" -eq 0 ] || { cat "$BK/mysqldump-error.txt"; stop "backup database gagal (lihat pesan di atas). Bisa backup lewat hPanel lalu jalankan: SKIP_DB_BACKUP=1 bash 3-deploy.sh"; }
  gzip -dc "$BK/database.sql.gz" | tail -1 | grep -q "Dump completed" || stop "backup database tidak lengkap (tidak ada penanda 'Dump completed')"
  echo "Database   : $BK/database.sql.gz ($(du -h "$BK/database.sql.gz" | cut -f1))"
fi

# Folder web publik terpisah dari APP/public? (pola umum Hostinger: public_html berisi isi folder public)
WEBROOT=""
for d in "$APP/../public_html" "$HOME/domains/indaxtc.com/public_html" "$HOME/public_html"; do
  [ -d "$d" ] || continue
  [ "$(cd "$d" && pwd -P)" = "$(cd public && pwd -P)" ] && break
  if [ -f "$d/index.php" ] && grep -q "bootstrap/app.php" "$d/index.php" 2>/dev/null; then WEBROOT=$(cd "$d" && pwd -P); break; fi
done
INIS=("$APP/public/.user.ini")
if [ -n "$WEBROOT" ]; then
  echo "Folder web : $WEBROOT (terpisah, favicon dan .user.ini ikut dipasang di sini)"
  [ -f "$WEBROOT/favicon.ico" ] && cp -p "$WEBROOT/favicon.ico" "$BK/webroot-favicon.ico"
  INIS+=("$WEBROOT/.user.ini")
fi
: > "$BK/user-ini.txt"
for i in "${!INIS[@]}"; do
  f=${INIS[$i]}
  if [ -f "$f" ]; then cp -p "$f" "$BK/user-ini-$i"; echo "$f|$BK/user-ini-$i" >> "$BK/user-ini.txt"
  else echo "$f|" >> "$BK/user-ini.txt"; fi
done

CACHED=0
[ -f bootstrap/cache/config.php ] && CACHED=1
echo "Cache konfigurasi aktif sebelum deploy: $([ $CACHED = 1 ] && echo ya || echo tidak)"
MIG_RAN=0
art migrate:status 60 | grep "$MIG" | grep -qi ran && MIG_RAN=1
echo "Migrasi $MIG sudah jalan sebelumnya: $([ $MIG_RAN = 1 ] && echo ya || echo belum)"

cat > "$BK/rollback.sh" <<ROLLBACK
#!/bin/bash
# Kembalikan ke kondisi sebelum deploy $TS
cd "$APP" || exit 1
echo "Mengembalikan file..."
if [ "$MIG_RAN" = 0 ]; then
  timeout 120 php artisan migrate:rollback --no-ansi --path=database/migrations/$MIG.php --force < /dev/null
fi
while read -r f; do [ -n "\$f" ] && rm -f "\$f"; done < "$BK/file-baru.txt"
tar -xzf "$BK/file-lama.tar.gz" --exclude=.env
[ -n "$WEBROOT" ] && [ -f "$BK/webroot-favicon.ico" ] && cp -p "$BK/webroot-favicon.ico" "$WEBROOT/favicon.ico"
while IFS='|' read -r ini saved; do
  if [ -n "\$saved" ]; then cp -p "\$saved" "\$ini"; else rm -f "\$ini"; fi
done < "$BK/user-ini.txt"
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
echo "@@COUNT@@ file terpasang."

# .user.ini: pengaturan lain milik server tetap dipertahankan
KEY=${USERINI_LINE%%=*}; KEY=${KEY%% }
for f in "${INIS[@]}"; do
  if [ -f "$f" ] && grep -qE "^[[:space:]]*${KEY//./\\.}[[:space:]]*=" "$f"; then
    sed -i -E "s|^[[:space:]]*${KEY//./\\.}[[:space:]]*=.*|$USERINI_LINE|" "$f"
  else
    { [ -s "$f" ] && [ -n "$(tail -c1 "$f")" ] && echo; echo "; ISU-01 PHP2Shell (CVE-2026-115560)"; echo "$USERINI_LINE"; } >> "$f"
  fi
  echo ".user.ini : $f"
done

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
chk "migrasi tercatat"            "art migrate:status | grep $MIG | grep -qi ran"
chk "rute file privat terdaftar"  "art 'route:list --name=files.secure' | grep -q secure-files"
chk "rute file publik terdaftar"  "art 'route:list --name=files.serve' | grep -q files.serve"
chk "aplikasi bisa dimuat"        "art about | grep -qi environment"
chk "heartbeat terjadwal"         "art schedule:list | grep -q health:scheduler-heartbeat"
URL=$(envval APP_URL)
if command -v curl >/dev/null && [ -n "$URL" ]; then
  H=$(curl -sI --max-time 20 "$URL/?v=$TS" 2>/dev/null)
  chk "website merespons"         "echo \"\$H\" | head -1 | grep -qE ' (200|301|302)'"
  chk "header keamanan aktif"     "echo \"\$H\" | grep -qi '^x-frame-options'"
  # Di production /up baru 200 setelah cron menulis heartbeat (paling lama ~1 menit).
  UP=000
  for i in 1 2 3 4 5; do
    UP=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$URL/up" 2>/dev/null)
    [ "$UP" = 200 ] && break
    echo "   /up = $UP, tunggu cron menulis heartbeat ($i/5)..."; sleep 30
  done
  chk "/up sehat (database + cron)" "[ '$UP' = 200 ]"
fi

step "Cron Laravel (proses latar: settle fast trade, harga, heartbeat /up)"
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
echo "Masih harus manual di hPanel: matikan expose_php (Konfigurasi PHP)."
echo "Hapus file unggahan dari folder aplikasi: rm $APP/$PKG $APP/1-cek-server.sh $APP/2-cek-jejak-php2shell.sh $APP/3-deploy.sh"
echo "=================================================="
