# Referensi Desain — Tema TTDK (SATUSEHAT Design System)

Dokumen ini menjadi referensi desain untuk sistem **PKM Merdeka** berbasis **SATUSEHAT Design System (TTDK Kemenkes RI)** yang terintegrasi dengan **Laravel Blade + Tailwind CSS v4 + Alpine.js**.

- Token CSS mentah: `resources/css/ttdk-tokens.css`
- Integrasi Tailwind v4 (`@theme inline`) & komponen dasar: `resources/css/app.css`

---

## 1. Warna Brand (Active Brand Alias)

Default brand menggunakan **Brand Green (SATUSEHAT Primary)**. Semua token `--ttdk-brand-*` dipetakan ke utility Tailwind `ttdk-brand-*` (mis. `bg-ttdk-brand-700`, `text-ttdk-brand-600`, `border-ttdk-brand-300`).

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

> Untuk memakai skala **Brand Blue** secara eksplisit tanpa mengganti `data-brand`, gunakan class `ttdk-blue-100` sampai `ttdk-blue-900`.

### Mengganti Varian Brand & Tema Gelap

- **Varian Brand Blue**: tambahkan atribut `<html data-brand="primary-blue">`
- **Dark Theme**: tambahkan `<html class="dark">` atau `<html data-theme="dark">`

---

## 2. Warna Netral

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

---

## 3. Warna Status & Palet Primitif

### Status Tokens di Tailwind (`@theme inline`)

| Status | Subtle (`100`) | Default (`500`) | Strong (`700`) |
| --- | --- | --- | --- |
| **Error** | `ttdk-error-100` (`#fdeded`) | `ttdk-error-500` (`#f02d2d`) | `ttdk-error-700` (`#570303`) |
| **Success** | `ttdk-success-100` (`#edfded`) | `ttdk-success-500` (`#3cc14e`) | — (`--ttdk-color-green-700`: `#1b561a`) |
| **Warning** | `ttdk-warning-100` (`#fff9eb`) | `ttdk-warning-500` (`#eebb04`) | — (`--ttdk-color-yellow-700`: `#553b06`) |

### Palet Primitif Lainnya (CSS Variables di `ttdk-tokens.css`)

Tersedia skala `50`–`900` untuk kebutuhan grafik, badge kategori, atau status khusus via `var(--ttdk-color-*)`:

- **Blue**: `#fafcff` (`50`) → `#0968f6` (`500`) → `#070e17` (`900`)
- **Coral**: `#fffbfa` (`50`) → `#ec7303` (`500`) → `#170b02` (`900`)
- **Green**: `#fafffa` (`50`) → `#3cc14e` (`500`) → `#021d06` (`900`)
- **Indigo**: `#fafdff` (`50`) → `#0099f0` (`500`) → `#02121d` (`900`)
- **Lime**: `#fdfffa` (`50`) → `#90c821` (`500`) → `#141d02` (`900`)
- **Orange**: `#fffcfa` (`50`) → `#f3511b` (`500`) → `#1d0802` (`900`)
- **Red**: `#fffafa` (`50`) → `#f02d2d` (`500`) → `#1d0202` (`900`)
- **Turquoise**: `#effbfb` (`50`) → `#006f93` (`500`) → `#02161d` (`900`)
- **Yellow**: `#fffefa` (`50`) → `#eebb04` (`500`) → `#1c1402` (`900`)

---

## 4. Semantic Tokens (Surface, Border, Text)

Dapat dipakai langsung di Tailwind v4 dengan sintaks arbitrary variable seperti `bg-(--ttdk-bg-page)` atau `text-(--ttdk-text-icon-primary)`:

### Surface & Background

| CSS Variable | Light Mode | Dark Mode |
| --- | --- | --- |
| `--ttdk-bg-page` | `#f4f5f7` | `#0d1314` |
| `--ttdk-bg-base-primary` | `#ffffff` | `#141313` |
| `--ttdk-bg-card` | `#ffffff` | `#232323` |
| `--ttdk-bg-inverse` | `#141313` | `#ffffff` |
| `--ttdk-bg-overlay` | `#14131380` | `#1413131a` |
| `--ttdk-bg-secondary-disabled` | `#f1f2f3` | `#313336` |
| `--ttdk-bg-tertiary` | `#313336` | `#313336` |

Status background: `--ttdk-bg-status-{error|info|success|warning}` beserta varian `-strong` dan `-subtle`.

### Stroke & Border

