# Referensi & Guideline Desain — SATUSEHAT Design System (TTDK Kemenkes RI)

Dokumen ini merupakan **guideline desain resmi dan referensi token Tailwind CSS v4** untuk sistem **PKM Merdeka**, diekstrak langsung dari dokumentasi resmi **SATUSEHAT Design System (TTDK Kementerian Kesehatan RI)**:

- Portal Resmi: `https://satusehat.kemkes.go.id/design-system/overview`
- Token CSS Mentah (344 `:root` + 13 Brand + 53 Dark tokens): `resources/css/ttdk-tokens.css`
- Integrasi Tailwind CSS v4 (`@theme inline`) & komponen dasar: `resources/css/app.css`

---

## 1. Ringkasan & Prinsip SATUSEHAT Design System

**TTDK Design System** adalah sistem desain resmi dari **TTDK Kementerian Kesehatan RI** untuk menjaga keselarasan pengalaman visual, keterbacaan data klinis, dan interoperabilitas pada seluruh aplikasi di ekosistem **SATUSEHAT** (mulai dari Rekam Medis Elektronik, dashboard fasyankes/Puskesmas, hingga portal layanan masyarakat).

### Karakteristik Utama

1. **Aksesibilitas Standar WCAG 2.1 AA**: Kontras warna teks, hierarki visual, dan navigasi keyboard dirancang agar mudah dibaca dan dioperasikan oleh tenaga medis maupun pasien.
2. **Arsitektur Token Semantik 2 Tingkat**: Memisahkan **token primitif** (skala warna mentah) dan **token semantik** (peran surface, text/icon, stroke) dengan dukungan penuh Light Mode dan Dark Mode.
3. **Multi-Brand & Multi-Theme**: Mendukung pergantian identitas brand (`Brand Green` default vs `Primary Blue`) dan tema gelap (`class="dark"` / `data-theme="dark"`).
4. **Dukungan Formulir Klinis Kompleks**: Konsistensi input, validasi, state error, dan hierarki informasi untuk formulir berjenjang.

### Mengganti Varian Brand & Tema Gelap

- **Brand Default (SATUSEHAT Primary)**: aktif secara otomatis pada `:root` menggunakan skala **Brand Green** (`#16b3ac`).
- **Varian Brand Blue**: tambahkan atribut `<html data-brand="primary-blue">` untuk mengganti seluruh alias `--ttdk-brand-*` (dan utility `*-ttdk-brand-*`) ke skala **Brand Blue** (`#3899fe`).
- **Dark Theme**: tambahkan `<html class="dark">` atau `<html data-theme="dark">`. Semua token semantik (`bg-ttdk-bg-*`, `text-ttdk-text-*`, `border-ttdk-stroke-*`) otomatis beradaptasi.

---

## 2. Token Warna & Panduan Penggunaan

### 2.1 Warna Brand (Active Brand Alias)

Token `ttdk-brand-*` adalah alias dinamis yang mengikuti tema brand aktif (`Brand Green` secara default, atau `Brand Blue` saat `data-brand="primary-blue"`).

| Token Tailwind | CSS Variable | Default (Brand Green) | Brand Blue (`data-brand="primary-blue"`) |
| --- | --- | --- | --- |
| `ttdk-brand-100` / `ttdk-brand-subtle` | `--ttdk-brand-100` | `#e1fbfa` | `#ebf3ff` |
| `ttdk-brand-200` | `--ttdk-brand-200` | `#b8edea` | `#cee6fe` |
| `ttdk-brand-300` | `--ttdk-brand-300` | `#80dcd8` | `#98cafe` |
| `ttdk-brand-400` | `--ttdk-brand-400` | `#20d6cd` | `#60adfe` |
| `ttdk-brand-500` / `ttdk-brand-default` | `--ttdk-brand-500` | `#16b3ac` | `#3899fe` |
| `ttdk-brand-600` / `ttdk-brand-strong` | `--ttdk-brand-600` | `#128f8a` | `#1e81e8` |
| `ttdk-brand-700` | `--ttdk-brand-700` | `#0d6b67` | `#1968bd` |
| `ttdk-brand-800` | `--ttdk-brand-800` | `#094845` | `#144e8c` |
| `ttdk-brand-900` | `--ttdk-brand-900` | `#062f2d` | `#0d3255` |
| `ttdk-brand-subtle-dark` | `--ttdk-brand-subtle-dark` | `#062f2d` | `#0d3255` |

