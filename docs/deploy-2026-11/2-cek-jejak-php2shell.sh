#!/bin/bash
# INDAXTC.COM - pencarian jejak webshell / pembobolan (ISU-02, PHP2Shell)
# HANYA MEMBACA. Hanya mencetak NAMA file, bukan isinya.
# Jalankan dari folder Laravel di server (folder yang berisi file "artisan"):
#   bash 2-cek-jejak-php2shell.sh > hasil-jejak.txt 2>&1
# lalu kirim isi hasil-jejak.txt.
#
# Patokan tanggal: deploy terakhir 6 Okt 2026, serangan PHP2Shell mulai 17 Okt 2026.
# File PHP yang berubah setelah 6 Okt tidak otomatis berbahaya, tapi wajib dilihat.

if [ ! -f artisan ]; then echo "STOP: jalankan dari folder yang berisi file artisan"; exit 1; fi
SINCE=2026-10-06
HOME_DIR=$(cd ~ && pwd)
echo "== Lokasi aplikasi: $(pwd)"
echo "== Home akun: $HOME_DIR"
echo

echo "== 1. File PHP yang dibuat/diubah setelah $SINCE (di luar cache view)"
find . \( -path ./node_modules -o -path ./vendor -o -path ./storage/framework -o -path ./bootstrap/cache -o -path ./.git \) -prune -o \
  -type f \( -name "*.php" -o -name "*.phtml" -o -name "*.phar" -o -name "*.php[0-9]" \) -newermt "$SINCE" \
  -printf "%TY-%Tm-%Td %TH:%TM  %8s  %p\n" 2>/dev/null | sort
echo

echo "== 2. File PHP di folder upload dan folder publik (seharusnya hanya public/index.php)"
find storage/app public -type f \( -iname "*.php*" -o -iname "*.phtml" -o -iname "*.phar" -o -iname "*.pht" \) \
  -not -path "public/index.php" -printf "%TY-%Tm-%Td %TH:%TM  %8s  %p\n" 2>/dev/null
echo

echo "== 3. Kode mencurigakan di luar vendor (pola webshell umum)"
grep -rlIE --include="*.php" --include="*.phtml" --include="*.inc" \
  'eval\s*\(\s*(base64_decode|gzinflate|gzuncompress|str_rot13|[$]_(POST|GET|REQUEST|COOKIE))|assert\s*\(\s*[$]_(POST|GET|REQUEST|COOKIE)|(system|exec|passthru|shell_exec|popen|proc_open)\s*\(\s*[$]_(POST|GET|REQUEST|COOKIE)|FilesMan|c99shell|r57shell|WSO [0-9]|b374k' \
  --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=framework --exclude-dir=.git . 2>/dev/null
echo

echo "== 4. File vendor yang berubah setelah $SINCE (vendor normalnya hanya berubah saat composer)"
find vendor -type f -name "*.php" -newermt "$SINCE" -printf "%TY-%Tm-%Td %TH:%TM  %p\n" 2>/dev/null | sort | head -50
echo "(jumlah: $(find vendor -type f -name "*.php" -newermt "$SINCE" 2>/dev/null | wc -l))"
echo

echo "== 5. .htaccess, .user.ini, php.ini (bisa dipakai menyisipkan kode lewat auto_prepend_file)"
find . "$HOME_DIR/public_html" -maxdepth 4 \( -name ".htaccess" -o -name ".user.ini" -o -name "php.ini" \) -not -path "*/vendor/*" -not -path "*/node_modules/*" \
  -printf "%TY-%Tm-%Td %TH:%TM  %p\n" 2>/dev/null | sort -u
grep -rIl "auto_prepend_file\|auto_append_file" --include=".htaccess" --include=".user.ini" --include="php.ini" . "$HOME_DIR/public_html" 2>/dev/null | grep -v vendor | sed 's/^/BERISI auto_prepend\/append: /'
echo

echo "== 6. File PHP di public_html akun yang berubah setelah $SINCE (di luar folder aplikasi)"
APP=$(pwd)
find "$HOME_DIR/public_html" -maxdepth 3 -type f -name "*.php" -newermt "$SINCE" -printf "%TY-%Tm-%Td %TH:%TM  %p\n" 2>/dev/null | grep -v "^.*  $APP/" | sort | head -50
echo

echo "== 7. Akun admin yang dibuat setelah $SINCE"
timeout 30 php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (App\Models\User::where("role","admin")->get(["id","email","created_at"]) as $u) { echo $u->id."  ".$u->created_at."  ".$u->email.PHP_EOL; }' < /dev/null 2>&1 | head -20
echo

echo "== 8. Cron (penyerang sering memasang cron agar webshell muncul lagi)"
timeout 10 crontab -l < /dev/null 2>&1 | sed 's/^/cron: /'
echo
echo "== Selesai. Tidak ada file yang diubah."
