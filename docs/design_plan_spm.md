# Rancangan Desain Modul Standar Pelayanan Minimal (SPM) Puskesmas

Dokumen ini berisi rancangan desain teknis **tabel database, model Eloquent, relasi, enum, controller, form request, routing, dan matriks hak akses** untuk modul **Standar Pelayanan Minimal (SPM) Bidang Kesehatan** pada aplikasi **Sistem Informasi Puskesmas Merdeka** (`sistem-pkm-merdeka`).

Seluruh rancangan mengikuti konvensi codebase eksisting:
- **Stack**: Laravel 12, PHP 8.5, Blade + Tailwind CSS v4 + Alpine.js.
- **Konvensi Database**: Primary key UUID (`$table->uuid('id')->primary()`, `HasUuids`), foreign key `foreignUuid()`, prefix tabel `spm_*`.
- **Konvensi Model**: Namespace `App\Models\SPM\*`, atribut PHP 8 `#[Fillable([...])]`, method `casts(): array`, explicit return types.
- **Model Operasional**: Seluruh pencatatan data SPM bersifat **terpusat di Puskesmas Induk** (1 data capaian per indikator per bulan per tahun, tanpa pemecahan per lokasi/Pustu).

---

## 1. Gambaran Umum & Konteks Domain

### 1.1 Referensi 12 Indikator SPM Puskesmas

Mengacu pada **Permenkes No. 4 Tahun 2019** dan **Permenkes No. 6 Tahun 2024** tentang Standar Teknis Pemenuhan Mutu Pelayanan Dasar pada SPM Bidang Kesehatan Kabupaten/Kota, Puskesmas mengelola 12 indikator pelayanan dasar yang terpetakan ke **5 Klaster ILP** (`master_unit`):

| No | Kode | Nama Indikator SPM | Satuan Default | Klaster ILP Terkait (`master_unit`) |
|---:|------|--------------------|----------------|-------------------------------------|
| 1 | `SPM-01` | Pelayanan Kesehatan Ibu Hamil | Ibu Hamil | Klaster 2 - Ibu dan Anak |
| 2 | `SPM-02` | Pelayanan Kesehatan Ibu Bersalin | Ibu Bersalin | Klaster 2 - Ibu dan Anak |
| 3 | `SPM-03` | Pelayanan Kesehatan Bayi Baru Lahir | Bayi | Klaster 2 - Ibu dan Anak |
| 4 | `SPM-04` | Pelayanan Kesehatan Balita | Balita | Klaster 2 - Ibu dan Anak |
| 5 | `SPM-05` | Pelayanan Kesehatan pada Usia Pendidikan Dasar | Anak | Klaster 2 - Ibu dan Anak |
| 6 | `SPM-06` | Pelayanan Kesehatan pada Usia Produktif | Orang | Klaster 3 - Usia Dewasa dan Lansia |
| 7 | `SPM-07` | Pelayanan Kesehatan pada Usia Lanjut | Lansia | Klaster 3 - Usia Dewasa dan Lansia |
| 8 | `SPM-08` | Pelayanan Kesehatan Penderita Hipertensi | Orang | Klaster 3 - Usia Dewasa dan Lansia |
| 9 | `SPM-09` | Pelayanan Kesehatan Penderita Diabetes Melitus | Orang | Klaster 3 - Usia Dewasa dan Lansia |
| 10 | `SPM-10` | Pelayanan Kesehatan Orang dengan Gangguan Jiwa (ODGJ) Berat | Orang | Klaster 3 - Usia Dewasa dan Lansia |
| 11 | `SPM-11` | Pelayanan Kesehatan Orang Terduga Tuberkulosis (TB) | Orang | Klaster 4 - Penanggulangan Penyakit Menular |
| 12 | `SPM-12` | Pelayanan Kesehatan Orang dengan Risiko Terinfeksi HIV | Orang | Klaster 4 - Penanggulangan Penyakit Menular |

### 1.2 Alur Kerja (Workflow) Data SPM

