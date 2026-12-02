# ADR: Pengaturan Jam & Shift Absensi (Tim A / Tim B) serta Rekap Matriks Bulanan Ala Excel

- **Status**: Accepted
- **Tanggal**: 2026-12-01 09:37 WIB
- **Modul**: Absensi (`App\Http\Controllers\Absensi`, `App\Models\AbsensiPengaturan`, `App\Services\Absensi\AbsensiRekapService`)
- **Pemangku Kepentingan**: Admin, Programmer, Kepala Puskesmas (`kapus`), Kepala TU (`kepala_tu`), dan Pegawai PKM Merdeka Bogor

---

## Konteks

Saat ini modul absensi sudah memiliki halaman presensi berbasis GPS (`absensi.dashboard`), daftar log harian (`absensi.index`), dan rekap bulanan sederhana (`absensi.rekap`) yang hanya menampilkan agregasi jumlah hari hadir, lengkap, dan belum pulang.

Dalam operasional harian Puskesmas Merdeka Bogor, diperlukan dua kapabilitas tambahan:
1. **Pengaturan jam kerja dan jadwal shift Sabtu** yang fleksibel dan dapat dikelola oleh **Admin, Programmer, Kepala Puskesmas, dan Kepala TU**.
2. **Rekap absensi bulanan bergaya matriks Excel** (baris = pegawai, kolom = tanggal `01..31` dengan sub-kolom **Masuk (M)** dan **Keluar (K)** per tanggal) lengkap dengan evaluasi tepat waktu/terlambat/pulang cepat serta fitur **Unduh Excel (CSV)**.

---

## Keputusan Arsitektur

### 1. Aturan Jam Kerja & Shift Tim A / Tim B

- **Jam Masuk Standar**: `07:30` WIB (dapat dikonfigurasi, dengan default toleransi keterlambatan `15` menit).
- **Senin – Kamis**: `07:30` – `16:00` WIB.
- **Sistem Shift Sabtu**:
  - Setiap pegawai dapat ditempatkan pada **Tim A** (`shift_tim = 'A'`), **Tim B** (`shift_tim = 'B'`), atau **Non-Shift** (`null`).
  - **Tim A**: masuk pada **Sabtu ganjil** dalam bulan (Sabtu ke-1, ke-3, dan ke-5 jika ada) pukul `07:30` – `11:30` WIB.
  - **Tim B**: masuk pada **Sabtu genap** dalam bulan (Sabtu ke-2 dan ke-4) pukul `07:30` – `11:30` WIB.
  - Urutan Sabtu dihitung secara deterministik dengan rumus:
    ```php
    $saturdayOrdinal = intdiv($date->day - 1, 7) + 1;
    ```
- **Aturan Hari Jumat (terkait jadwal Sabtu keesokan harinya)**:
  - Jika pada **Sabtu besoknya (`tanggal + 1 hari`)** tim pegawai tersebut **masuk**, maka jam kerja hari Jumat adalah `07:30` – `11:30` WIB.
  - Jika pada **Sabtu besoknya** tim pegawai tersebut **libur** (atau pegawai tidak tergabung dalam tim shift), maka jam kerja hari Jumat adalah `07:30` – `16:30` WIB.
- **Minggu**: Libur.
- **Kebijakan Pulang Cepat**: Pegawai **diperbolehkan** melakukan presensi keluar sebelum jam pulang jadwal (tidak diblokir), namun sistem menandainya sebagai **Pulang Cepat** pada tampilan rekap dan ekspor CSV.
- **Hak Akses Pengaturan**: Hanya role **`admin`**, **`programmer`**, **`kapus`**, dan **`kepala_tu`** yang dapat mengubah pengaturan jam kerja dan penempatan shift Tim A / Tim B. Role `pegawai` mendapat respons `403 Forbidden`.

### 2. Alur Resolusi Jadwal Harian

