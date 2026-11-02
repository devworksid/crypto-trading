# Analisis Desain — Landing Page

**File:** `resources/views/landing.blade.php`
**Route:** `GET /` (name: `landing`)
**Framework:** Laravel Blade + Tailwind CSS + Alpine.js + TradingView Embed Widgets

Dokumen ini adalah pemetaan (bukan rekomendasi perubahan) dari kondisi desain landing page saat ini: struktur section, design system, komponen, dan sumber data tiap bagian.

---

## 1. Entry Point Behavior

Sebelum HTML dirender, ada guard di baris paling atas file:

```php
if (auth()->check()) {
    $isAdmin = auth()->user()->role === 'admin';
    header('Location: ' . ($isAdmin ? route('admin.dashboard') : route('dashboard')));
    exit;
}
```

- Landing page **hanya untuk guest**. User yang sudah login (role `admin` atau biasa) langsung di-redirect ke dashboard masing-masing sebelum satu baris HTML pun dikirim.
- Konsekuensi: seluruh konten di bawah baris ini didesain murni untuk audiens yang belum punya akun — tidak ada personalisasi/data akun di landing page.

---

## 2. Design System

### 2.1 Palet Warna (CSS custom properties, di `:root`)

| Token | Hex | Peran |
|---|---|---|
| `--navy-950` | `#070B14` | Background paling gelap (dasar gradient Hero/CTA) |
| `--navy-900` | `#0B1120` | Navy utama (background section gelap, teks navbar solid) |
| `--navy-800` | `#121A2E` | Navy transisi (ujung gradient Hero, CTA) |
| `--navy-700` | `#1B2540` | Didefinisikan, tidak dipakai eksplisit di file ini |
| `--blue-600` | `#2563EB` | Aksen biru (eyebrow label, link "Lihat Semua") |
| `--blue-500` | `#3B82F6` | Didefinisikan, dipakai tak langsung lewat radial-gradient Hero |
| `--gold-500` | `#D4A94C` | Warna brand utama (CTA, angka "01–06", highlight teks) |
| `--gold-400` | `#E0BE72` | Pasangan gradient tombol gold (atas) |
| `--ink-900` | `#0F172A` | Warna teks body default |
| `--muted-500` | `#64748B` | Didefinisikan, tidak dipakai eksplisit (dipakai via Tailwind `slate-500` sebagai gantinya) |
| `--green-600` | `#16A34A` | Status positif (dot "Market aktif", tombol "Beli BTC") |
| `--red-600` | `#DC2626` | Status negatif (tombol "Jual BTC") |

### 2.2 Tipografi

- Font: **Plus Jakarta Sans** (Google Fonts, weight 400–800 + italic 400), diterapkan universal lewat `* { font-family: ... }`.
- Skala heading terbesar → terkecil:
  - H1 Hero: `38px → 46px (sm) → 54px (lg)`, `font-extrabold`, `leading-[1.12]`
  - H2 section: `28–30px → 34–38px (sm)`, `font-extrabold`
  - H3 sub-item: `17–18px`, `font-bold`
  - Body: `14–17px`, warna `slate-500`/`white/60`–`white/65` (muted)
  - Eyebrow label: `13px`, `font-bold`, `tracking-[0.14em]`, uppercase secara konten (bukan class `uppercase`, teksnya ditulis kapital manual: "PASAR", "FITUR PLATFORM", dst.)

### 2.3 Efek & Animasi (custom CSS, bukan Tailwind utility)