1. **Master Indikator (`spm_indikator`)**: Admin/Programmer menetapkan daftar indikator SPM beserta Klaster ILP (`unit_id`) dan Penanggung Jawab program (`penanggung_jawab_id`).
2. **Penetapan Target Tahunan (`spm_target`)**: Setiap awal tahun anggaran, Admin/Kepala Puskesmas menetapkan `jumlah_sasaran` dan `target_persentase` (umumnya `100.00%`) untuk masing-masing indikator.
3. **Input Capaian Bulanan (`spm_data_bulanan`)**: Setiap bulan (1–12), PJ Program/Admin menginput `jumlah_terlayani`, catatan, dan opsional bukti dukung (status awal `draft`), lalu mengajukan (`diajukan`) untuk diverifikasi.
4. **Verifikasi Pimpinan**: Kepala Puskesmas (`kapus`) atau Admin memverifikasi data (`diverifikasi`) atau mengembalikan dengan catatan (`ditolak`) untuk diperbaiki.
5. **Audit Trail (`spm_riwayat_data`)**: Setiap perubahan nilai atau perubahan status pada `spm_data_bulanan` dicatat otomatis ke `spm_riwayat_data` (snapshot `nilai_sebelum` dan `nilai_sesudah`).
6. **Evaluasi & RTL (`spm_evaluasi`)**: Pada forum minilokakarya bulanan atau evaluasi triwulan/semester/tahunan, dicatat analisis masalah, akar penyebab, Rencana Tindak Lanjut (RTL), PIC (`pic_pegawai_id`), tenggat waktu, dan progres RTL.

