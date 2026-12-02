# ADR: Peningkatan Keamanan & Modul Pendukung Absensi (Selfie, Perangkat/IP, Audit Anomali, Pengajuan & Hardening)

- **Status**: Proposed
- **Tanggal**: 2026-12-01 13:50 WIB
- **Modul**: Absensi (`App\Http\Controllers\Absensi`, `App\Models\Absensi`, `App\Models\AbsensiPengaturan`, `App\Models\AbsensiAuditLog`, `App\Models\AbsensiPengajuan`, `App\Services\Absensi\*`)
- **Pemangku Kepentingan**: Admin, Programmer, Kepala Puskesmas (`kapus`), Kepala TU (`kepala_tu`), dan Pegawai PKM Merdeka Bogor

---

## Konteks

Modul absensi saat ini telah mendukung pencatatan kehadiran harian berbasis GPS (`absensi.dashboard`), daftar data absensi (`absensi.index`), rekap matriks bulanan ala Excel (`absensi.rekap`), serta pengaturan jam kerja dan shift Sabtu Tim A / Tim B (`absensi.pengaturan`).

Namun, karena presensi dilakukan melalui browser web/mobile, masih terdapat beberapa celah keamanan dan kebutuhan operasional yang belum tertangani:
1. **Titip Absen (*Buddy Punching*)**: Belum ada bukti foto langsung dari kamera maupun deteksi pemakaian 1 perangkat untuk banyak akun di hari yang sama.
2. **Manipulasi Lokasi (*Fake GPS* / *Spoofing*)**: Koordinat dikirim mentah dari client tanpa validasi akurasi GPS maksimal dan tanpa opsi pembatasan jaringan IP/WiFi Puskesmas.
3. **Belum Ada Audit Trail & Deteksi Anomali**: Percobaan presensi gagal (di luar radius, akurasi mencurigakan, beda IP, multi-akun) belum terekam untuk ditinjau pimpinan.
4. **Pengecualian Operasional Puskesmas**: Kegiatan sah seperti **Izin, Sakit, Cuti, Dinas Luar** (Posyandu/Pusling/kunjungan rumah), serta **Koreksi Absensi** (lupa absen) belum memiliki alur pengajuan dan persetujuan berjenjang yang terintegrasi ke rekap bulanan.
5. **Hardening Teknis Endpoint**: Kolom `batas_akhir_pulang` belum ditegakkan pada `keluar()`, endpoint `keluar()` belum menggunakan `DB::transaction()` + `lockForUpdate()`, dan endpoint absensi belum dilindungi *rate limiting*.

---

## Keputusan Arsitektur

### 1. Prinsip Pengaturan Keamanan Fleksibel (Backward-Compatible)
- Seluruh aturan keamanan baru dikendalikan melalui halaman **Pengaturan Absensi** (`absensi_pengaturan`) oleh role `admin`, `programmer`, `kapus`, dan `kepala_tu`.
- Secara default setelah migrasi, toggle ketat (`wajib_selfie`, `blokir_multi_akun_perangkat`, `wajib_wifi_kantor`, `maks_akurasi_gps_meter`) bernilai `false` / `null` agar transisi dapat dilakukan bertahap tanpa mengganggu operasional harian maupun automated test existing.
- Fitur **QR Code Dinamis / Kiosk** tidak dimasukkan dalam cakupan ADR ini dan dapat dievaluasi terpisah di fase berikutnya bila diperlukan.

### 2. Alur Validasi Keamanan Presensi

```mermaid
flowchart TD
    A["Pegawai klik Presensi Masuk / Keluar"] --> B["Rate Limiter (throttle:absensi-submit)"]
    B --> C{"Validasi Batas Waktu\n(batas_awal_masuk / batas_akhir_pulang)"}
    C -- Gagal --> L1["Catat ke absensi_audit_log"]
    C -- Lolos --> D{"Validasi GPS\n(Radius Lokasi & Akurasi Maks)"}
    D -- Gagal --> L1
    D -- Lolos --> E{"Validasi IP / WiFi Kantor\n(jika wajib_wifi_kantor aktif)"}
    E -- Gagal --> L1
    E -- Lolos --> F{"Cek Multi-Akun 1 Perangkat\n(device_hash hari ini)"}
    F -- "Terdeteksi & mode blokir aktif" --> L1
    F -- "Terdeteksi & mode flag" --> G1["Set is_anomali = true + Log Audit"]
    F -- Aman --> G2["Lanjut"]
    G1 --> H{"Validasi Foto Selfie\n(jika wajib_selfie aktif)"}
    G2 --> H
    H -- Gagal --> L1
    H -- Lolos --> I["Simpan Absensi (DB Transaction + lockForUpdate)\n+ Simpan Foto di Private Disk"]
```