| Class | Efek | Dipakai di |
|---|---|---|
| `.fade-up` + `.fade-up-1..4` | Fade + translateY masuk saat load, staggered delay 0.05s–0.35s | 4 elemen Hero kiri (badge, H1, paragraf, CTA) |
| `.float-slow` | Naik-turun lembut (translateY ±10px, 6s loop) | Wrapper kartu trading kanan Hero |
| `.marquee-track` (+ `@keyframes marquee`) | Scroll horizontal infinite | **Didefinisikan tapi tidak dipakai** — Market Ticker section sekarang pakai TradingView Ticker Tape widget, bukan marquee custom |
| `prefers-reduced-motion: reduce` | Menonaktifkan `fade-up`, `float-slow`, dan mengubah marquee jadi `overflow-x: auto` | Aksesibilitas |
| `.hero-bg` | Grid halus + radial gradient biru (kanan-atas) + radial gradient gold (kiri-bawah) + linear gradient navy vertikal, digabung jadi satu rule (ada catatan komentar bahwa dulu terpisah dari `.hero-grid` dan saling menimpa) | Section Hero |
| `.chart-card` | Card kaca semi-transparan (gradient putih tipis + border putih 9% opacity + radius 20px) | Kartu trading di Hero |
| `[x-cloak]` | Sembunyikan elemen sebelum Alpine.js init | Mobile menu, ikon toggle |

---

## 3. Struktur Section (urutan top → bottom)

```
1. Navbar (sticky/fixed)
2. Hero (dark navy)
3. Market Ticker — TradingView Ticker Tape (dark navy)
4. Top Markets — TradingView Market Overview (putih)
5. Platform Features (abu-abu terang / slate-50)
6. How It Works (putih)
7. KYC / Security (dark navy)
8. CTA penutup (dark navy gradient)
9. Footer (putih)
```

Pola warna berselang-seling: **gelap → terang → terang → terang → gelap → gelap → terang**, bukan alternating ketat per-section — dua blok terang berurutan (Top Markets + Platform Features/How It Works) di tengah, dua blok gelap berurutan (KYC + CTA) menjelang akhir.

---

## 4. Detail Per Section

### 4.1 Navbar (`<header>`)

- **Posisi:** `fixed top-0 inset-x-0 z-50` — selalu di atas, sticky sepanjang scroll.
- **State (Alpine.js `x-data="{ scrolled, mobileOpen }"`):**
  - `scrolled` di-set via listener `window.addEventListener('scroll', ...)`, threshold `scrollY > 24`.
  - Saat `scrolled = false` → class `.navbar-transparent` (background transparan, menyatu dengan Hero).
  - Saat `scrolled = true` **atau** `mobileOpen = true` → class `.navbar-solid` (background putih + border bawah + shadow tipis).
- **Isi:** Logo ("N" badge + "Nexora"), 4 nav link desktop (Pasar → route `market.index`; Trading, Fitur → anchor `#fitur`; Cara Kerja → anchor `#cara-kerja`), 2 tombol auth desktop (Masuk / Mulai Sekarang), hamburger mobile.
- **Mobile menu:** panel full-height (`h-[calc(100dvh-4rem)]`), background putih solid, body scroll dikunci via `x-effect` yang toggle class `overflow-hidden` di `<body>` saat menu terbuka. Tiap link punya `@click="mobileOpen = false"` (auto-close saat navigasi).
- **Catatan konten:** link "Trading" dan "Fitur" sama-sama mengarah ke `#fitur` (anchor identik, bukan bug render — hanya dua label untuk satu tujuan).

### 4.2 Hero

- **Layout:** grid 2 kolom di desktop (`lg:grid-cols-2`), 1 kolom (stack) di mobile — kolom kanan otomatis jatuh ke bawah kolom kiri karena urutan DOM.
- **Background:** `.hero-bg` (navy + grid pattern + radial gradient biru/gold).
- **Kolom kiri (konten):**
  - Badge "Market aktif 24/7" (dot hijau + border kaca).
  - H1 dua baris: "Trading Crypto," + "Dengan Kejelasan." (baris kedua warna gold via `.gold-text`).
  - Paragraf deskripsi, `max-w-md`, warna `white/65`.
  - Dua CTA: **Mulai Trading** (primary, gradient gold, ikon panah, → `register`) dan **Jelajahi Pasar** (secondary, outline putih transparan, → `market.index`).
- **Kolom kanan (kartu visualisasi trading):**
  - Satu `.chart-card` berisi:
    1. **TradingView Mini Symbol Overview** (BTCUSDT, dark theme, transparan, tinggi 260px) — live price + mini chart.
    2. Dua tombol aksi "Beli BTC" (hijau) / "Jual BTC" (merah), keduanya mengarah ke `register` (karena eksekusi trading butuh login).
  - Wrapper kartu punya class `.float-slow` (animasi mengambang).