- `--ttdk-stroke-border-focus`: `var(--ttdk-brand-default)`
- `--ttdk-stroke-subtle`: `#e4e5e7` (dark: `#313336`)
- `--ttdk-stroke-divider`: `#cacccf` (dark: `#4a4f53`)
- `--ttdk-stroke-strong`: `#7b828a`
- `--ttdk-stroke-inverse`: `#141313`
- Status stroke: `--ttdk-stroke-status-{error|info|success|warning}`

### Text & Icon

- `--ttdk-text-icon-primary`: `#141313` (dark: `#ffffff`)
- `--ttdk-text-icon-secondary`: `#62686f` (dark: `#969ba2`)
- `--ttdk-text-icon-disabled`: `#969ba2` (dark: `#7b828a`)
- `--ttdk-text-icon-inverse`: `#ffffff` (dark: `#141313`)
- Status text/icon: `--ttdk-text-icon-status-{error|info|success|warning}` beserta varian `-strong`

---

## 5. Tipografi

- **Sans (`font-sans`)**: `'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`
- **Mono (`font-mono`)**: `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace`
- **Font Weights**:
  - Regular: `400` (`--ttdk-font-weight-regular`)
  - Medium: `500` (`--ttdk-font-weight-medium`)
  - Semibold: `600` (`--ttdk-font-weight-semibold`)
  - Bold: `700` (`--ttdk-font-weight-bold`)
  - Extrabold: `800` (`--ttdk-font-weight-extrabold`)

---

## 6. Spacing, Border Radius & Elevation

### Spacing Scale (`--ttdk-spacing-*`)

`0px`, `2px`, `4px`, `8px`, `12px`, `16px`, `24px`, `32px`, `48px`, `64px`

### Border Radius (`--ttdk-radius-*`)

| Token | Nilai | Padanan Tailwind |
| --- | --- | --- |
| `--ttdk-radius-none` | `0px` | `rounded-none` |
| `--ttdk-radius-xs` | `6px` | `rounded-md` |
| `--ttdk-radius-sm` | `8px` | `rounded-lg` |
| `--ttdk-radius-md` | `12px` | `rounded-xl` |
| `--ttdk-radius-lg` | `16px` | `rounded-2xl` |
| `--ttdk-radius-xl` | `24px` | `rounded-3xl` |
| `--ttdk-radius-round` | `50px` | `rounded-[50px]` |
| `--ttdk-radius-full` | `9999px` | `rounded-full` |

### Elevation Shadows

| Token Tailwind | CSS Variable | Nilai |
| --- | --- | --- |
| `shadow-ttdk-sm` | `--ttdk-shadow-sm` | `0px 1px 10px 0px #00000014` |
| `shadow-ttdk-md` | `--ttdk-shadow-md` | `0px 1px 15px 0px #0000001a` |
| `shadow-ttdk-lg` | `--ttdk-shadow-lg` | `0px 4px 12px 0px #30313533` |
| `shadow-ttdk-right` | `--ttdk-shadow-right` | `4px 0px 16px 0px #00000014` |
| — | `--ttdk-shadow-top` | `0px 4px 12px 0px #30313533` |
| — | `--ttdk-shadow-bottom` | `0px 4px 16px 0px #00000014` |
| — | `--ttdk-shadow-left` | `-4px 0px 16px 0px #00000014` |

---

## 7. Komponen & Pola UI Bawaan

### Class Komponen (`resources/css/app.css`)

- `.form-label` — Label form (`text-sm font-medium text-ttdk-neutral-800`)
- `.form-input` — Input standar dengan border `ttdk-neutral-200`, radius `rounded-xl`, dan focus ring `ttdk-brand-strong` / `ttdk-brand-default/20`
- `.btn-primary` — Tombol utama `bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white rounded-xl`
- `.sidebar-transition` — Transisi halus untuk lebar/margin/transform sidebar (`0.25s cubic-bezier(0.23, 1, 0.32, 1)`)

### Pola Umum di Blade

- **Card**: `bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-6`
- **Badge Brand**: `inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700`
- **Judul & Subjudul Halaman**:
  - Heading: `text-2xl font-bold text-ttdk-black tracking-tight`
  - Deskripsi: `text-sm text-ttdk-neutral-600 mt-1`
- **Wrapper Halaman Dashboard** (lebar penuh tanpa `max-w-7xl`): `px-2 sm:px-4 py-4 flex flex-col gap-6`
