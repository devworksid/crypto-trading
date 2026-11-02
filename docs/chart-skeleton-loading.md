# Skeleton Loading untuk Chart (Halaman Public Nexora)

## Tujuan

Setiap widget chart TradingView di halaman public (`/`, `/pasar`, `/trading`, `/fitur`) kini
menampilkan skeleton placeholder bertema Nexora selama widget masih dimuat, alih-alih area kosong
sebelum chart benar-benar tampil.

## Scope: Halaman Public, Bukan Dashboard

Fitur ini diterapkan pada widget **TradingView** di halaman public/landing (`/`, `/pasar`,
`/trading`, `/fitur`) — sesuai daftar "AREA YANG HARUS DIPERIKSA" dan tema visual (dark navy +
gold) yang eksplisit diminta.

**Di luar scope perubahan ini**: chart candlestick berbasis `lightweight-charts`
(`window.renderCandleChart`) di halaman dashboard yang butuh login —
`resources/views/users/market/show.blade.php` (Trade) dan
`resources/views/users/fast-trading/index.blade.php` (Fast Trading). Keduanya memakai tema warna
`slate`/biru, bukan navy/gold Nexora, dan sudah punya mekanisme loading/API/WebSocket sendiri yang
berbeda strukturnya. Kalau skeleton untuk kedua halaman ini juga diinginkan, itu perubahan terpisah
dengan pendekatan berbeda (state Alpine `loading`/`chartReady`/`chartError` eksplisit, bukan
observer DOM) — beri tahu saya jika ingin dilanjutkan.

## Chart yang Menggunakan Skeleton

| Halaman | Widget | Ukuran container |
|---|---|---|
| `/` (landing) | Mini Symbol Overview (hero, BTC/USDT) | 260px |
| `/` (landing) | Advanced Chart (BTC/USDT) | 300–440px (responsive) |
| `/` (landing) | Market Overview (multi-aset + chart) | 440–600px (responsive) |
| `/` (landing) | Mini Symbol Overview (section kedua) | 260–340px (responsive) |
| `/` (landing) | Symbol Overview (BTC/ETH/BNB/SOL) | 380–640px (responsive) |
| `/pasar` | Market Overview (Total Cap, BTC Dominance, dst) | 520–680px (responsive) |
| `/pasar` | Symbol Overview (BTC/ETH/BNB/SOL) | 380–640px (responsive) |
| `/trading` | Advanced Chart — 1 blok `@foreach`, berlaku untuk **6 kartu** (BTC/ETH/BNB/SOL/XRP/XAU) | 340–480px (responsive) |
| `/fitur` | Mini Symbol Overview | 260px |
| `/fitur` | Symbol Overview | 320–480px (responsive) |

**Sengaja tidak diberi skeleton**: widget Ticker Tape dan widget "Tickers" (grid kutipan ringkas)
di semua halaman — keduanya tidak punya tinggi tetap (auto-height mengikuti konten), jadi
skeleton overlay `position: absolute` di dalamnya justru akan membuat kontainernya collapse ke
tinggi 0px sebelum widget termuat (lebih buruk daripada tanpa skeleton). Keduanya juga bukan
"chart" secara visual (ticker teks berjalan / grid kutipan harga), sesuai konteks permintaan yang
fokus pada grafik.

## Cara Kerja

### 1. Opt-in per widget, bukan global

Setiap widget chart di atas mendapat satu class tambahan `js-chart-skeleton` pada elemen
`.tradingview-widget-container`-nya (elemen yang memang sudah wajib ada di setiap widget
TradingView). **Config JSON/script widget itu sendiri tidak disentuh sama sekali** — hanya
menambah satu token class pada `<div>` pembungkusnya.

### 2. Satu observer JS reusable untuk semua widget

`resources/js/app.js` — fungsi `attachChartSkeleton()` (dipanggil oleh `initChartSkeletons()` saat
`DOMContentLoaded`) berjalan untuk **setiap** elemen `.js-chart-skeleton` di halaman:

1. Menyisipkan markup skeleton (header placeholder, price placeholder, area chart dengan garis
   zig-zag tipis warna gold, axis placeholder) sebagai overlay `position: absolute` yang menutupi
   persis ukuran widget aslinya — karena ukurannya mengikuti container yang sama, container tidak
   pernah berubah tinggi (tidak ada layout shift) baik sebelum maupun sesudah chart tampil.
2. Mengamati kapan TradingView menyisipkan `<iframe>` miliknya ke dalam container (via
   `MutationObserver`) — TradingView tidak menyediakan callback "ready" publik, jadi event `load`
   pada iframe tersebut adalah sinyal kesiapan paling nyata yang tersedia.
3. Begitu iframe memuat (`load` event) → skeleton fade-out (opacity + visibility, transisi
   350ms), chart TradingView yang sudah ada di baliknya langsung terlihat.

Satu fungsi ini menangani seluruh widget di halaman manapun secara independen (state loading
masing-masing terpisah) — termasuk 6 chart card `/trading` yang dihasilkan dari satu blok
`@foreach` Blade.

### 3. State loading/success/error

- **Loading**: skeleton terlihat, chart TradingView di baliknya belum tampak (skeleton menutupi
  penuh dengan background solid `--navy-900`).
- **Success**: iframe TradingView memuat → skeleton di-fade-out permanen (class `is-hidden`) →
  chart asli terlihat.