> Untuk memakai skala secara eksplisit tanpa bergantung pada `data-brand`, gunakan `ttdk-brand-green-100..900` atau `ttdk-brand-blue-100..900` (alias `ttdk-blue-100..900` tetap dipertahankan untuk kompatibilitas backward).

### 2.2 Warna Netral (Greyscale) & Utilitas Khusus

| Token Tailwind | CSS Variable | Hex | Penggunaan Umum |
| --- | --- | --- | --- |
| `ttdk-white` | `--ttdk-color-neutral-white` | `#ffffff` | Surface card, teks di atas background gelap |
| `ttdk-neutral-50` | `--ttdk-color-neutral-50` | `#f1f2f3` | Hover ringan, state disabled |
| `ttdk-neutral-100` | `--ttdk-color-neutral-100` | `#e4e5e7` | Border halus (`border-ttdk-neutral-100`) |
| `ttdk-neutral-200` | `--ttdk-color-neutral-200` | `#cacccf` | Divider & border input |
| `ttdk-neutral-300` | `--ttdk-color-neutral-300` | `#b1b5b9` | Border sekunder |
| `ttdk-neutral-400` | `--ttdk-color-neutral-400` | `#969ba2` | Placeholder, teks/ikon disabled |
| `ttdk-neutral-500` | `--ttdk-color-neutral-500` | `#7b828a` | Border tegas, label ringan |
| `ttdk-neutral-600` | `--ttdk-color-neutral-600` | `#62686f` | Teks sekunder, subjudul |
| `ttdk-neutral-700` | `--ttdk-color-neutral-700` | `#4a4f53` | Teks body gelap |
| `ttdk-neutral-800` | `--ttdk-color-neutral-800` | `#313336` | Label form (`.form-label`) |
| `ttdk-neutral-900` | `--ttdk-color-neutral-900` | `#232323` | Card dark mode |
| `ttdk-black` | `--ttdk-color-neutral-black` | `#141313` | Teks utama, judul halaman |
| `ttdk-sidebar-bg` | `--ttdk-color-sidebar-bg` | `#0a0c29` | Background sidebar gelap khusus |

### 2.3 Warna Status Shorthand (Tailwind `@theme inline`)

Seluruh skala status tersedia lengkap dari `50` hingga `900`:

| Status | Sumber Primitif | `50` | `100` (Subtle) | `500` (Default) | `700` (Strong) | `900` |
| --- | --- | --- | --- | --- | --- | --- |
| **Error** (`ttdk-error-*`) | `--ttdk-color-red-*` | `#fffafa` | `#fdeded` | `#f02d2d` | `#570303` | `#1d0202` |
| **Success** (`ttdk-success-*`) | `--ttdk-color-green-*` | `#fafffa` | `#edfded` | `#3cc14e` | `#1b561a` | `#021d06` |
| **Warning** (`ttdk-warning-*`) | `--ttdk-color-yellow-*` | `#fffefa` | `#fff9eb` | `#eebb04` | `#553b06` | `#1c1402` |
| **Info** (`ttdk-info-*`) | `--ttdk-color-blue-*` | `#fafcff` | `#ecf3fe` | `#0968f6` | `#002a69` | `#070e17` |

### 2.4 Seluruh 16 Palet Primitif Resmi

Semua palet primitif tersedia langsung sebagai token Tailwind (`ttdk-{nama}-{skala}`) dan CSS variable (`--ttdk-color-{nama}-{skala}`):

