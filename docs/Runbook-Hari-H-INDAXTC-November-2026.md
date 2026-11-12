# Runbook Hari H — Pemasangan Perbaikan INDAXTC.COM

Pelaksana: Ramdan Suwandi, Sultan Hasibuan
Paket: `docs/deploy-2026-11-v2/` (36 file + `.user.ini`; 11 perbaikan + ISU-12 + ISU-01 + optimasi kecepatan beranda;
399 test lulus; gladi lokal 12 Nov 2026 lulus 6 skenario, diulang setelah optimasi kecepatan). Paket v1 `docs/deploy-2026-11/` **tidak dipakai lagi**.
Paket dibuat ulang dengan: `python -I docs/deploy-2026-11-v2/build-paket.py perf-beranda`

Isi tanggal dan jam sebelum mulai: ____________________ WIB

---

## 0. Persiapan (H-1)

- [ ] Tanggal & jam pemasangan sudah dikonfirmasi klien (disarankan malam, transaksi sepi)
- [ ] Akses hPanel bisa dipakai (login berhasil)
- [ ] Akses SSH bisa dipakai: hPanel > Tingkat Lanjut > Akses SSH
- [ ] Tahu lokasi folder Laravel di server (folder yang berisi file `artisan`)
- [ ] Siapkan 4 file untuk diupload:
  - `1-cek-server.sh`
  - `2-cek-jejak-php2shell.sh`
  - `3-deploy.sh`
  - `3-paket-perbaikan-2026-11-12.zip`
- [ ] Satu orang menjalankan perintah, satu orang mencatat dan memantau website di browser/HP

---

## 1. Upload & cek awal (±10 menit, hanya membaca)

Upload 4 file ke folder Laravel (folder berisi `artisan`), lalu lewat SSH:

```bash
cd <folder-laravel>
bash 1-cek-server.sh > hasil-cek.txt 2>&1
cat hasil-cek.txt
```

- [ ] Bagian A: semua file **SAMA** (tidak ada `BEDA` / `TIDAK ADA`)

> Ada `BEDA`? **STOP.** Jangan deploy. Berarti file di server sudah diubah orang lain
> (developer lain atau penyusup). Bandingkan dulu isinya.

---

## 2. Cek jejak PHP2Shell (±10 menit)

`3-deploy.sh` v2 menjalankan cek ini dan **berhenti otomatis** bila ada file PHP di folder
upload/publik, kode mencurigakan, atau `auto_prepend`. Admin dan cron tetap harus dibaca manusia,
jadi tetap jalankan terpisah dan baca hasilnya dulu.

```bash
bash 2-cek-jejak-php2shell.sh > hasil-jejak.txt 2>&1
cat hasil-jejak.txt
```

Periksa tiap bagian:

| Bagian | Normal | Tanda bahaya |
|---|---|---|
| 1. File PHP berubah setelah 6 Okt | kosong / hanya file yang kita kenal | file PHP asing, nama acak |
| 2. PHP di folder upload/publik | kosong | ada file `.php` di `storage/app` atau `public` |
| 3. Kode mencurigakan | kosong | ada nama file apa pun |
| 4. Vendor berubah | jumlah 0 | ada file vendor berubah |
| 5. `.htaccess` / `.user.ini` | tidak ada `auto_prepend` | baris `BERISI auto_prepend/append` |
| 6. PHP di public_html luar aplikasi | kosong | ada file PHP baru |
| 7. Akun admin | hanya admin yang dikenal | admin baru setelah 6 Okt |
| 8. Cron | hanya `schedule:run` | perintah lain (curl, wget, base64) |

- [ ] Hasil **bersih** → lanjut ke langkah 3
- [ ] Ada **tanda bahaya** → jangan hapus apa pun dulu. Simpan `hasil-jejak.txt`,
      developer putuskan; bila aman lanjut dengan `JEJAK_OK=1 bash 3-deploy.sh`, lalu kerjakan langkah 7 (ISU-02) di sesi yang sama

---

## 3. Deploy (±2 menit)

```bash
bash 3-deploy.sh
```

Kalau muncul pesan `mysqldump tidak ada`:
1. Backup database lewat hPanel > Database > phpMyAdmin > Export
2. Jalankan: `SKIP_DB_BACKUP=1 bash 3-deploy.sh`

- [ ] Muncul `SELESAI: 8 dari 8 pemeriksaan OK`
  (cek `/up` bisa menunggu sampai ±2,5 menit sampai cron menulis heartbeat; kalau tetap GAGAL → cron belum ada, lihat langkah 5)
- [ ] Catat lokasi backup: `~/backup-indaxtc-__________________`
- [ ] Catat perintah rollback: `bash ~/backup-indaxtc-<waktu>/rollback.sh`

> Script gagal di tengah? Script **otomatis rollback**. Kirim tampilan layar, jangan ulangi sebelum dicek.

---

## 4. ISU-01 — Tutup celah PHP2Shell yang tersisa (±10 menit)