### 3. Kebijakan Penyimpanan File Privat
- Foto selfie presensi dan lampiran pengajuan (surat tugas/surat sakit) disimpan pada disk `local` (`storage/app/private/absensi/...`), **bukan** `public/storage`.
- Akses file dilayani melalui route controller terotorisasi (`absensi.foto` dan `absensi.pengajuan.lampiran`) yang hanya mengizinkan pemilik data serta role `admin`, `programmer`, `kapus`, dan `kepala_tu`.

### 4. Kebijakan Pengajuan & Integrasi Rekap
- Jenis pengajuan mencakup: `Izin`, `Sakit`, `Cuti`, `Dinas Luar`, `Koreksi Masuk`, dan `Koreksi Keluar`.
- Saat disetujui oleh `admin`, `programmer`, `kapus`, atau `kepala_tu`, sistem menyinkronkan data ke tabel `absensi` secara otomatis dalam transaksi database dan mencatat jejaknya ke `absensi_audit_log`.
- Status sah non-hadir (`Izin`, `Sakit`, `Cuti`, `Dinas Luar`) tidak dihitung sebagai `tidak_hadir` (Alpha) pada `AbsensiRekapService`, melainkan ditampilkan dengan kode tersendiri (`I`, `S`, `C`, `DL`).

---

## Rancangan Perubahan Teknis

### 1. Skema Database & Model

- **[NEW] Migrasi `add_security_columns_to_absensi_pengaturan_table`**:
  - `wajib_selfie` (`boolean`, default `false`)
  - `maks_akurasi_gps_meter` (`unsignedSmallInteger`, nullable)
  - `blokir_multi_akun_perangkat` (`boolean`, default `false`)
  - `wajib_wifi_kantor` (`boolean`, default `false`)
  - `daftar_ip_kantor` (`text`, nullable — daftar IPv4/IPv6 atau CIDR dipisahkan koma/baris baru)
- **[NEW] Migrasi `add_security_metadata_to_absensi_table`**:
  - `foto_masuk_path`, `foto_keluar_path` (`string(255)`, nullable)
  - `ip_masuk`, `ip_keluar` (`string(45)`, nullable)
  - `user_agent_masuk`, `user_agent_keluar` (`string(255)`, nullable)
  - `device_hash_masuk`, `device_hash_keluar` (`string(64)`, nullable, indexed)
  - `is_anomali` (`boolean`, default `false`, indexed)
  - `catatan_anomali` (`text`, nullable)
- **[NEW] Migrasi `create_absensi_audit_log_table`** (`uuid` primary key):
  - `user_id`, `pegawai_id`, `absensi_id`, `actor_user_id` (FK nullable)
  - `tipe_event` (`string(50)`, indexed), `tingkat` (`string(20)`, indexed), `deskripsi` (`text`)
  - `ip_address`, `user_agent`, `device_hash`, `latitude`, `longitude`, `akurasi_gps`, `metadata` (`json`)
  - `sudah_ditinjau` (`boolean`, default `false`, indexed), `ditinjau_oleh` (FK nullable), `ditinjau_pada` (`timestamp`, nullable)
- **[NEW] Migrasi `create_absensi_pengajuan_table`** (`uuid` primary key):
  - `user_id` (FK), `pegawai_id` (FK nullable)
  - `jenis` (`string(30)`, indexed), `tanggal_mulai` (`date`), `tanggal_selesai` (`date`), `jam_koreksi` (`time`, nullable)
  - `alasan` (`text`), `lampiran_path` (`string(255)`, nullable)
  - `status` (`string(20)`, default `Menunggu`, indexed)
  - `diproses_oleh` (FK nullable), `diproses_pada` (`timestamp`, nullable), `catatan_penyetuju` (`text`, nullable)
