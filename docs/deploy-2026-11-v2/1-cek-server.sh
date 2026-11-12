#!/bin/bash
# INDAXTC.COM - pengecekan server SEBELUM deploy paket v2 (2026-11-12)
# HANYA MEMBACA. Tidak mengubah, memindah, atau menghapus file apa pun.
# Jalankan dari folder Laravel di server (folder yang berisi file "artisan"):
#   bash 1-cek-server.sh > hasil-cek.txt 2>&1
# lalu kirim isi hasil-cek.txt.
# Dibuat otomatis oleh build-paket.py; jangan edit daftar sidik dengan tangan.

if [ ! -f artisan ]; then echo "STOP: jalankan dari folder yang berisi file artisan"; exit 1; fi
echo "== Lokasi: $(pwd)"
echo "== PHP CLI: $(timeout 20 php -v < /dev/null 2>/dev/null | head -1)"
echo "== Laravel: $(timeout 30 php artisan --version < /dev/null 2>/dev/null)"
echo

echo "== A. File di server dibanding kode yang kita kenal (harus tidak ada BEDA)"
# kolom: sidik-lama[,sidik-v1]  sidik-baru  path   ("-" = file belum ada)
old=0; new=0; bad=0
while read -r known h_new path; do
  if [ -f "$path" ]; then
    h=$(tr -d '\r' < "$path" | md5sum | cut -d' ' -f1)
    if [ "$h" = "$h_new" ]; then new=$((new+1))
    elif [[ ",$known," == *",$h,"* ]]; then old=$((old+1))
    elif [ "$known" = "-" ] && [ "$path" = "public/favicon.ico" ]; then old=$((old+1))
    else echo "BEDA       $path"; bad=$((bad+1)); fi
  elif [[ ",$known," == *",-,"* ]]; then old=$((old+1))
  else echo "TIDAK ADA  $path"; bad=$((bad+1)); fi