| Palet | Token Tailwind | CSS Variable | Rentang Hex (`50`/`100` → `500` → `900`) | Peran Resmi |
| --- | --- | --- | --- | --- |
| **Brand Green** | `ttdk-brand-green-100..900` | `--ttdk-color-brand-green-*` | `#e1fbfa` → `#16b3ac` → `#062f2d` | Warna brand identitas utama SATUSEHAT |
| **Brand Blue** | `ttdk-brand-blue-100..900` | `--ttdk-color-brand-blue-*` | `#ebf3ff` → `#3899fe` → `#0d3255` | Varian brand biru sekunder |
| **Blue** | `ttdk-primitive-blue-50..900` | `--ttdk-color-blue-*` | `#fafcff` → `#0968f6` → `#070e17` | Status info & petunjuk pengguna |
| **Coral** | `ttdk-coral-50..900` | `--ttdk-color-coral-*` | `#fffbfa` → `#ec7303` → `#170b02` | Aksen coral hangat untuk peringatan & chart |
| **Green** | `ttdk-green-50..900` | `--ttdk-color-green-*` | `#fafffa` → `#3cc14e` → `#021d06` | Status berhasil & konfirmasi positif |
| **Indigo** | `ttdk-indigo-50..900` | `--ttdk-color-indigo-*` | `#fafdff` → `#0099f0` → `#02121d` | Aksen nila biru tua untuk chart & visual data |
| **Lime** | `ttdk-lime-50..900` | `--ttdk-color-lime-*` | `#fdfffa` → `#90c821` → `#141d02` | Aksen hijau limau untuk indikator risiko & tren |
| **Neutral** | `ttdk-neutral-50..900` | `--ttdk-color-neutral-*` | `#f1f2f3` → `#7b828a` → `#232323` | Skala abu-abu netral (plus `white` & `black`) |
| **Orange** | `ttdk-orange-50..900` | `--ttdk-color-orange-*` | `#fffcfa` → `#f3511b` → `#1d0802` | Status perhatian & kategori data visual |
| **Pink** | `ttdk-pink-50..900` | `--ttdk-color-pink-*` | `#fff5fa` → `#e9358b` → `#1d020f` | Aksen merah muda |
| **Purple** | `ttdk-purple-50..900` | `--ttdk-color-purple-*` | `#fdfaff` → `#8935cb` → `#11021d` | Aksen ungu |
| **Red** | `ttdk-red-50..900` | `--ttdk-color-red-*` | `#fffafa` → `#f02d2d` → `#1d0202` | Status bahaya, kesalahan fatal, aksi destruktif |
| **Skin** | `ttdk-skin-100..900` | `--ttdk-color-skin-*` | `#fbe8e0` → `#d88880` → `#31241e` | Palet warna kulit manusia untuk ilustrasi medis |
| **Turquoise** | `ttdk-turquoise-50..900` | `--ttdk-color-turqoise-*` | `#effbfb` → `#006f93` → `#02161d` | Aksen hijau toska (*catatan: nama CSS resmi memakai ejaan `turqoise`*) |
| **Violet** | `ttdk-violet-50..900` | `--ttdk-color-violet-*` | `#fbfaff` → `#583aee` → `#06021d` | Aksen violet |
| **Yellow** | `ttdk-yellow-50..900` | `--ttdk-color-yellow-*` | `#fffefa` → `#eebb04` → `#1c1402` | Status peringatan (`warning`) dan aksen |

### 2.5 Token Semantik (Light & Dark Mode Otomatis)

Gunakan token semantik agar antarmuka otomatis beradaptasi pada Light & Dark mode (mis. `bg-ttdk-bg-card`, `text-ttdk-text-primary`, `border-ttdk-stroke-divider`).

#### Surface & Background (`bg-ttdk-bg-*`)

