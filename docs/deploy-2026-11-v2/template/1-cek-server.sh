#!/bin/bash
# INDAXTC.COM - pengecekan server SEBELUM deploy paket v2 (@@STAMP@@)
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
@@LIST@@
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