- **Error**: dua kondisi yang men-trigger fallback "Data chart gagal dimuat" + tombol "Coba Lagi":
  - Tag `<script>` TradingView gagal dimuat (event `error` — network gagal/DNS/dsb).
  - Timeout 15 detik tanpa iframe pernah muncul (menangkap kasus silent-block, misalnya
    ad/tracker blocker yang meniadakan script tanpa memicu event error) — supaya skeleton **tidak
    pernah loading selamanya**.
  - Tombol "Coba Lagi" memuat ulang halaman (`window.location.reload()`) — cara paling aman untuk
    retry widget pihak ketiga tanpa membangun mekanisme re-inject script per-widget yang lebih
    rumit dan berisiko.

### 4. Tidak terpicu ulang oleh update harga real-time

Observer hanya aktif dari saat halaman dimuat sampai skeleton **pertama kali** settle (sukses/
error) — begitu settle, observer di-`disconnect()` permanen dan tidak pernah diaktifkan lagi.
Pergerakan harga real-time terjadi sepenuhnya di dalam iframe TradingView (di luar jangkauan kode
kita), jadi tidak ada mekanisme apapun di sisi kita yang bisa/akan memicu skeleton muncul lagi
setelah chart pertama kali tampil.

WebSocket/reconnect tidak relevan untuk implementasi ini — TradingView mengelola koneksi live-nya
sendiri sepenuhnya di dalam iframe; project ini tidak membuka/menge-lola WebSocket apapun untuk
widget-widget tersebut.

## File yang Diubah

| File | Perubahan |
|---|---|
| `resources/views/partials/guest-styles.blade.php` | Tambah CSS skeleton (shimmer bar, chart-area placeholder, error fallback) + `position: relative` untuk class opt-in `.js-chart-skeleton` |
| `resources/js/app.js` | Tambah `attachChartSkeleton()`/`initChartSkeletons()` — observer reusable, dipanggil sekali di akhir file |
| `resources/views/landing.blade.php` | Tambah class `js-chart-skeleton` pada 5 widget chart |
| `resources/views/pasar.blade.php` | Tambah class `js-chart-skeleton` pada 2 widget chart |
| `resources/views/trading.blade.php` | Tambah class `js-chart-skeleton` pada 1 blok (berlaku untuk 6 chart card) |
| `resources/views/fitur.blade.php` | Tambah class `js-chart-skeleton` pada 2 widget chart |

Tidak ada perubahan pada `cara-kerja.blade.php` (tidak punya widget TradingView), config JSON
widget manapun, route, atau file JS/PHP lain di luar daftar ini.

## Cara Testing

1. `php artisan serve`, buka `/`, `/pasar`, `/trading`, `/fitur` — skeleton (bar shimmer + garis
   chart tipis) harus terlihat sesaat sebelum tiap chart tampil, lalu fade-out halus begitu chart
   muncul.
2. Refresh halaman berulang kali — skeleton harus konsisten muncul lagi setiap page load (bukan
   cache state), lalu hilang normal.
3. Buka DevTools Network, throttle ke "Slow 3G" — skeleton harus tetap terlihat lebih lama
   (bukan langsung hilang sebelum chart benar-benar siap).
4. Blokir domain `s3.tradingview.com` lewat DevTools Network request blocking, reload halaman —
   skeleton harus berhenti dalam ~15 detik dan menampilkan "Data chart gagal dimuat" + tombol
   "Coba Lagi"; klik tombol harus reload halaman.
5. Setelah chart tampil normal, biarkan halaman terbuka beberapa menit — pastikan skeleton **tidak
   muncul lagi** meski harga di dalam chart terus berubah.
6. Resize window ke lebar desktop/tablet/mobile — skeleton harus mengisi persis ukuran container
   chart di breakpoint manapun (tidak overflow, tidak menyisakan ruang kosong).

## Hasil Verification (Sesi Ini)

- ✅ `php artisan tinker` — render kelima halaman sukses, tag `<div>` seimbang di setiap halaman,
  jumlah marker `js-chart-skeleton` pada widget sesuai rencana per halaman (landing 5, pasar 2,
  trading 6 — dari 1 blok `@foreach`, fitur 2, cara-kerja 0).
- ✅ `node --check resources/js/app.js` — tidak ada syntax error JavaScript.
- ✅ `npx vite build` — sukses, tidak ada error compile.
- ✅ `curl` langsung ke `php artisan serve` untuk kelima route → semua **HTTP 200**.
- ✅ Logic `attachChartSkeleton()` **diambil langsung dari `app.js` yang sebenarnya** (bukan
  ditulis ulang) dan dijalankan lewat mock DOM minimal di Node.js untuk memverifikasi 6 skenario:
  iframe sudah ada saat attach → sukses langsung; iframe muncul belakangan lewat observer + event
  `load` → sukses; script TradingView gagal (`error`) → fallback error tampil; tombol "Coba Lagi"
  memicu `window.location.reload()`; attach dua kali pada container yang sama tidak membuat
  skeleton duplikat (guard `dataset.chartSkeletonInit`); dan sekali sudah "settled" (sukses),
  event error yang datang belakangan tidak lagi mengubah apapun (guard `settled`). **Seluruh 6
  skenario PASS.**
- ⚠️ **Keterbatasan jujur**: karena Claude in Chrome tidak aktif di sesi ini, animasi shimmer,
  transisi fade-out sungguhan, dan perilaku pada koneksi lambat/widget yang benar-benar diblokir
  belum diverifikasi visual langsung di browser — verifikasi di atas dilakukan lewat kombinasi
  render HTML nyata (memastikan markup/CSS benar-benar terpasang) dan simulasi logic JS di luar
  browser (memastikan urutan state loading→success/error benar). Disarankan jalankan langkah
  "Cara Testing" di atas sekali secara manual di browser sebelum dianggap final 100%.