- **Sumber data:** live dari TradingView (bukan hardcode), simbol tetap `BINANCE:BTCUSDT`.

### 4.3 Market Ticker

- Section pendek, background `navy-950`, `py-0` (tidak ada padding vertikal tambahan — tinggi mengikuti widget).
- Isi: **TradingView Ticker Tape widget**, 5 simbol (BTC, ETH, BNB, XRP, SOL / USDT), tema dark, `displayMode: adaptive`.
- Tidak ada heading/label di section ini — murni strip ticker berjalan.

### 4.4 Top Markets ("Pasar Terpopuler")

- Background putih, padding besar (`py-20 lg:py-28`).
- Header section: eyebrow "PASAR" (biru) → H2 "Pasar Terpopuler" → link "Lihat Semua →" (kanan, sejajar di desktop via `sm:items-end sm:justify-between`; stack di mobile).
- Konten utama: **satu widget TradingView Market Overview** (bukan grid card custom), tinggi tetap `540px`, tema `light`, `showChart: true`.
  - Tab "Crypto" berisi 7 baris: Total Market Cap & BTC Dominance (`CRYPTOCAP:TOTAL`, `CRYPTOCAP:BTC.D`) lalu 5 pair utama (BTC/ETH/BNB/XRP/SOL).
  - Ada komentar developer di Blade menjelaskan alasan desain: satu widget solid dipilih ketimbang menumpuk banyak widget kecil, dan widget **sengaja tidak dibungkus `<a>`** karena TradingView merender `<a>` copyright link sendiri di dalamnya (nested `<a>` = HTML invalid) — navigasi ke `market.index` sudah dicover oleh link "Lihat Semua" di header.

### 4.5 Platform Features ("Semua yang dibutuhkan, dari satu tempat")

- `id="fitur"` — target anchor navbar "Trading"/"Fitur".
- Background `slate-50`.
- Layout editorial 2 kolom asimetris: `grid-cols-[0.85fr_1.15fr]` (desktop).
  - Kiri: eyebrow "FITUR PLATFORM" + H2 + paragraf singkat (`max-w-sm`).
  - Kanan: list 6 fitur bernomor (`01`–`06`) dengan `divide-y` (garis pemisah antar item, bukan card terpisah):
    1. Live Market
    2. Spot Trading
    3. Fast Trading
    4. Wallet
    5. Deposit & Withdraw
    6. KYC Verification
- Angka nomor pakai warna gold, judul navy bold, deskripsi slate muted.

### 4.6 How It Works ("Empat Langkah Memulai")

- `id="cara-kerja"` — target anchor navbar "Cara Kerja".
- Background putih.
- Header tersentral (`text-center`, `max-w-xl mx-auto`): eyebrow "CARA KERJA" + H2.
- Grid 4 kolom di desktop (`lg:grid-cols-4`), 2 kolom di tablet (`sm:grid-cols-2`), stack di mobile. Tiap item: nomor gold + judul + deskripsi singkat, rata tengah di mobile (`text-center`) dan rata kiri di desktop (`lg:text-left`).
- Isi: Daftar Akun → Verifikasi KYC → Deposit Aset → Mulai Trading — mencerminkan alur onboarding produk sebenarnya (bukan sekadar copy generik).

### 4.7 KYC / Security ("Verifikasi akun sebelum mulai trading")

- Background `navy-900` (blok gelap kedua setelah Hero).
- Grid 2 kolom (desktop): kiri teks (eyebrow gold "VERIFIKASI AKUN" + H2 + paragraf), kanan 2 kartu info (`grid sm:grid-cols-2`):
  - "Identitas Terverifikasi" — dokumen diperiksa tim.
  - "Persetujuan Manual" — deposit/withdrawal dikonfirmasi manual.
