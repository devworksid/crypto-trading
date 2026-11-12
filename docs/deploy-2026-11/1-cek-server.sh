#!/bin/bash
# INDAXTC.COM - pengecekan server SEBELUM deploy perbaikan (2 Nov 2026)
# HANYA MEMBACA. Tidak mengubah, memindah, atau menghapus file apa pun.
# Jalankan dari folder Laravel di server (folder yang berisi file "artisan"):
#   bash 1-cek-server.sh > hasil-cek.txt 2>&1
# lalu kirim isi hasil-cek.txt.

if [ ! -f artisan ]; then echo "STOP: jalankan dari folder yang berisi file artisan"; exit 1; fi
echo "== Lokasi: $(pwd)"
echo "== PHP CLI: $(timeout 20 php -v < /dev/null 2>/dev/null | head -1)"
echo "== Laravel: $(timeout 30 php artisan --version < /dev/null 2>/dev/null)"
echo

echo "== A. Apakah file di server sama dengan kode laptop SEBELUM perbaikan? (harus SAMA semua agar aman ditimpa)"
same=0; diff=0; missing=0
while read -r expected path; do
  if [ ! -f "$path" ]; then echo "TIDAK ADA  $path"; missing=$((missing+1)); continue; fi
  actual=$(tr -d '\r' < "$path" | md5sum | cut -d' ' -f1)
  if [ "$actual" = "$expected" ]; then same=$((same+1)); else echo "BEDA       $path"; diff=$((diff+1)); fi
done <<'LIST'
791d7bff54b923f057e4f0beb6e942da app/Http/Controllers/User/WithdrawalPasswordController.php
5a34f074928e3783c7ef047856fe4781 app/Models/ChatMessage.php
3ae4d2efb26ddf66071932e3087edec3 app/Models/Deposit.php
0dd5db20eb856e1935d3febf082bdd65 app/Models/FastTrade.php
9faa92246673291bc44c11c83c9ae43e app/Models/KycSubmission.php
a736c1d8041c429acb2fad6315d7ba8c app/Models/Withdrawal.php
b1f5bd92c415338112239cee7946ce21 app/Services/MarketData/IndodaxMarketDataProvider.php
d69e8c7f29d54a8f1ab97e223c631a17 app/Services/Trading/FastTradingService.php
2277dead262ef1667a7c1eb5a33f6343 app/Services/Trading/TradingService.php
62096b83a6c9a3e05275d7d85a7815e8 app/Services/Withdrawal/WithdrawalService.php
a7ee78a3a25c68ae9e8a0aa0f6b798da app/Support/helpers.php
dadfd9b27052d3c29567965f4f574bb2 bootstrap/app.php
e0a5a9576739449385030da9f1669a64 resources/views/cara-kerja.blade.php
9a8785d54a90c6431a75c1071476ec3e resources/views/components/app-logo.blade.php
f10506dc1eb85fdf4563bbd61522fc02 resources/views/components/auth-split-layout.blade.php
3c0d5488e3aaa3110baca93884a475fa resources/views/fitur.blade.php
23af3b8e57aa74893ca722be58ddd268 resources/views/landing.blade.php
a5bbca98149f3722620c989c7d228f75 resources/views/layouts/admin.blade.php
07bb6201d7f161c7509df20095f399a4 resources/views/layouts/app.blade.php
5734504232300870004dfe75b04d67c0 resources/views/layouts/guest.blade.php
a7c5acecf0256d19d101684bb8ac23c7 resources/views/layouts/users.blade.php
d89062f4a1d0369dccf088a2b52187e5 resources/views/partials/guest-footer.blade.php
9f7fda29998c46b2c07e6c44066a5049 resources/views/partials/guest-navbar.blade.php
534242233de84db843d9923e75d075c6 resources/views/pasar.blade.php
97c30e278753e0bb4a5c80655c834ae7 resources/views/trading.blade.php
53f45326859326ca20be8bb5e1571e50 resources/views/welcome.blade.php
6c729eca7ae8a73b376ff9a8238ec53f routes/console.php
94214ce16b598f94e5cc2ce67a20fcb8 routes/web.php
LIST
echo "Ringkasan: SAMA=$same BEDA=$diff TIDAK_ADA=$missing"
echo

echo "== B. File baru dari paket (seharusnya belum ada)"
for f in app/Http/Controllers/StorageFileController.php app/Http/Middleware/SecurityHeaders.php app/Support/WithdrawalPinGuard.php database/migrations/2026_11_02_000000_fix_fast_trades_payout_precision_and_expiry.php; do
  [ -f "$f" ] && echo "SUDAH ADA  $f" || echo "belum ada  $f"
done
echo "favicon.ico: $(stat -c %s public/favicon.ico 2>/dev/null || echo tidak ada) byte"
echo

echo "== C. Status migrasi database"
timeout 60 php artisan migrate:status < /dev/null 2>&1 | tail -8
echo

echo "== D. Penyimpanan gambar"
echo "public/storage: $( [ -L public/storage ] && echo "symlink -> $(readlink public/storage)" || ([ -d public/storage ] && echo "folder biasa" || echo "tidak ada"))"
for d in logo assets kyc deposits withdrawals chat payment-methods profile-photos; do
  printf "%-16s total=%-5s kosong=%s\n" "$d" "$(find storage/app/public/$d -type f 2>/dev/null | wc -l)" "$(find storage/app/public/$d -type f -size 0 2>/dev/null | wc -l)"
done
echo "app_logo: $(timeout 30 php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo site_setting("app_logo");' < /dev/null 2>/dev/null)"
echo

echo "== E. Cron dan proses latar"
timeout 10 crontab -l < /dev/null 2>/dev/null | grep -v '^#' | sed 's/^/cron: /'
ps aux 2>/dev/null | grep -E "artisan (schedule|queue|reverb)" | grep -v grep | awk '{$1=$2=$3=$4=$5=$6=$7=$8=$9=$10=""; print "proses:" $0}'
echo
echo "== Selesai. Tidak ada file yang diubah."