```mermaid
stateDiagram-v2
    [*] --> draft : Input Capaian Bulanan
    draft --> diajukan : Ajukan Verifikasi
    diajukan --> diverifikasi : Disetujui Kapus/Admin
    diajukan --> ditolak : Ditolak dengan Catatan
    ditolak --> diajukan : Perbaikan & Ajukan Ulang
    diverifikasi --> [*]
```

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    master_unit ||--o{ spm_indikator : "unit_id"
    master_pegawai ||--o{ spm_indikator : "penanggung_jawab_id"
    spm_indikator ||--o{ spm_target : "indikator_id"
    users ||--o{ spm_target : "created_by"
    spm_target ||--o{ spm_data_bulanan : "target_id"
    users ||--o{ spm_data_bulanan : "input_by / verified_by"
    spm_data_bulanan ||--o{ spm_riwayat_data : "data_bulanan_id"
    users ||--o{ spm_riwayat_data : "changed_by"
    spm_target ||--o{ spm_evaluasi : "target_id"
    spm_data_bulanan ||--o{ spm_evaluasi : "data_bulanan_id (opsional)"
    master_pegawai ||--o{ spm_evaluasi : "pic_pegawai_id"
    users ||--o{ spm_evaluasi : "evaluated_by"

    spm_indikator {
        uuid id PK
        string kode_indikator UK
        string nama_indikator
        text definisi_operasional
        string satuan
        uuid unit_id FK
        uuid penanggung_jawab_id FK
        boolean is_active
        smallint urutan
        timestamp created_at
        timestamp updated_at
    }

    spm_target {
        uuid id PK
        uuid indikator_id FK
        smallint tahun
        int jumlah_sasaran
        decimal target_persentase
        text keterangan
        uuid created_by FK
        timestamp created_at
        timestamp updated_at
    }

    spm_data_bulanan {
        uuid id PK
        uuid target_id FK
        tinyint bulan
        int jumlah_terlayani
        decimal capaian_persentase
        string status
        text catatan
        string bukti_dukung_path
        uuid input_by FK
        uuid verified_by FK
        timestamp verified_at
        text catatan_verifikasi
        timestamp created_at
        timestamp updated_at
    }

    spm_riwayat_data {
        uuid id PK
        uuid data_bulanan_id FK
        string aksi
        json nilai_sebelum
        json nilai_sesudah
        text alasan_perubahan
        uuid changed_by FK
        timestamp created_at
    }

    spm_evaluasi {
        uuid id PK
        uuid target_id FK
        uuid data_bulanan_id FK
        string periode_tipe
        tinyint periode_nilai
        text analisis_masalah
        text akar_penyebab
        text rencana_tindak_lanjut
        uuid pic_pegawai_id FK
        date tenggat_waktu
        string status_rtl
        uuid evaluated_by FK
        timestamp created_at
        timestamp updated_at
    }
```

---

## 3. Rancangan Skema Tabel (Database Schema)

### 3.1 Tabel `spm_indikator`

Menyimpan daftar master indikator SPM Puskesmas. *(Memperluas migrasi eksisting `2026_11_27_010142_create_indikators_table.php`)*

| Kolom | Tipe | Constraint / Index | Keterangan |
|-------|------|--------------------|------------|
| `id` | `uuid` | `PRIMARY KEY` | Identifier unik indikator |
| `kode_indikator` | `string(30)` | `UNIQUE`, `NOT NULL` | Kode singkat, misal `SPM-01` |
| `nama_indikator` | `string(255)` | `NOT NULL` | Nama resmi indikator SPM |
| `definisi_operasional` | `text` | `NULLABLE` | Penjelasan kriteria pelayanan sesuai standar |
| `satuan` | `string(50)` | `NOT NULL`, default `'Orang'` | Satuan sasaran (`Ibu Hamil`, `Balita`, `Orang`, dll.) |
| `unit_id` | `uuid` | `NULLABLE`, `FK -> master_unit(id)` (`nullOnDelete`) | Klaster ILP pengampu indikator |
| `penanggung_jawab_id` | `uuid` | `NULLABLE`, `FK -> master_pegawai(id)` (`nullOnDelete`) | Pegawai PJ program indikator |
| `is_active` | `boolean` | `NOT NULL`, default `true` | Status aktif indikator |
| `urutan` | `unsignedSmallInteger` | `NOT NULL`, default `0` | Urutan tampil pada tabel & dashboard |
| `created_at` / `updated_at` | `timestamp` | `NULLABLE` | Timestamps Laravel |

```php
Schema::create('spm_indikator', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->string('kode_indikator', 30)->unique();
    $table->string('nama_indikator');
    $table->text('definisi_operasional')->nullable();
    $table->string('satuan', 50)->default('Orang');
    $table->foreignUuid('unit_id')->nullable()->constrained('master_unit')->nullOnDelete();
    $table->foreignUuid('penanggung_jawab_id')->nullable()->constrained('master_pegawai')->nullOnDelete();
    $table->boolean('is_active')->default(true);
    $table->unsignedSmallInteger('urutan')->default(0);
    $table->timestamps();

    $table->index(['is_active', 'urutan']);
});
```

---

### 3.2 Tabel `spm_target`

Menyimpan penetapan sasaran dan target persentase tahunan per indikator.

| Kolom | Tipe | Constraint / Index | Keterangan |
|-------|------|--------------------|------------|
| `id` | `uuid` | `PRIMARY KEY` | Identifier unik target |
| `indikator_id` | `uuid` | `NOT NULL`, `FK -> spm_indikator(id)` (`cascadeOnDelete`) | Referensi indikator SPM |
| `tahun` | `unsignedSmallInteger` | `NOT NULL` | Tahun anggaran (misal `2026`) |
| `jumlah_sasaran` | `unsignedInteger` | `NOT NULL`, default `0` | Total proyeksi sasaran 1 tahun (denominator) |
| `target_persentase` | `decimal(5, 2)` | `NOT NULL`, default `100.00` | Target capaian dalam persen (`0.00`–`100.00`) |
| `keterangan` | `text` | `NULLABLE` | Sumber data proyeksi sasaran (misal proyeksi Dinkes) |
| `created_by` | `uuid` | `NULLABLE`, `FK -> users(id)` (`nullOnDelete`) | User pembuat target |
| `created_at` / `updated_at` | `timestamp` | `NULLABLE` | Timestamps Laravel |

- **Unique Constraint**: `UNIQUE (indikator_id, tahun)` — setiap indikator hanya memiliki 1 target per tahun.

```php
Schema::create('spm_target', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->foreignUuid('indikator_id')->constrained('spm_indikator')->cascadeOnDelete();
    $table->unsignedSmallInteger('tahun');
    $table->unsignedInteger('jumlah_sasaran')->default(0);
    $table->decimal('target_persentase', 5, 2)->default(100.00);
    $table->text('keterangan')->nullable();
    $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();

    $table->unique(['indikator_id', 'tahun']);
    $table->index('tahun');
});
```

---

### 3.3 Tabel `spm_data_bulanan`

Menyimpan realisasi/capaian bulanan secara terpusat di Puskesmas Induk.

| Kolom | Tipe | Constraint / Index | Keterangan |
|-------|------|--------------------|------------|
| `id` | `uuid` | `PRIMARY KEY` | Identifier unik data bulanan |
| `target_id` | `uuid` | `NOT NULL`, `FK -> spm_target(id)` (`cascadeOnDelete`) | Referensi target tahunan indikator |
| `bulan` | `unsignedTinyInteger` | `NOT NULL` | Nomor bulan (`1` = Januari s.d. `12` = Desember) |
| `jumlah_terlayani` | `unsignedInteger` | `NOT NULL`, default `0` | Jumlah sasaran terlayani pada bulan berjalan (numerator) |
| `capaian_persentase` | `decimal(6, 2)` | `NOT NULL`, default `0.00` | Dihitung sistem: `(jumlah_terlayani / jumlah_sasaran) * 100` (bernilai `0.00` jika sasaran `0`) |
| `status` | `string(20)` | `NOT NULL`, default `'draft'` | Status workflow: `draft`, `diajukan`, `diverifikasi`, `ditolak` |
| `catatan` | `text` | `NULLABLE` | Catatan pelaporan dari petugas/PJ |
| `bukti_dukung_path` | `string(255)` | `NULLABLE` | Path file lampiran/rekap bukti dukung (PDF/Excel/Gambar) |
| `input_by` | `uuid` | `NULLABLE`, `FK -> users(id)` (`nullOnDelete`) | User yang terakhir menginput/mengubah data |
| `verified_by` | `uuid` | `NULLABLE`, `FK -> users(id)` (`nullOnDelete`) | User yang memverifikasi/menolak (Kapus/Admin) |
| `verified_at` | `timestamp` | `NULLABLE` | Waktu verifikasi/penolakan |
| `catatan_verifikasi` | `text` | `NULLABLE` | Catatan atau alasan penolakan dari verifikator |
| `created_at` / `updated_at` | `timestamp` | `NULLABLE` | Timestamps Laravel |

- **Unique Constraint**: `UNIQUE (target_id, bulan)` — menjamin tepat 1 baris capaian pusat per indikator per bulan per tahun.

```php
Schema::create('spm_data_bulanan', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->foreignUuid('target_id')->constrained('spm_target')->cascadeOnDelete();
    $table->unsignedTinyInteger('bulan');
    $table->unsignedInteger('jumlah_terlayani')->default(0);
    $table->decimal('capaian_persentase', 6, 2)->default(0.00);
    $table->string('status', 20)->default('draft');
    $table->text('catatan')->nullable();
    $table->string('bukti_dukung_path')->nullable();
    $table->foreignUuid('input_by')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('verified_at')->nullable();
    $table->text('catatan_verifikasi')->nullable();
    $table->timestamps();

    $table->unique(['target_id', 'bulan']);
    $table->index(['bulan', 'status']);
});
```

---

### 3.4 Tabel `spm_riwayat_data`

Menyimpan audit trail (log historis) yang bersifat *append-only* atas setiap perubahan pada `spm_data_bulanan`.

| Kolom | Tipe | Constraint / Index | Keterangan |
|-------|------|--------------------|------------|
| `id` | `uuid` | `PRIMARY KEY` | Identifier unik log |
| `data_bulanan_id` | `uuid` | `NOT NULL`, `FK -> spm_data_bulanan(id)` (`cascadeOnDelete`) | Data bulanan yang berubah |
| `aksi` | `string(30)` | `NOT NULL` | Jenis aksi: `created`, `updated`, `submitted`, `verified`, `rejected` |
| `nilai_sebelum` | `json` | `NULLABLE` | Snapshot field sebelum perubahan (`null` saat `created`) |
| `nilai_sesudah` | `json` | `NOT NULL` | Snapshot field setelah perubahan |
| `alasan_perubahan` | `text` | `NULLABLE` | Alasan revisi data atau catatan verifikasi |
| `changed_by` | `uuid` | `NULLABLE`, `FK -> users(id)` (`nullOnDelete`) | User pelaku perubahan |
| `created_at` | `timestamp` | `NOT NULL` | Waktu kejadian (tidak memerlukan `updated_at`) |

```php
Schema::create('spm_riwayat_data', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->foreignUuid('data_bulanan_id')->constrained('spm_data_bulanan')->cascadeOnDelete();
    $table->string('aksi', 30);
    $table->json('nilai_sebelum')->nullable();
    $table->json('nilai_sesudah');
    $table->text('alasan_perubahan')->nullable();
    $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('created_at')->useCurrent();

    $table->index(['data_bulanan_id', 'created_at']);
});
```

---

### 3.5 Tabel `spm_evaluasi`

Menyimpan hasil evaluasi kinerja, analisis masalah, akar penyebab, dan Rencana Tindak Lanjut (RTL) untuk indikator SPM.

| Kolom | Tipe | Constraint / Index | Keterangan |
|-------|------|--------------------|------------|
| `id` | `uuid` | `PRIMARY KEY` | Identifier unik evaluasi |
| `target_id` | `uuid` | `NOT NULL`, `FK -> spm_target(id)` (`cascadeOnDelete`) | Referensi target indikator & tahun |
| `data_bulanan_id` | `uuid` | `NULLABLE`, `FK -> spm_data_bulanan(id)` (`nullOnDelete`) | Opsional: mengaitkan evaluasi ke bulan spesifik |
| `periode_tipe` | `string(20)` | `NOT NULL`, default `'bulanan'` | Tipe periode: `bulanan`, `triwulan`, `semester`, `tahunan` |
| `periode_nilai` | `unsignedTinyInteger` | `NULLABLE` | Bulan (`1`–`12`), Triwulan (`1`–`4`), Semester (`1`–`2`), atau `null` untuk `tahunan` |
| `analisis_masalah` | `text` | `NOT NULL` | Uraian kesenjangan capaian terhadap target |
| `akar_penyebab` | `text` | `NULLABLE` | Identifikasi penyebab utama masalah |
| `rencana_tindak_lanjut` | `text` | `NOT NULL` | Langkah perbaikan / intervensi yang direncanakan |
| `pic_pegawai_id` | `uuid` | `NULLABLE`, `FK -> master_pegawai(id)` (`nullOnDelete`) | Pegawai penanggung jawab pelaksanaan RTL |
| `tenggat_waktu` | `date` | `NULLABLE` | Batas waktu penyelesaian RTL |
| `status_rtl` | `string(20)` | `NOT NULL`, default `'belum_mulai'` | Progres RTL: `belum_mulai`, `berjalan`, `selesai` |
| `evaluated_by` | `uuid` | `NULLABLE`, `FK -> users(id)` (`nullOnDelete`) | User pembuat evaluasi |
| `created_at` / `updated_at` | `timestamp` | `NULLABLE` | Timestamps Laravel |

```php
Schema::create('spm_evaluasi', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->foreignUuid('target_id')->constrained('spm_target')->cascadeOnDelete();
    $table->foreignUuid('data_bulanan_id')->nullable()->constrained('spm_data_bulanan')->nullOnDelete();
    $table->string('periode_tipe', 20)->default('bulanan');
    $table->unsignedTinyInteger('periode_nilai')->nullable();
    $table->text('analisis_masalah');
    $table->text('akar_penyebab')->nullable();
    $table->text('rencana_tindak_lanjut');
    $table->foreignUuid('pic_pegawai_id')->nullable()->constrained('master_pegawai')->nullOnDelete();
    $table->date('tenggat_waktu')->nullable();
    $table->string('status_rtl', 20)->default('belum_mulai');
    $table->foreignUuid('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();

    $table->index(['target_id', 'periode_tipe', 'status_rtl']);
});
```

---

## 4. Rancangan Model Eloquent, Enum & Relasi

### 4.1 Backed Enums (`App\Enums\SPM\*`)

Mengikuti aturan proyek (TitleCase Enum keys):

| Enum Class | Backing Type | Cases |
|------------|--------------|-------|
| `App\Enums\SPM\StatusDataBulanan` | `string` | `Draft = 'draft'`, `Diajukan = 'diajukan'`, `Diverifikasi = 'diverifikasi'`, `Ditolak = 'ditolak'` |
| `App\Enums\SPM\AksiRiwayatData` | `string` | `Created = 'created'`, `Updated = 'updated'`, `Submitted = 'submitted'`, `Verified = 'verified'`, `Rejected = 'rejected'` |
| `App\Enums\SPM\PeriodeEvaluasi` | `string` | `Bulanan = 'bulanan'`, `Triwulan = 'triwulan'`, `Semester = 'semester'`, `Tahunan = 'tahunan'` |
| `App\Enums\SPM\StatusRtl` | `string` | `BelumMulai = 'belum_mulai'`, `Berjalan = 'berjalan'`, `Selesai = 'selesai'` |

### 4.2 Struktur Model & Relasi (`App\Models\SPM\*`)

#### 1) `App\Models\SPM\Indikator`
- **Table**: `spm_indikator` (`use HasUuids;`)
- **Fillable**: `kode_indikator`, `nama_indikator`, `definisi_operasional`, `satuan`, `unit_id`, `penanggung_jawab_id`, `is_active`, `urutan`
- **Casts**: `is_active => 'boolean'`, `urutan => 'integer'`
- **Relasi**:
  - `unit(): BelongsTo` → `Unit::class` (`unit_id`)
  - `penanggungJawab(): BelongsTo` → `Pegawai::class` (`penanggung_jawab_id`)
  - `targets(): HasMany` → `Target::class` (`indikator_id`)
  - `dataBulanan(): HasManyThrough` → `DataBulanan::class` melalui `Target::class`
  - `evaluasi(): HasManyThrough` → `Evaluasi::class` melalui `Target::class`
- **Helper / Scope**:
  - `scopeAktif(Builder $query): void` — filter `is_active = true`
  - `targetForYear(int $tahun): ?Target` — mengambil target pada tahun tertentu

#### 2) `App\Models\SPM\Target`
- **Table**: `spm_target` (`use HasUuids;`)
- **Fillable**: `indikator_id`, `tahun`, `jumlah_sasaran`, `target_persentase`, `keterangan`, `created_by`
- **Casts**: `tahun => 'integer'`, `jumlah_sasaran => 'integer'`, `target_persentase => 'decimal:2'`
- **Relasi**:
  - `indikator(): BelongsTo` → `Indikator::class` (`indikator_id`)
  - `creator(): BelongsTo` → `User::class` (`created_by`)
  - `dataBulanan(): HasMany` → `DataBulanan::class` (`target_id`)
  - `evaluasi(): HasMany` → `Evaluasi::class` (`target_id`)
- **Helper Domain**:
  - `totalTerlayani(bool $verifiedOnly = false): int` — akumulasi `jumlah_terlayani` sepanjang tahun
  - `persentaseKumulatif(bool $verifiedOnly = false): float` — `(totalTerlayani / jumlah_sasaran) * 100` (dibulatkan 2 desimal, `0.0` jika `jumlah_sasaran === 0`)

#### 3) `App\Models\SPM\DataBulanan`
- **Table**: `spm_data_bulanan` (`use HasUuids;`)
- **Fillable**: `target_id`, `bulan`, `jumlah_terlayani`, `capaian_persentase`, `status`, `catatan`, `bukti_dukung_path`, `input_by`, `verified_by`, `verified_at`, `catatan_verifikasi`
- **Casts**: `bulan => 'integer'`, `jumlah_terlayani => 'integer'`, `capaian_persentase => 'decimal:2'`, `status => StatusDataBulanan::class`, `verified_at => 'datetime'`
- **Relasi**:
  - `target(): BelongsTo` → `Target::class` (`target_id`)
  - `inputBy(): BelongsTo` → `User::class` (`input_by`)
  - `verifiedBy(): BelongsTo` → `User::class` (`verified_by`)
  - `riwayat(): HasMany` → `RiwayatData::class` (`data_bulanan_id`)
  - `evaluasi(): HasMany` → `Evaluasi::class` (`data_bulanan_id`)
- **Helper Domain**:
  - `hitungCapaianPersentase(): float` — menghitung ulang persentase terhadap `$this->target->jumlah_sasaran`
  - `isEditable(): bool` — `true` saat status `Draft` atau `Ditolak`

#### 4) `App\Models\SPM\RiwayatData`
- **Table**: `spm_riwayat_data` (`use HasUuids;`, `public const UPDATED_AT = null;`)
- **Fillable**: `data_bulanan_id`, `aksi`, `nilai_sebelum`, `nilai_sesudah`, `alasan_perubahan`, `changed_by`, `created_at`
- **Casts**: `aksi => AksiRiwayatData::class`, `nilai_sebelum => 'array'`, `nilai_sesudah => 'array'`, `created_at => 'datetime'`
- **Relasi**:
  - `dataBulanan(): BelongsTo` → `DataBulanan::class` (`data_bulanan_id`)
  - `changedBy(): BelongsTo` → `User::class` (`changed_by`)

#### 5) `App\Models\SPM\Evaluasi`
- **Table**: `spm_evaluasi` (`use HasUuids;`)
- **Fillable**: `target_id`, `data_bulanan_id`, `periode_tipe`, `periode_nilai`, `analisis_masalah`, `akar_penyebab`, `rencana_tindak_lanjut`, `pic_pegawai_id`, `tenggat_waktu`, `status_rtl`, `evaluated_by`
- **Casts**: `periode_tipe => PeriodeEvaluasi::class`, `periode_nilai => 'integer'`, `tenggat_waktu => 'date'`, `status_rtl => StatusRtl::class`
- **Relasi**:
  - `target(): BelongsTo` → `Target::class` (`target_id`)
  - `dataBulanan(): BelongsTo` → `DataBulanan::class` (`data_bulanan_id`)
  - `picPegawai(): BelongsTo` → `Pegawai::class` (`pic_pegawai_id`)
  - `evaluatedBy(): BelongsTo` → `User::class` (`evaluated_by`)

### 4.3 Relasi Balik pada Model Eksisting

| Model Eksisting | Relasi Baru | Target |
|-----------------|-------------|--------|
| `App\Models\Master\Unit` | `indikatorSpm(): HasMany` | `Indikator::class` (`unit_id`) |
| `App\Models\Master\Pegawai` | `indikatorTanggungJawab(): HasMany` | `Indikator::class` (`penanggung_jawab_id`) |
| `App\Models\Master\Pegawai` | `evaluasiRtl(): HasMany` | `Evaluasi::class` (`pic_pegawai_id`) |
| `App\Models\User` | `spmDataInput(): HasMany` | `DataBulanan::class` (`input_by`) |
| `App\Models\User` | `spmDataVerified(): HasMany` | `DataBulanan::class` (`verified_by`) |

---

## 5. Rancangan Controller, Form Request & Routing

### 5.1 Daftar Controller (`App\Http\Controllers\SPM\*`)

| Controller | Tanggung Jawab Utama | Method |
|------------|----------------------|--------|
| `SPMController` | Dashboard analitik SPM (KPI capaian rata-rata, indikator tercapai vs belum tercapai, tren 12 bulan, filter tahun & klaster) dan rekapitulasi tahunan | `index(Request)`, `rekap(Request)` |
| `IndikatorController` | CRUD Master Indikator SPM, filter pencarian, klaster (`unit_id`), dan status aktif | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy` |
| `TargetController` | Penetapan & pengelolaan target tahunan per indikator, termasuk fitur salin target dari tahun sebelumnya | `index`, `create`, `store`, `edit`, `update`, `destroy`, `copyPreviousYear` |
| `DataBulananController` | Input, pembaruan, detail (termasuk riwayat), serta alur verifikasi capaian bulanan (otomatis mencatat `RiwayatData` dalam `DB::transaction`) | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `submit`, `verify`, `reject` |
| `EvaluasiController` | Pencatatan analisis masalah, akar penyebab, RTL, serta pembaruan status penyelesaian RTL | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `updateStatus` |
| `RiwayatDataController` | Tampilan audit log perubahan data bulanan (*read-only*, filter indikator/bulan/aksi/user) | `index`, `show` |

> **Catatan Arsitektur**: Pencatatan ke `spm_riwayat_data` sebaiknya dienkapsulasi ke dalam service/action kecil (misalnya `App\Services\SPM\DataBulananService` atau method terpusat yang dipanggil di dalam `DB::transaction`) agar `store`, `update`, `submit`, `verify`, dan `reject` selalu konsisten dan tidak tercecer di controller.

### 5.2 Form Request (`App\Http\Requests\SPM\*`)

| Form Request | Aturan Validasi Utama |
|--------------|-----------------------|
| `IndikatorRequest` | `kode_indikator` (required, max:30, unique ignore saat update), `nama_indikator` (required, max:255), `definisi_operasional` (nullable, string), `satuan` (required, max:50), `unit_id` (nullable, uuid, exists:`master_unit,id`), `penanggung_jawab_id` (nullable, uuid, exists:`master_pegawai,id`), `is_active` (required, boolean), `urutan` (nullable, integer, min:0) |
| `TargetRequest` | `indikator_id` (required, uuid, exists:`spm_indikator,id`), `tahun` (required, integer, between:2020,2100, unique combo `indikator_id + tahun` ignore saat update), `jumlah_sasaran` (required, integer, min:0), `target_persentase` (required, numeric, between:0,100), `keterangan` (nullable, string, max:1000) |
| `DataBulananRequest` | `target_id` (required, uuid, exists:`spm_target,id`), `bulan` (required, integer, between:1,12, unique combo `target_id + bulan` ignore saat update), `jumlah_terlayani` (required, integer, min:0), `catatan` (nullable, string, max:1000), `alasan_perubahan` (nullable, string, max:500), `bukti_dukung` (nullable, file, mimes:`pdf,jpg,jpeg,png,xlsx,xls`, max:5120) |
| `VerifikasiDataBulananRequest` | `catatan_verifikasi` (required jika `reject`, nullable jika `verify`, string, max:1000) |
| `EvaluasiRequest` | `target_id` (required, uuid, exists:`spm_target,id`), `data_bulanan_id` (nullable, uuid, exists:`spm_data_bulanan,id`), `periode_tipe` (required, Rule::enum(`PeriodeEvaluasi::class`)), `periode_nilai` (nullable, integer, validasi rentang sesuai `periode_tipe`), `analisis_masalah` (required, string), `akar_penyebab` (nullable, string), `rencana_tindak_lanjut` (required, string), `pic_pegawai_id` (nullable, uuid, exists:`master_pegawai,id`), `tenggat_waktu` (nullable, date), `status_rtl` (required, Rule::enum(`StatusRtl::class`)) |

### 5.3 Rancangan Routing (`routes/web.php`)

Mengikuti pola closure `$registerSPMRoutes` yang sudah ada di `routes/web.php`, rute SPM dapat dipasang pada grup role yang berhak mengaksesnya (`admin`, `kepala-puskesmas`, `kepala-tu`, `pegawai`) dengan pembatasan aksi via Policy/Middleware:

```php
$registerSPMRoutes = static function (): void {
    Route::prefix('standar-pelayanan-minimal')->name('spm.')->group(function (): void {
        // Dashboard & Rekap
        Route::get('/', [SPMController::class, 'index'])->name('dashboard');
        Route::get('/rekap', [SPMController::class, 'rekap'])->name('rekap');

        // Master Indikator SPM
        Route::resource('indikator', IndikatorController::class);

        // Target Tahunan
        Route::post('target/salin-tahun-sebelumnya', [TargetController::class, 'copyPreviousYear'])
            ->name('target.copy-previous-year');
        Route::resource('target', TargetController::class)->except(['show']);

        // Capaian / Data Bulanan + Workflow Verifikasi
        Route::resource('capaian', DataBulananController::class)
            ->parameters(['capaian' => 'dataBulanan']);
        Route::post('capaian/{dataBulanan}/ajukan', [DataBulananController::class, 'submit'])
            ->name('capaian.submit');
        Route::post('capaian/{dataBulanan}/verifikasi', [DataBulananController::class, 'verify'])
            ->name('capaian.verify');
        Route::post('capaian/{dataBulanan}/tolak', [DataBulananController::class, 'reject'])
            ->name('capaian.reject');

        // Evaluasi & RTL
        Route::resource('evaluasi', EvaluasiController::class);
        Route::patch('evaluasi/{evaluasi}/status', [EvaluasiController::class, 'updateStatus'])
            ->name('evaluasi.update-status');

        // Riwayat Perubahan (Read-Only)
        Route::resource('riwayat', RiwayatDataController::class)
            ->only(['index', 'show'])
            ->parameters(['riwayat' => 'riwayatData']);
    });
};
```

> **Catatan**: Nama path `capaian` dipetakan langsung ke `DataBulananController` agar sinkron dengan menu sidebar `Capaian` pada `resources/views/components/sidebar/spm.blade.php`.

---

## 6. Matriks Hak Akses (Authorization Matrix)

Penegakan izin disarankan menggunakan Laravel **Policy** (`IndikatorPolicy`, `TargetPolicy`, `DataBulananPolicy`, `EvaluasiPolicy`) berdasarkan `Role` (`admin`, `programmer`, `kapus`, `kepala_tu`, `pegawai`):

| Fitur / Aksi | `admin` / `programmer` | `kapus` | `kepala_tu` | `pegawai` (PJ Program) |
|--------------|:----------------------:|:-------:|:-----------:|:----------------------:|
| Dashboard & Rekap SPM | Lihat | Lihat | Lihat | Lihat |
| Master Indikator (CRUD) | Penuh | Lihat | Lihat | Lihat |
| Target Tahunan (CRUD) | Penuh | Penuh | Lihat | Lihat |
| Data Bulanan — Input / Edit (`draft`/`ditolak`) | Penuh | Lihat | Lihat | Indikator yg diampu (`penanggung_jawab_id`) |
| Data Bulanan — Ajukan (`submit`) | Ya | — | — | Ya (indikator yg diampu) |
| Data Bulanan — Verifikasi / Tolak (`verify`/`reject`) | Ya | Ya | — | — |
| Evaluasi & RTL (CRUD) | Penuh | Penuh | Penuh | Update progres RTL (`pic_pegawai_id`) |
| Riwayat Data (Audit Log) | Lihat | Lihat | Lihat | Lihat (indikator yg diampu) |

---

## 7. Roadmap Implementasi & Catatan Perbaikan Eksisting

### 7.1 Catatan Perbaikan File Eksisting

1. **Migrasi `2026_11_27_010142_create_indikators_table.php`**:
   - Perbaiki method `down()` dari `Schema::dropIfExists('indikators');` menjadi `Schema::dropIfExists('spm_indikator');`.
   - Tambahkan kolom pelengkap (`kode_indikator`, `definisi_operasional`, `satuan`, `unit_id`, `is_active`, `urutan`) sebelum migrasi dijalankan di produksi (atau melalui migrasi alter jika sudah ter-migrate).
2. **Sidebar `resources/views/components/sidebar/spm.blade.php`**:
   - Ganti pengecekan `Route::has('*.spm.dashboard')` / `route('*.spm.dashboard')` menjadi resolusi prefix role dinamis (misal `$rolePrefix = match ($roleSlug) { ... }`), karena helper `route()` tidak mendukung wildcard `*`.
   - Tambahkan tautan menu untuk `Target`, `Evaluasi & RTL`, dan `Riwayat` sesuai hak akses role.
3. **View `resources/views/spm/indikator/index.blade.php` & `create.blade.php`**:
   - Ubah `@extends('layouts.admin')` pada `indikator/index.blade.php` menjadi `@extends('layouts.app')` agar konsisten dengan seluruh halaman master lainnya.
   - Perbaiki label `aria-label` dan subjudul pada `indikator/create.blade.php` yang masih bertuliskan "pegawai".

### 7.2 Tahapan Implementasi Bertahap

- **Tahap 1 — Fondasi Data**: Finalisasi 5 migrasi tabel `spm_*`, 4 Enum status, 5 Model + relasi, dan `SpmIndikatorSeeder` (12 indikator standar Permenkes).
- **Tahap 2 — Master Indikator & Target**: Implementasi `IndikatorController`, `TargetController`, Form Requests, Blade views (mengikuti pola TTDK pada `master/*`), dan feature tests.
- **Tahap 3 — Capaian Bulanan, Verifikasi & Riwayat**: Implementasi `DataBulananController`, `DataBulananService` (perhitungan persentase & pencatatan otomatis `RiwayatData`), `RiwayatDataController`, upload bukti dukung, serta Policy per role.
- **Tahap 4 — Evaluasi/RTL & Dashboard SPM**: Implementasi `EvaluasiController`, agregasi KPI & grafik pada `SPMController` (`spm/dashboard.blade.php`), dan pengujian menyeluruh.