| Token Tailwind | CSS Variable | Light Mode | Dark Mode |
| --- | --- | --- | --- |
| `ttdk-bg-page` | `--ttdk-bg-page` | `#f4f5f7` | `#0d1314` |
| `ttdk-bg-primary` | `--ttdk-bg-base-primary` | `#ffffff` | `#141313` |
| `ttdk-bg-card` | `--ttdk-bg-card` | `#ffffff` | `#232323` |
| `ttdk-bg-inverse` | `--ttdk-bg-inverse` | `#141313` | `#ffffff` |
| `ttdk-bg-overlay` | `--ttdk-bg-overlay` | `#14131380` | `#1413131a` |
| `ttdk-bg-disabled` | `--ttdk-bg-secondary-disabled` | `#f1f2f3` | `#313336` |
| `ttdk-bg-tertiary` | `--ttdk-bg-tertiary` | `#313336` | `#f1f2f3` |
| `ttdk-bg-stay-black` | `--ttdk-bg-stay-black` | `#141313` | `#141313` |
| `ttdk-bg-stay-white` | `--ttdk-bg-stay-white` | `#ffffff` | `#ffffff` |
| `ttdk-bg-error` / `-strong` / `-subtle` | `--ttdk-bg-status-error*` | `red-500` / `red-700` / `red-200` | `red-500` / `red-300` / `red-700` |
| `ttdk-bg-info` / `-strong` / `-subtle` | `--ttdk-bg-status-info*` | `blue-500` / `blue-700` / `blue-200` | `blue-500` / `blue-300` / `blue-700` |
| `ttdk-bg-success` / `-strong` / `-subtle` | `--ttdk-bg-status-success*` | `green-500` / `green-700` / `green-200` | `green-500` / `green-200` / `green-700` |
| `ttdk-bg-warning` / `-strong` / `-subtle` | `--ttdk-bg-status-warning*` | `yellow-400` / `yellow-700` / `yellow-200` | `yellow-400` / `yellow-300` / `yellow-700` |

#### Text & Icon (`text-ttdk-text-*`)

| Token Tailwind | CSS Variable | Light Mode | Dark Mode |
| --- | --- | --- | --- |
| `ttdk-text-primary` | `--ttdk-text-icon-primary` | `#141313` | `#ffffff` |
| `ttdk-text-secondary` | `--ttdk-text-icon-secondary` | `#62686f` | `#969ba2` |
| `ttdk-text-disabled` | `--ttdk-text-icon-disabled` | `#969ba2` | `#7b828a` |
| `ttdk-text-inverse` | `--ttdk-text-icon-inverse` | `#ffffff` | `#141313` |
| `ttdk-text-stay-black` | `--ttdk-text-icon-stay-black` | `#141313` | `#141313` |
| `ttdk-text-stay-white` | `--ttdk-text-icon-stay-white` | `#ffffff` | `#ffffff` |
| `ttdk-text-error` / `-strong` | `--ttdk-text-icon-status-error*` | `red-500` / `red-700` | `red-300` / `red-200` |
| `ttdk-text-info` / `-strong` | `--ttdk-text-icon-status-info*` | `blue-500` / `blue-700` | `blue-300` / `blue-200` |
| `ttdk-text-success` / `-strong` | `--ttdk-text-icon-status-success*` | `green-500` / `green-700` | `green-300` / `green-200` |
| `ttdk-text-warning` / `-strong` | `--ttdk-text-icon-status-warning*` | `coral-400` / `yellow-700` | `yellow-300` / `yellow-200` |

#### Stroke & Border (`border-ttdk-stroke-*`)

| Token Tailwind | CSS Variable | Light Mode | Dark Mode |
| --- | --- | --- | --- |
| `ttdk-stroke-subtle` | `--ttdk-stroke-subtle` | `#e4e5e7` | `#313336` |
| `ttdk-stroke-divider` | `--ttdk-stroke-divider` | `#cacccf` | `#4a4f53` |
| `ttdk-stroke-strong` | `--ttdk-stroke-strong` | `#7b828a` | `#7b828a` |
| `ttdk-stroke-inverse` | `--ttdk-stroke-inverse` | `#141313` | `#ffffff` |
| `ttdk-stroke-focus` | `--ttdk-stroke-border-focus` | `brand-default` | `brand-default` |
| `ttdk-stroke-stay-black` / `-white` | `--ttdk-stroke-stay-*` | `#141313` / `#ffffff` | `#141313` / `#ffffff` |
| `ttdk-stroke-{error,info,success,warning}` | `--ttdk-stroke-status-*` | `red-500`/`blue-500`/`green-500`/`yellow-400` | `*-300` |