- **[MODIFY] `app/Models/AbsensiPengaturan.php`**: Tambah kolom ke `#[Fillable]`, `casts()`, dan helper `parsedAllowedIps(): array`.
- **[MODIFY] `app/Models/Absensi.php`**: Tambah kolom bukti & metadata perangkat ke `#[Fillable]` dan `casts()`.
- **[NEW] Models**: `app/Models/AbsensiAuditLog.php` dan `app/Models/AbsensiPengajuan.php` (`HasUuids`).
- **[NEW] Enums di `app/Enums/Absensi/`**:
  - `TipeEventAudit`: `GagalRadius`, `GagalAkurasiGps`, `GagalIpKantor`, `MultiAkunPerangkat`, `GagalBatasWaktu`, `GagalSelfie`, `PengajuanDisetujui`, `PengajuanDitolak`
  - `TingkatAnomali`: `Info`, `Peringatan`, `Kritis`
  - `JenisPengajuanAbsensi`: `Izin`, `Sakit`, `Cuti`, `DinasLuar`, `KoreksiMasuk`, `KoreksiKeluar`
  - `StatusPengajuanAbsensi`: `Menunggu`, `Disetujui`, `Ditolak`

### 2. Services & Rate Limiting

- **[NEW] `app/Services/Absensi/AbsensiSecurityService.php`**:
  - `resolveDeviceHash(Request $request, ?string $clientDeviceId): string`
  - `validateGpsAccuracy(?float $accuracy, AbsensiPengaturan $pengaturan): array` (mendeteksi nilai manipulatif `<= 0` dan melebihi `maks_akurasi_gps_meter`)
  - `validateOfficeIp(string $ip, AbsensiPengaturan $pengaturan): bool` (menggunakan `Symfony\Component\HttpFoundation\IpUtils::checkIp()`)
  - `detectMultiAccountDevice(string $deviceHash, string $userId, string $tanggal): ?Absensi`
  - `recordAudit(...)` untuk pencatatan konsisten ke `absensi_audit_log`
- **[NEW] `app/Services/Absensi/AbsensiSelfieService.php`**:
  - Validasi base64 image (MIME JPEG/WebP/PNG, `getimagesizefromstring()`, maks 2 MB) dan penyimpanan ke disk `local`.
- **[NEW] `app/Services/Absensi/AbsensiPengajuanService.php`**:
  - `approve()` & `reject()` dalam `DB::transaction()` dengan sinkronisasi otomatis ke tabel `absensi` dan pencatatan ke `absensi_audit_log`.
- **[MODIFY] `app/Services/Absensi/AbsensiRekapService.php`**:
  - Menangani status `Izin`, `Sakit`, `Cuti`, `Dinas Luar` pada matriks bulanan dan CSV export.
- **[MODIFY] `app/Providers/AppServiceProvider.php`**:
  - Daftarkan `RateLimiter::for('absensi-check', ...)` (30/menit per user) dan `RateLimiter::for('absensi-submit', ...)` (12/menit per user).

### 3. Controller, Form Requests, & Rute

- **[MODIFY] `app/Http/Requests/Absensi/SubmitAbsensiRequest.php`**: Tambah validasi `device_id` dan `foto_selfie`.
- **[MODIFY] `app/Http/Requests/Absensi/UpdateAbsensiPengaturanRequest.php`**: Tambah validasi pengaturan keamanan & format IP/CIDR.
- **[MODIFY] `app/Http/Controllers/Absensi/AbsensiController.php`**:
  - Integrasi `AbsensiSecurityService` dan `AbsensiSelfieService` pada `masuk()` dan `keluar()`.
  - Menegakkan `batas_akhir_pulang` dan `DB::transaction()` + `lockForUpdate()` pada `keluar()`.
  - Menambahkan method `foto(Request $request, Absensi $absensi, string $tipe)` dengan otorisasi ketat.
- **[NEW] `app/Http/Controllers/Absensi/AbsensiAuditController.php`**:
  - `index()`, `markReviewed()`, `markAllReviewed()` khusus `admin, programmer, kapus, kepala_tu`.
- **[NEW] `app/Http/Controllers/Absensi/AbsensiPengajuanController.php`** + `StoreAbsensiPengajuanRequest` & `ProcessAbsensiPengajuanRequest`:
  - `index()`, `create()`, `store()`, `lampiran()`, `approve()`, `reject()`.
- **[MODIFY] `routes/web.php`**:
  - Tambah middleware `throttle` pada endpoint presensi, route foto privat, route pengajuan, dan route audit log di dalam `$registerAbsensiRoutes`.

