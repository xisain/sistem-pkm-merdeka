<?php

namespace App\Models\Administrasi;

use App\Enums\Administrasi\JenisSuratMedis;
use App\Models\Master\Pegawai;
use App\Models\User;
use Database\Factories\Administrasi\SuratMedisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'jenis',
    'nomor_surat',
    'nomor_urut',
    'tahun',
    'bulan',
    'tanggal_surat',
    'nama_pasien',
    'nik',
    'tempat_lahir',
    'tanggal_lahir',
    'umur',
    'jenis_kelamin',
    'pekerjaan',
    'alamat',
    'tinggi_badan',
    'berat_badan',
    'tekanan_darah',
    'nadi',
    'suhu_tubuh',
    'golongan_darah',
    'buta_warna',
    'keperluan',
    'hasil_pemeriksaan',
    'lama_istirahat_hari',
    'tanggal_mulai_istirahat',
    'tanggal_selesai_istirahat',
    'diagnosis',
    'catatan',
    'dokter_pegawai_id',
    'nama_dokter',
    'nip_dokter',
    'sip_dokter',
    'jabatan_dokter',
    'created_by',
    'updated_by',
])]
class SuratMedis extends Model
{
    /** @use HasFactory<SuratMedisFactory> */
    use HasFactory, HasUuids;

    protected $table = 'surat_medis';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisSuratMedis::class,
            'nomor_urut' => 'integer',
            'tahun' => 'integer',
            'bulan' => 'integer',
            'tanggal_surat' => 'date',
            'tanggal_lahir' => 'date',
            'umur' => 'integer',
            'tinggi_badan' => 'integer',
            'berat_badan' => 'decimal:2',
            'nadi' => 'integer',
            'suhu_tubuh' => 'decimal:1',
            'lama_istirahat_hari' => 'integer',
            'tanggal_mulai_istirahat' => 'date',
            'tanggal_selesai_istirahat' => 'date',
        ];
    }

    public function dokterPegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'dokter_pegawai_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function jenisKelaminLabel(): string
    {
        return $this->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki';
    }

    public function tempatTanggalLahirLabel(): string
    {
        $tanggal = $this->tanggal_lahir?->translatedFormat('d F Y');

        if (filled($this->tempat_lahir) && $tanggal !== null) {
            return "{$this->tempat_lahir}, {$tanggal}";
        }

        if ($tanggal !== null) {
            return $tanggal;
        }

        return filled($this->tempat_lahir) ? (string) $this->tempat_lahir : '-';
    }

    public function lamaIstirahatTerbilang(): string
    {
        $hari = (int) ($this->lama_istirahat_hari ?? 0);

        if ($hari <= 0) {
            return '-';
        }

        $terbilang = self::angkaKeTerbilang($hari);

        return "{$hari} ({$terbilang}) hari";
    }

    public static function angkaKeTerbilang(int $angka): string
    {
        $satuan = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima',
            'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
        ];

        if ($angka < 12) {
            return $satuan[$angka];
        }

        if ($angka < 20) {
            return $satuan[$angka - 10].' belas';
        }

        if ($angka < 100) {
            $puluhan = intdiv($angka, 10);
            $sisa = $angka % 10;

            return trim($satuan[$puluhan].' puluh '.($sisa > 0 ? $satuan[$sisa] : ''));
        }

        return (string) $angka;
    }
}