- **Ketebalan Stroke**: `--ttdk-stroke-width-thin` (`1px`), `--ttdk-stroke-width-med` (`2px`), `--ttdk-stroke-width-thick` (`4px`).

#### Shimmer & Skeleton Loading

| CSS Variable | Light Mode | Dark Mode |
| --- | --- | --- |
| `--ttdk-shimmer-shadow-elevation` | `#1413131a` | `#ffffff0d` |
| `--ttdk-shimmer-shadow-shimmer-base` | `neutral-100` (`#e4e5e7`) | `neutral-800` (`#313336`) |
| `--ttdk-shimmer-shadow-shimmer-highlight` | `neutral-50` (`#f1f2f3`) | `neutral-700` (`#4a4f53`) |

### 2.6 Token Visualisasi Data (Chart Colors)

- **Categorical Data (`ttdk-chart-01` .. `ttdk-chart-10`)**:
  `indigo-400`, `violet-400`, `red-400`, `turqoise-400`, `orange-400`, `yellow-400`, `blue-500` (`blue-400` di dark mode), `pink-400`, `green-400`, `purple-400`.
- **Risk Scale (`ttdk-chart-risk-01` .. `ttdk-chart-risk-08`)** — gradasi risiko rendah ke tinggi:
  `green-600` → `green-500` → `lime-400` → `yellow-400` → `coral-400` → `orange-400` → `red-500` → `red-600`.
- **Set Data (`ttdk-chart-set-01` .. `ttdk-chart-set-07`)** — gradasi berbasis brand aktif:
  `brand-200` → `brand-300` → `brand-400` → `brand-500` → `brand-600` → `brand-700` → `brand-800` (`brand-100` pada `07` di dark mode).
- **Single Data Primary (`ttdk-chart-single-primary`)**: `brand-500`.

---

## 3. Tipografi (Manrope)

### 3.1 Font Family & Weight

- **Sans (`font-sans`)**: `'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`
- **Mono (`font-mono`)**: `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace`
- **Font Weights**:
  - Regular (`400`): `--ttdk-font-weight-regular` (`font-normal`)
  - Medium (`500`): `--ttdk-font-weight-medium` (`font-medium`)
  - Semibold (`600`): `--ttdk-font-weight-semibold` (`font-semibold`)
  - Bold (`700`): `--ttdk-font-weight-bold` (`font-bold`)
  - Extrabold (`800`): `--ttdk-font-weight-extrabold` (`font-extrabold`)

### 3.2 Skala Ukuran & Line Height Resmi

| Kategori | Nama Resmi | Size | Weight | Line Height | Token Tailwind | CSS Variable |
| --- | --- | --- | --- | --- | --- | --- |
| **Display** | Display 64 | `64px` | Bold (`700`) | `125%` (`80px`) | `text-ttdk-64 leading-ttdk-heading` | `--ttdk-font-size-64` |
| **Display** | Display 48 | `48px` | Bold (`700`) | `125%` (`60px`) | `text-ttdk-48 leading-ttdk-heading` | `--ttdk-font-size-48` |
| **Display** | Display 32 | `32px` | Bold (`700`) | `125%` (`40px`) | `text-ttdk-32 leading-ttdk-heading` | `--ttdk-font-size-32` |
| **Title** | Title 24 XtraBold | `24px` | ExtraBold (`800`) | `125%` (`30px`) | `text-ttdk-24 leading-ttdk-heading` | `--ttdk-font-size-24` |
| **Title** | Title 20 Bold | `20px` | Bold (`700`) | `125%` (`25px`) | `text-ttdk-20 leading-ttdk-heading` | `--ttdk-font-size-20` |
| **Title** | Title 18 Semibold | `18px` | SemiBold (`600`) | `125%` (`22px`) | `text-ttdk-18 leading-ttdk-heading` | `--ttdk-font-size-18` |
| **Paragraph** | Paragraph 16 Regular | `16px` | Regular (`400`) | `150%` (`24px`) | `text-ttdk-16 leading-ttdk-body` | `--ttdk-font-size-16` |
| **Paragraph** | Paragraph 14 Regular | `14px` | Regular (`400`) | `150%` (`21px`) | `text-ttdk-14 leading-ttdk-body` | `--ttdk-font-size-14` |
| **Paragraph** | Paragraph 12 Regular | `12px` | Regular (`400`) | `150%` (`18px`) | `text-ttdk-12 leading-ttdk-body` | `--ttdk-font-size-12` |
| **Micro** | Micro 10 / 9 | `10px` / `9px` | Medium/Bold | `100%` | `text-ttdk-10` / `text-ttdk-9` (`leading-ttdk-tight`) | `--ttdk-font-size-10`, `--ttdk-font-size-9` |