- Kartu pakai style konsisten: border putih 10% opacity + background putih 3% opacity (bukan solid card).
- Section ini murni copy/trust-building, tidak ada CTA button di dalamnya.

### 4.8 CTA Penutup ("Siap Memulai Perjalanan Trading Anda?")

- Background gradient diagonal `navy-950 → navy-800`, dengan overlay `.hero-grid` (pattern grid tipis, opacity 40%) sebagai tekstur.
- Konten tersentral, `max-w-3xl`: H2 (kata "Trading" di-highlight gold) + paragraf + 2 CTA (**Mulai Sekarang** primary gold → `register`; "Sudah memiliki akun? Masuk" text-link → `login`).
- Secara struktural mirip Hero (gradient navy + grid overlay) tapi lebih ringkas — berfungsi sebagai penutup/reinforcement sebelum footer.

### 4.9 Footer

- Background putih, `border-t`.
- Grid 4 kolom (desktop) / 2 kolom (tablet) / stack (mobile):
  1. Brand (logo + tagline singkat)
  2. **PLATFORM** — Pasar, Trading, Fitur
  3. **AKUN** — Masuk, Daftar
  4. **BANTUAN** — "Customer Service" (teks statis, bukan link — belum ada route/kontak yang terhubung)
- Baris bawah: copyright dengan tahun dinamis (`{{ date('Y') }}`).

---

## 5. TradingView Widget Inventory

| Widget | Lokasi | Simbol/Data | Tema |
|---|---|---|---|
| Mini Symbol Overview | Hero (kartu kanan) | `BINANCE:BTCUSDT` | dark, transparan |
| Ticker Tape | Market Ticker section | BTC/ETH/BNB/XRP/SOL-USDT | dark |
| Market Overview | Top Markets section | `CRYPTOCAP:TOTAL`, `CRYPTOCAP:BTC.D`, + 5 pair utama | light, transparan, dengan mini chart |

Semua widget resmi (embed script dari `s3.tradingview.com`), tidak ada data hardcode, tidak ada WebSocket custom buatan sendiri di halaman ini.

---

## 6. Peta Route & CTA

| Label | Tujuan (`route()`) | Muncul di |
|---|---|---|
| Logo "Nexora" | `landing` | Navbar |
| Pasar | `market.index` | Navbar, Footer |
| Trading / Fitur | `#fitur` (anchor) | Navbar, Footer |
| Cara Kerja | `#cara-kerja` (anchor) | Navbar |
| Masuk | `login` | Navbar, Footer, CTA penutup |
| Mulai Sekarang / Mulai Trading / Daftar | `register` | Navbar, Hero, Top Markets (implisit via Lihat Semua tidak, tapi CTA lain ya), CTA penutup, Footer |
| Beli BTC / Jual BTC | `register` | Hero (kartu kanan) |
| Lihat Semua → | `market.index` | Top Markets |

Tidak ada route baru; seluruh navigasi memakai route Laravel existing (`landing`, `market.index`, `login`, `register`) atau anchor in-page (`#fitur`, `#cara-kerja`).

---

## 7. Observasi Struktural (murni catatan, bukan rekomendasi)

- `.marquee-track` / `@keyframes marquee` didefinisikan di `<style>` tapi tidak direferensikan di HTML manapun pada file saat ini — sisa dari implementasi ticker sebelum beralih ke TradingView Ticker Tape widget.
- Footer kolom "BANTUAN" hanya berisi teks statis "Customer Service" tanpa link — satu-satunya item non-interaktif di seluruh footer.
- Section Hero dan CTA penutup berbagi bahasa visual yang sama (gradient navy + `.hero-grid` overlay + tombol gold), menciptakan "bookend" gelap di awal dan menjelang akhir halaman.
- Spacing vertikal section pakai pola konsisten `py-20 lg:py-28` untuk section konten utama (Top Markets, Platform Features, How It Works, KYC, CTA), kecuali Hero (`pt-28 pb-20 lg:pt-40 lg:pb-28`, asimetris karena perlu clearance untuk navbar fixed) dan Market Ticker (`py-0`, tinggi mengikuti widget).