### 4. Antarmuka Pengguna (Blade & Tailwind)

- **[MODIFY] `resources/views/absensi/dashboard.blade.php`**:
  - Pengiriman persistent `device_id` (`localStorage`).
  - Panel **Kamera Selfie Langsung** (`getUserMedia({ video: { facingMode: 'user' } })`) + snapshot `<canvas>` dengan watermark WIB & lokasi serta kompresi JPEG sisi client (tanpa upload galeri).
- **[MODIFY] `resources/views/absensi/pengaturan.blade.php`**:
  - Kartu **Keamanan & Anti-Kecurangan Absensi** dengan toggle fleksibel serta tampilan IP perangkat saat ini.
- **[MODIFY] `resources/views/absensi/index.blade.php` & `rekap.blade.php`**:
  - Badge anomali + modal preview foto selfie pada Data Absensi; kode `I/S/C/DL` pada Rekap Bulanan.
- **[NEW] `resources/views/absensi/audit.blade.php`**:
  - Ringkasan anomali, filter, dan tombol tandai sudah ditinjau.
- **[NEW] `resources/views/absensi/pengajuan/index.blade.php` & `create.blade.php`**:
  - Form pengajuan + upload lampiran serta daftar approval untuk pimpinan.
- **[MODIFY] `resources/views/absensi/partials/nav.blade.php` & `resources/views/components/sidebar/absensi.blade.php`**:
  - Tambah navigasi **Pengajuan** dan **Audit & Anomali**.

---

## Konsekuensi

### Positif
- **Anti Titip Absen & Anti Manipulasi**: Kombinasi foto selfie langsung, deteksi multi-akun per perangkat, validasi akurasi GPS, dan opsi whitelist IP WiFi kantor secara signifikan menekan celah kecurangan.
- **Transparansi & Akuntabilitas**: Setiap percobaan gagal dan persetujuan pengajuan terekam di `absensi_audit_log` untuk pemantauan cepat oleh Kepala TU / Kapus.
- **Adopsi Bertahap Tanpa Hambatan**: Mode fleksibel memungkinkan Puskesmas menyalakan aturan satu per satu (misalnya mulai dari flag anomali dulu sebelum mode blokir).
- **Privasi Data Terjaga**: Foto selfie dan surat sakit/tugas tidak terekspos secara publik.

### Risiko & Mitigasi
- **Akses Kamera Membutuhkan HTTPS**: `navigator.mediaDevices.getUserMedia()` diblokir browser mobile pada HTTP non-localhost. *Mitigasi*: Pastikan produksi menggunakan HTTPS, dan biarkan `wajib_selfie = false` selama lingkungan belum HTTPS.
- **IP Dinamis / NAT WiFi Kantor**: Jika IP publik WiFi Puskesmas berubah, pegawai bisa terblokir saat `wajib_wifi_kantor` aktif. *Mitigasi*: Dukung format CIDR, sediakan tombol salin IP saat ini di halaman Pengaturan, dan biarkan fitur ini opsional.
- **Kapasitas Penyimpanan Foto**: Foto selfie harian akan bertambah seiring waktu. *Mitigasi*: Kompresi JPEG sisi client (maks 720px, kualitas ~0.75) sehingga tiap foto hanya sekitar 40–80 KB.

---

## Rencana Verifikasi

1. **Automated Tests (PHPUnit)**:
   - Regresi: `php artisan test --compact tests/Feature/AbsensiRouteTest.php tests/Feature/AbsensiAdminRekapTest.php tests/Feature/SidebarNavigationTest.php`
   - Feature tests baru: `AbsensiSecurityTest`, `AbsensiAuditTest`, dan `AbsensiPengajuanTest` mencakup validasi pengaturan, batas akhir pulang, akurasi GPS, whitelist IP/CIDR, multi-akun perangkat (flag & blokir), wajib selfie + otorisasi foto privat, rate limit, audit review, dan alur approval pengajuan ke rekap bulanan.
2. **Code Style & Frontend Build**:
   - `vendor/bin/pint --dirty --format agent`
   - `bun run build`
3. **Verifikasi Manual**:
   - Uji toggle keamanan di halaman Pengaturan, pengambilan selfie kamera langsung di Dashboard Absensi, deteksi multi-akun di Audit & Anomali, serta alur pengajuan hingga approval Dinas Luar/Izin di Rekap Bulanan.