- **Line Height Tokens**: `--ttdk-line-height-tight` (`100%`), `--ttdk-line-height-heading` (`125%`), `--ttdk-line-height-body` (`150%`).

---

## 4. Spacing, Border Radius, Ukuran Card & Elevation

### 4.1 Spacing Scale (14 T-Shirt + 14 Alias Numerik)

Gunakan prefix `ttdk-*` di Tailwind (mis. `p-ttdk-md`, `gap-ttdk-24`, `mt-ttdk-lg`) agar skala spacing bawaan Tailwind tidak tertimpa.

| T-Shirt | Numerik | Nilai | CSS Variable | Penggunaan Umum |
| --- | --- | --- | --- | --- |
| `ttdk-none` | `ttdk-0` | `0px` | `--ttdk-spacing-none` / `0` | Reset spacing |
| `ttdk-xxxs` | `ttdk-2` | `2px` | `--ttdk-spacing-xxxs` / `2` | Gap mikro badge/ikon |
| `ttdk-xxs` | `ttdk-4` | `4px` | `--ttdk-spacing-xxs` / `4` | Padding vertikal tag rapat |
| `ttdk-xs` | `ttdk-8` | `8px` | `--ttdk-spacing-xs` / `8` | Gap antar elemen inline |
| `ttdk-sm` | `ttdk-12` | `12px` | `--ttdk-spacing-sm` / `12` | Padding input, gap form field |
| `ttdk-md` | `ttdk-16` | `16px` | `--ttdk-spacing-md` / `16` | Margin mobile, padding card ringkas |
| `ttdk-lg` | `ttdk-24` | `24px` | `--ttdk-spacing-lg` / `24` | Padding card standar, gutter grid desktop |
| `ttdk-xl` | `ttdk-32` | `32px` | `--ttdk-spacing-xl` / `32` | Margin kontainer desktop, antar section |
| `ttdk-xxl` | `ttdk-48` | `48px` | `--ttdk-spacing-xxl` / `48` | Spasi antar blok halaman |
| `ttdk-3xl` | `ttdk-64` | `64px` | `--ttdk-spacing-3xl` / `64` | Hero section padding |
| `ttdk-4xl` | `ttdk-80` | `80px` | `--ttdk-spacing-4xl` / `80` | Section landing besar |
| `ttdk-5xl` | `ttdk-128` | `128px` | `--ttdk-spacing-5xl` / `128` | Jarak layout skala besar |
| `ttdk-6xl` | `ttdk-256` | `256px` | `--ttdk-spacing-6xl` / `256` | Lebar panel / sidebar referensi |
| `ttdk-7xl` | `ttdk-1000` | `1000px` | `--ttdk-spacing-7xl` / `1000` | Batas maksimum utilitas |

### 4.2 Border Radius (Umum & Input)

#### Radius Kontainer & Komponen (`rounded-ttdk-*`)