```mermaid
flowchart TD
    Date["Tanggal (Asia/Jakarta)"] --> DayCheck{"Hari apa?"}
    DayCheck -->|Minggu| Off["Libur"]
    DayCheck -->|Senin - Kamis| MonThu["07:30 - 16:00"]
    DayCheck -->|Sabtu| SatOrd["Hitung urutan Sabtu ke-N = intdiv(tgl - 1, 7) + 1"]
    SatOrd -->|Ganjil 1,3,5| SatA{"Pegawai Tim A?"}
    SatOrd -->|Genap 2,4| SatB{"Pegawai Tim B?"}
    SatA -->|Ya| SatWork["Masuk 07:30 - 11:30"]
    SatA -->|Tidak| Off
    SatB -->|Ya| SatWork
    SatB -->|Tidak| Off
    DayCheck -->|Jumat| NextSat["Cek jadwal Sabtu besoknya (tgl + 1)"]
    NextSat -->|Tim pegawai masuk besok| FriShort["Masuk 07:30 - 11:30"]
    NextSat -->|Tim pegawai libur besok| FriLong["Masuk 07:30 - 16:30"]
```

---

## Rancangan Perubahan Teknis

### 1. Skema Database & Model

- **[NEW] Migrasi `create_absensi_pengaturan_table`**:
  - `id` (`uuid`, primary)
  - `jam_masuk` (`time`, default `'07:30:00'`)
  - `jam_pulang_senin_kamis` (`time`, default `'16:00:00'`)
  - `jam_pulang_jumat_sabtu_masuk` (`time`, default `'11:30:00'`)
  - `jam_pulang_jumat_sabtu_libur` (`time`, default `'16:30:00'`)
  - `jam_pulang_sabtu` (`time`, default `'11:30:00'`)
  - `toleransi_terlambat_menit` (`unsignedSmallInteger`, default `15`)
  - `batas_awal_masuk` (`time`, nullable, default `'06:00:00'`)
  - `batas_akhir_pulang` (`time`, nullable, default `'21:00:00'`)
  - `timestamps`
- **[NEW] Migrasi `add_shift_tim_to_master_pegawai_table`**:
  - Menambah kolom `shift_tim` (`string(10)`, nullable, nilai `'A'` atau `'B'`) pada `master_pegawai`.
- **[NEW] `app/Models/AbsensiPengaturan.php`**:
  - `AbsensiPengaturan::current(): self` mengambil record konfigurasi aktif atau membuat default otomatis (`firstOrCreate`).
  - `resolveScheduleForDate(Carbon $date, ?string $shiftTim): array` mengembalikan `is_working_day`, `jam_masuk`, `jam_pulang`, `batas_terlambat`, dan `keterangan`.
- **[MODIFY] `app/Models/Master/Pegawai.php`**:
  - Menambahkan `'shift_tim'` ke `#[Fillable([...])]`.

### 2. Service Rekap Matriks & Ekspor CSV

- **[NEW] `app/Services/Absensi/AbsensiRekapService.php`**:
  - `buildMonthlyMatrix(Collection $pegawais, Carbon $periodeStart, AbsensiPengaturan $pengaturan): array`
    - Menggunakan **1 query** `Absensi::query()->whereIn('user_id', $userIds)->whereBetween('tanggal', [$start, $end])->get()` (bebas N+1).
    - Menghasilkan daftar hari `1..daysInMonth` beserta singkatan hari Indonesia dan penanda `Tim A` / `Tim B` di hari Sabtu.
    - Mengevaluasi status setiap sel (`masuk`, `keluar`, `terlambat`, `pulang_cepat`, `is_working_day`) dan ringkasan per pegawai (`hadir`, `terlambat`, `pulang_cepat`, `belum_pulang`, `tidak_hadir`).
  - `generateCsv(Collection $pegawais, Carbon $periodeStart, AbsensiPengaturan $pengaturan): string`
    - Menghasilkan file CSV ber-UTF-8 BOM (`"\xEF\xBB\xBF"`) siap buka di Microsoft Excel dengan kolom:
      `No`, `Nama Pegawai`, `NIP`, `Tim Shift`, `Jabatan`, `Unit`, `01 Masuk`, `01 Keluar`, ..., `31 Masuk`, `31 Keluar`, `Total Hadir`, `Terlambat`, `Pulang Cepat`, `Belum Pulang`.

### 3. Controller, Form Requests, & Rute

- **[NEW] `app/Http/Requests/Absensi/UpdateAbsensiPengaturanRequest.php`** — validasi jam kerja dan otorisasi `admin`, `programmer`, `kapus`, `kepala_tu`.
- **[NEW] `app/Http/Requests/Absensi/UpdateShiftPegawaiRequest.php`** — validasi pembagian massal `shifts.* => nullable|in:A,B`.
- **[MODIFY] `app/Http/Controllers/Absensi/AbsensiController.php`**:
  - `absensiPage()`: mengirim `$pengaturan` dan `$jadwalHariIni` ke dashboard presensi.
  - `masuk()`: validasi `batas_awal_masuk` dan otomatis menetapkan status `'Terlambat'` bila melewati `batas_terlambat`.
  - `keluar()`: tetap mengizinkan pulang cepat (tidak diblokir) dengan informasi jam keluar.
  - `rekap()` & `exportRekap()`: memakai `AbsensiRekapService` untuk tampilan matriks dan unduhan CSV.
  - `pengaturan()`, `updatePengaturan()`, `updateShiftPegawai()`: manajemen jam kerja & shift pegawai.