`3-deploy.sh` sudah menambahkan `session.upload_progress.enabled = 0` ke `.user.ini` di `public`
dan `public_html` (pengaturan lain di file itu tetap). Yang masih manual, hPanel > Tingkat Lanjut >
**Konfigurasi PHP** > tab Opsi PHP:

- [ ] `expose_php` → **Off** (hanya bisa lewat hPanel, tidak bisa lewat `.user.ini`)
- [ ] `session.upload_progress.enabled` → **Off** juga di hPanel bila opsinya ada (lapisan kedua)

(Perubahan `.user.ini` bisa butuh sampai 5 menit untuk aktif.)

Cek dari laptop:

```bash
curl -sI https://indaxtc.com | grep -i x-powered-by
```

- [ ] Tidak ada output (header `X-Powered-By: PHP/...` sudah hilang)

---

## 5. Cron Laravel

Lihat bagian "Cron Laravel" di akhir output `3-deploy.sh`.

- [ ] Sudah ada `schedule:run`, **atau**
- [ ] Ditambahkan: hPanel > Tingkat Lanjut > Cron Job > Kustom, setiap menit (`* * * * *`),
      perintah sesuai yang dicetak oleh script

Tanpa cron ini, fast trade tidak diselesaikan otomatis.

---

## 6. Uji manual (±15 menit)

| No | Uji | Hasil yang benar | OK |
|---|---|---|---|
| 1 | Buka beranda di HP | tampil normal, logo muncul, grafik muncul saat digulir | [ ] |
| 2 | Login user & admin | berhasil | [ ] |
| 3 | Buka link file KYC di browser **tanpa login** (incognito) | ditolak / diarahkan ke login | [ ] |
| 4 | Buka file KYC sebagai admin | bisa dibuka | [ ] |
| 5 | Tarik dana, klik tombol 2x cepat (akun uji, nominal kecil) | hanya 1 penarikan tercatat | [ ] |
| 6 | Salah PIN penarikan 5x | terkunci 15 menit | [ ] |
| 7 | Fast trade SHIB (akun uji) | order masuk, tidak error | [ ] |
| 8 | Halaman pasar | harga tampil dan bergerak | [ ] |
| 9 | Favicon di tab browser | ikon baru | [ ] |
| 10 | `curl -sI https://indaxtc.com` | ada `X-Frame-Options` | [ ] |
| 11 | Buka `https://indaxtc.com/up` | halaman hijau "Application up" | [ ] |

Ada yang gagal dan berdampak ke transaksi? → `bash ~/backup-indaxtc-<waktu>/rollback.sh`

---

## 6b. ISU-12 — Pasang pemantau (±15 menit)

- [ ] Daftar UptimeRobot (gratis), monitor HTTP(s) `https://indaxtc.com/up`, interval 5 menit
- [ ] Kontak notifikasi: email/WhatsApp klien + tim
- [ ] `/up` merah (500) berarti database mati **atau cron berhenti >3 menit** (fast trade tidak tersettle)

## 7. ISU-02 — Bersihkan jejak (hanya kalau langkah 2 ada temuan, 4–8 jam)

1. [ ] Backup dulu file yang dicurigai (download), baru hapus dari server
2. [ ] Hapus admin asing, cron asing, baris `auto_prepend_file` asing
3. [ ] Ganti password: hPanel, database (lalu update `DB_PASSWORD` di `.env`), semua akun admin aplikasi, FTP/SSH
4. [ ] Ganti `APP_KEY` **hanya jika** ada bukti `.env` terbaca — semua user akan logout
5. [ ] Jalankan ulang `bash 2-cek-jejak-php2shell.sh` → harus bersih
6. [ ] `php artisan optimize:clear` lalu ulangi uji manual no. 1–2

---

## 8. Penutup sesi

- [ ] Hapus file unggahan dari folder aplikasi:
  ```bash
  rm 3-paket-perbaikan-2026-11-12.zip 1-cek-server.sh 2-cek-jejak-php2shell.sh 3-deploy.sh hasil-cek.txt hasil-jejak.txt
  ```
- [ ] Ukur kecepatan (hPanel > Performa) dan Lighthouse mobile beranda, catat skornya
- [ ] **H + 1 jam:** kirim hasil ke klien (hasil cek jejak, `SELESAI: N dari N OK`, ISU-01, skor kecepatan)

## 9. Minggu pertama

- [ ] Cek website dan log error setiap hari
- [ ] Setelah 7 hari tanpa masalah: download `~/backup-indaxtc-<waktu>/`, lalu hapus dari server
      (backup berisi `.env` dan seluruh database)
- [ ] Jadwalkan isu sisa: ISU-15 (branch `isu-15-update-laravel`, perlu `composer install` di server), ISU-16 subdomain bengkel.indaxtc.com

---

## Catatan pelaksanaan

| Waktu | Langkah | Hasil / catatan | Oleh |
|---|---|---|---|
| | | | |
| | | | |
| | | | |