| Token Tailwind | CSS Variable | Nilai | Padanan Bawaan | Penggunaan Resmi |
| --- | --- | --- | --- | --- |
| `rounded-ttdk-none` | `--ttdk-radius-none` | `0px` | `rounded-none` | Sudut lancip |
| `rounded-ttdk-xs` | `--ttdk-radius-xs` | `6px` | `rounded-md` | Tag kecil, badge rapat |
| `rounded-ttdk-sm` | `--ttdk-radius-sm` | `8px` | `rounded-lg` | Input, button, selectbox standar |
| `rounded-ttdk-md` | `--ttdk-radius-md` | `12px` | `rounded-xl` | Card konten, dialog, popover |
| `rounded-ttdk-lg` | `--ttdk-radius-lg` | `16px` | `rounded-2xl` | Modal besar, surface card |
| `rounded-ttdk-xl` | `--ttdk-radius-xl` | `24px` | `rounded-3xl` | Hero banner, panel ekstra besar |
| `rounded-ttdk-round` | `--ttdk-radius-round` | `50px` | `rounded-[50px]` | Pill button lebar |
| `rounded-ttdk-full` | `--ttdk-radius-full` | `9999px` | `rounded-full` | Lingkaran penuh / avatar / pill |

#### Radius Khusus Input (`rounded-ttdk-input-*`)

`input-none` (`0px`), `input-xs` (`2px`), `input-sm` (`4px`), `input-md` (`6px`), `input-lg` (`8px`), `input-xl` (`12px`), `input-2xl` (`16px`), `input-round` (`50px`), `input-full` (`9999px`).

### 4.3 Card Size Tokens

| CSS Variable | Nilai | Keterangan |
| --- | --- | --- |
| `--ttdk-card-size-1-1` | `1128px` | Lebar penuh grid desktop 12 kolom |
| `--ttdk-card-size-1-2` | `552px` | Lebar 1/2 grid desktop (6 kolom) |
| `--ttdk-card-size-1-3` | `360px` | Lebar 1/3 grid desktop (4 kolom) |
| `--ttdk-card-size-1-4` | `264px` | Lebar 1/4 grid desktop (3 kolom) |
| `--ttdk-card-size-mobile` | `328px` | Lebar card standar mobile |

### 4.4 Elevation Shadows (`shadow-ttdk-*`)

| Token Tailwind | CSS Variable | Nilai | Penggunaan |
| --- | --- | --- | --- |
| `shadow-ttdk-sm` | `--ttdk-shadow-sm` | `0px 1px 10px 0px #00000014` | Card default, bottom nav |
| `shadow-ttdk-md` | `--ttdk-shadow-md` | `0px 1px 15px 0px #0000001a` | Dropdown, popover |
| `shadow-ttdk-lg` | `--ttdk-shadow-lg` | `0px 4px 12px 0px #30313533` | Modal, dialog mengambang |
| `shadow-ttdk-top` | `--ttdk-shadow-top` | `0px 4px 12px 0px #30313533` | Elevasi atas |
| `shadow-ttdk-bottom` | `--ttdk-shadow-bottom` | `0px 4px 16px 0px #00000014` | Sticky header |
| `shadow-ttdk-right` | `--ttdk-shadow-right` | `4px 0px 16px 0px #00000014` | Sidebar kiri |
| `shadow-ttdk-left` | `--ttdk-shadow-left` | `-4px 0px 16px 0px #00000014` | Drawer kanan |

---

## 5. Responsive Breakpoints & Sistem Grid

### Breakpoints Resmi TTDK

Gunakan prefix `ttdk-sm:`, `ttdk-md:`, `ttdk-lg:`, `ttdk-xl:` bila ingin memakai breakpoint resmi TTDK tanpa mengubah perilaku `sm`/`md`/`lg`/`xl` bawaan Tailwind:

| Token | CSS Variable | Nilai |
| --- | --- | --- |
| `ttdk-xs` | `--ttdk-screen-xs` | `0px` |
| `ttdk-sm` | `--ttdk-screen-sm` | `600px` |
| `ttdk-md` | `--ttdk-screen-md` | `900px` |
| `ttdk-lg` | `--ttdk-screen-lg` | `1200px` |
| `ttdk-xl` | `--ttdk-screen-xl` | `1536px` |

### Grid Layout Mobile vs Desktop

| Mode | Jumlah Kolom | Gutter | Margin | CSS Variables |
| --- | --- | --- | --- | --- |
| **Mobile** | `4` | `16px` | `16px` | `--ttdk-grid-mobile-{column,gutter,margin}` |
| **Desktop** | `12` | `24px` | `32px` | `--ttdk-grid-desktop-{column,gutter,margin}` |