done <<'LIST'
- ac02756151ca44ef1850009a3407b94b app/Http/Controllers/StorageFileController.php
791d7bff54b923f057e4f0beb6e942da 817b86b378790f5ae124670c4dfa6f44 app/Http/Controllers/User/WithdrawalPasswordController.php
- fead58e09da3ab0788cd769080db8c5d app/Http/Middleware/SecurityHeaders.php
- 2a82c1d99095dfcce2ea376d272ba19d app/Listeners/CheckApplicationHealth.php
5a34f074928e3783c7ef047856fe4781 14e9f5a87652cbe80cbe75d34f7e740a app/Models/ChatMessage.php
3ae4d2efb26ddf66071932e3087edec3 3d896c1cb980a0a9400ebc09a9ede3bb app/Models/Deposit.php
0dd5db20eb856e1935d3febf082bdd65 c2daad4fe9635eb515f9de71ed561fe3 app/Models/FastTrade.php
9faa92246673291bc44c11c83c9ae43e 1e79a6fa89aaaf13349871960d6d368a app/Models/KycSubmission.php
a736c1d8041c429acb2fad6315d7ba8c bffd90585c9374651bc72afe944f3532 app/Models/Withdrawal.php
f197bfdeab4b3d29eec25f716b434aaf 01b1ab9299fd74d93ac46f8c66e19c8f app/Providers/AppServiceProvider.php
b1f5bd92c415338112239cee7946ce21 605285e65d6ad828ef1d0311d6ab3a78 app/Services/MarketData/IndodaxMarketDataProvider.php
d69e8c7f29d54a8f1ab97e223c631a17 26c81dab61957e9669e2d1ff47d866c0 app/Services/Trading/FastTradingService.php
2277dead262ef1667a7c1eb5a33f6343 e030c69549e49df5287ca3e85ba4ed87 app/Services/Trading/TradingService.php
62096b83a6c9a3e05275d7d85a7815e8 fa239e22561b9e73078fc1068e781129 app/Services/Withdrawal/WithdrawalService.php
- e4f9d4dd3b3ab07ffb584af53975a3f2 app/Support/WithdrawalPinGuard.php
a7ee78a3a25c68ae9e8a0aa0f6b798da 73bb09d6d5508be86938701406d7fa04 app/Support/helpers.php
dadfd9b27052d3c29567965f4f574bb2 f6f556aea44e63f6d14ae9bbab5bd9d7 bootstrap/app.php
3c026898e43af5a658ca6d7b77f85368 f5192a1e99e9af46ef2f7b2926178620 config/app.php
- 03278239226846c0ae29e6bf20b437e4 database/migrations/2026_11_02_000000_fix_fast_trades_payout_precision_and_expiry.php
d41d8cd98f00b204e9800998ecf8427e 29e1cb247d5543b29baee6778bdd5cd2 public/favicon.ico
e0a5a9576739449385030da9f1669a64,b0a81052ba87d5ce427d8534e6f2324b ede606e72fe1a12380fde863ef0eb3a0 resources/views/cara-kerja.blade.php
9a8785d54a90c6431a75c1071476ec3e,5c00f1aa605bdee2e6787ce70ee7ded7 6759e9012010ae4e4b58ff6da61bb3dc resources/views/components/app-logo.blade.php
f10506dc1eb85fdf4563bbd61522fc02 9ba6da3fc656077633492a89dc31a88d resources/views/components/auth-split-layout.blade.php
3c0d5488e3aaa3110baca93884a475fa,51968eb9bb40438fce12946c76326671 6c245d720baf52c2753beb1f433d8384 resources/views/fitur.blade.php
23af3b8e57aa74893ca722be58ddd268,56d5041bd206a93360a99ca4a80c85f3 365a617420a48a0a01cef15ff536659b resources/views/landing.blade.php
a5bbca98149f3722620c989c7d228f75 115850eeaaff22b2f0eb14a62330c73b resources/views/layouts/admin.blade.php
07bb6201d7f161c7509df20095f399a4 02fb62cacff39afd8f7a3f5c58654f6c resources/views/layouts/app.blade.php
5734504232300870004dfe75b04d67c0 3a5b8448fc41a4639be0a4283c1ea3f8 resources/views/layouts/guest.blade.php
a7c5acecf0256d19d101684bb8ac23c7 df714917f27796ef84f89c254621c5ff resources/views/layouts/users.blade.php
d89062f4a1d0369dccf088a2b52187e5,ba4666ba91789b1daeb25b3a47950385 805519fd55a94b4654c31f52099ce0cc resources/views/partials/guest-footer.blade.php
9f7fda29998c46b2c07e6c44066a5049,3f8269d7e75ad6d87d354037333b5e9f 5973b3e12baf8b9c442f4c2fde6ae2ee resources/views/partials/guest-navbar.blade.php
534242233de84db843d9923e75d075c6,04c5d01cdbb4adc3310a3cdd6c1060f5 0e4872583ebdc6ae6ca36c7fb1a96a5a resources/views/pasar.blade.php
97c30e278753e0bb4a5c80655c834ae7,738aa8383035eed3e844bb30dfc32940 2b564258a351d2ee78d3856ffd6daae1 resources/views/trading.blade.php
53f45326859326ca20be8bb5e1571e50 2904fea84e7dc6c17d58c24c6a20ff8e resources/views/welcome.blade.php
6c729eca7ae8a73b376ff9a8238ec53f,7a37965e1a6074e5d9615192dd42a501 e4d9e858a6ca380fafeae4e9cb46174b routes/console.php
94214ce16b598f94e5cc2ce67a20fcb8 bc2f6bbd88cfdcfe4105427d64c40c00 routes/web.php
LIST
echo "Ringkasan: kode lama=$old  sudah versi baru=$new  tidak dikenal=$bad"
echo

echo "== B. .user.ini (ISU-01)"
for f in public/.user.ini "$HOME/public_html/.user.ini" "$HOME/domains/indaxtc.com/public_html/.user.ini"; do
  [ -f "$f" ] && { echo "ADA  $f:"; sed 's/^/     /' "$f"; } || echo "tidak ada  $f"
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
echo

echo "== E. Cron dan proses latar"
timeout 10 crontab -l < /dev/null 2>/dev/null | grep -v '^#' | sed 's/^/cron: /'
ps aux 2>/dev/null | grep -E "artisan (schedule|queue|reverb)" | grep -v grep | awk '{$1=$2=$3=$4=$5=$6=$7=$8=$9=$10=""; print "proses:" $0}'
echo
echo "== Selesai. Tidak ada file yang diubah."