- **[MODIFY] `routes/web.php`**:
  - `GET /rekap/export` (`absensi.rekap.export`)
  - `GET /pengaturan` (`absensi.pengaturan`), `PUT /pengaturan` (`absensi.pengaturan.update`), `PUT /pengaturan/shift` (`absensi.pengaturan.shift`) dengan middleware `role:admin,programmer,kapus,kepala_tu`.

### 4. Antarmuka Pengguna (Blade & Tailwind)

- **[NEW] `resources/views/absensi/pengaturan.blade.php`**: form pengaturan jam kerja & tabel penempatan shift Tim A / Tim B per pegawai.
- **[MODIFY] `resources/views/absensi/rekap.blade.php`**: tabel matriks tanggal `01..31` (kolom kiri *sticky*, header 2 baris dengan sub-kolom `M` & `K`, indikator warna tepat waktu/terlambat/pulang cepat/libur, ringkasan di kanan) + tombol **Unduh Excel (CSV)**.
- **[MODIFY] `resources/views/absensi/partials/nav.blade.php` & `resources/views/components/sidebar/absensi.blade.php`**: tautan **Pengaturan Jam** khusus `admin`, `programmer`, `kapus`, dan `kepala_tu`.
- **[MODIFY] `resources/views/absensi/dashboard.blade.php`**: info jadwal kerja hari ini sesuai tim shift pegawai.

---

## Konsekuensi

### Positif
- Aturan jadwal kompleks Puskesmas (Senin–Kamis, Jumat kondisional, Sabtu shift ganjil/genap) terpusat di satu titik (`AbsensiPengaturan::resolveScheduleForDate`) sehingga konsisten antara proses presensi, tampilan rekap, dan ekspor CSV.
- Ekspor CSV menggunakan native PHP `fputcsv` + UTF-8 BOM tanpa menambah dependensi Composer baru.
- Query matriks dioptimalkan menjadi 1 query per halaman sehingga tetap cepat untuk puluhan hingga ratusan pegawai.

### Trade-off / Catatan
- Format ekspor berupa `.csv` (UTF-8 BOM) yang kompatibel penuh dengan Microsoft Excel dan LibreOffice Calc; jika di kemudian hari dibutuhkan styling sel `.xlsx` (warna/merged cell), dapat dipertimbangkan penambahan paket seperti `openspout/openspout` atau `maatwebsite/excel`.
- Perubahan jam kerja berlaku dinamis terhadap evaluasi rekap (terlambat/pulang cepat dihitung terhadap konfigurasi aktif saat rekap dilihat), sementara `status` saat check-in tetap tersimpan historis di tabel `absensi`.

---

## Rencana Verifikasi

### Automated Tests (`tests/Feature/AbsensiAdminRekapTest.php`)
```bash
php artisan test --compact tests/Feature/AbsensiAdminRekapTest.php tests/Feature/AbsensiRouteTest.php
vendor/bin/pint --dirty --format agent
```
Skenario yang diuji:
1. Resolusi jadwal Senin–Kamis (`07:30–16:00`), Sabtu ganjil (Tim A `07:30–11:30`, Tim B libur), Sabtu genap (Tim B `07:30–11:30`, Tim A libur), Jumat sebelum Sabtu ganjil (Tim A `11:30`, Tim B `16:30`), dan Jumat sebelum Sabtu genap (Tim B `11:30`, Tim A `16:30`).
2. Hak akses `admin`, `programmer`, `kapus`, `kepala_tu` dapat mengubah pengaturan & shift; role `pegawai` mendapat `403`.
3. Presensi `masuk()` menandai `Terlambat` bila lewat batas toleransi; `keluar()` tetap mengizinkan pulang cepat.
4. Halaman `rekap` menampilkan matriks `M`/`K` per tanggal dan `rekap.export` menghasilkan CSV UTF-8 BOM yang valid.