---

## 6. Ringkasan Panduan Penulisan (UX Writing SATUSEHAT)

Mengacu pada halaman `/design-system/panduan-penulisan`:

1. **Tone of Voice & Persona**:
   - **Terpercaya** (informasi kesehatan akurat), **Solutif**, **Rendah Hati** (sapaan *"Anda"*, semi-formal tidak kaku), dan **Empati**.
2. **Aturan Penulisan**:
   - **CTA Button**: Gunakan **Title Case** dan kata kerja aksi yang jelas (mis. *Simpan Perubahan*, *Kirim Laporan*).
   - **Tanggal & Waktu**: Format `dd MMM yyyy` dengan 3 huruf awal bulan (mis. `04 Des 2026`).
   - **Angka**: Gunakan angka numerik untuk efisiensi baca (mis. `3 kesempatan`, bukan `tiga kesempatan`).
   - **Singkatan Resmi**: Konsisten memakai istilah baku seperti `Puskesmas`, `Posyandu`, `Balita`, `PIDI`.
3. **Pesan Error & Notifikasi**:
   - **Error Message (User vs System)**: Jangan menyalahkan pengguna. Struktur: *Judul* (nyatakan masalahnya, mis. `Belum berhasil masuk`) + *Body* (langkah solusi yang dapat dilakukan) + *Button* (maks. 2 pada halaman/modal).
   - **Coachmark**: 1–2 kalimat; judul maks. 22 karakter, body maks. 54 karakter.
   - **Tooltip**: Informasi ringkas tambahan, maks. 240 karakter.

---

## 7. Katalog 27 Komponen Resmi & Pola UI di Laravel Blade

Dokumentasi resmi SATUSEHAT Design System mendefinisikan **27 komponen** berikut:

- **Feedback & Overlay**: `Accordion`, `Alert`, `Banner`, `BottomSheet`, `Modal`, `Popover`, `Toast (Sonner)`, `Tooltip`
- **Data Display**: `Avatar`, `Badge`, `Card`, `Chip`, `Table`
- **Navigation & Layout**: `Breadcrumb`, `Dropdown`, `Grid & Flex`, `Pagination`, `Tabs`
- **Form & Input**: `Button`, `Calendar`, `Checkbox`, `Form`, `Input`, `Input Number`, `Radio`, `Selectbox`, `Textarea`

### Class Komponen Bawaan (`resources/css/app.css`)

- `.form-label` — Label form (`text-sm font-medium text-ttdk-neutral-800`)
- `.form-input` — Input standar dengan border `ttdk-neutral-200`, radius `rounded-xl`, dan focus ring `ttdk-brand-strong` / `ttdk-brand-default/20`
- `.btn-primary` — Tombol utama `bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white rounded-xl`
- `.sidebar-transition` — Transisi halus lebar/margin/transform sidebar (`0.25s cubic-bezier(0.23, 1, 0.32, 1)`)

### Pola Umum di Blade + Tailwind CSS v4 + Alpine.js

- **Card**: `bg-ttdk-bg-card border border-ttdk-stroke-subtle rounded-ttdk-lg shadow-ttdk-sm p-ttdk-lg` (atau `bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-6`)
- **Badge Brand**: `inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700`
- **Badge Status**:
  - Success: `bg-ttdk-success-100 text-ttdk-text-success-strong`
  - Warning: `bg-ttdk-warning-100 text-ttdk-text-warning-strong`
  - Error: `bg-ttdk-error-100 text-ttdk-text-error-strong`
  - Info: `bg-ttdk-info-100 text-ttdk-text-info-strong`
- **Judul & Subjudul Halaman**:
  - Heading: `text-2xl font-bold text-ttdk-black tracking-tight`
  - Deskripsi: `text-sm text-ttdk-neutral-600 mt-1`
- **Wrapper Halaman Dashboard** (lebar penuh tanpa `max-w-7xl`): `px-2 sm:px-4 py-4 flex flex-col gap-6`
