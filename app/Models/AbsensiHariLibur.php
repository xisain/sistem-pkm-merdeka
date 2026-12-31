<?php

namespace App\Models;

use App\Enums\Absensi\KategoriHariLibur;
use Database\Factories\AbsensiHariLiburFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'tanggal',
    'nama',
    'kategori',
    'sumber',
    'keterangan',
    'is_active',
    'blokir_presensi',
    'created_by',
    'updated_by',
])]
class AbsensiHariLibur extends Model
{
    /** @use HasFactory<AbsensiHariLiburFactory> */
    use HasFactory, HasUuids;

    protected $table = 'absensi_hari_libur';

    protected static function booted(): void
    {
        static::saved(static function (self $model): void {
            if ($model->tanggal !== null) {
                self::forgetCacheForYear((int) $model->tanggal->year);
            }
            $originalTanggal = $model->getOriginal('tanggal');
            if ($originalTanggal !== null) {
                self::forgetCacheForYear((int) Carbon::parse($originalTanggal)->year);
            }
        });

        static::deleted(static function (self $model): void {
            if ($model->tanggal !== null) {
                self::forgetCacheForYear((int) $model->tanggal->year);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kategori' => KategoriHariLibur::class,
            'is_active' => 'boolean',
            'blokir_presensi' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query
            ->where('tanggal', '>=', sprintf('%04d-01-01', $year))
            ->where('tanggal', '<', sprintf('%04d-01-01', $year + 1));
    }

    public static function cacheKeyForYear(int $year): string
    {
        return "absensi:hari-libur:active:{$year}";
    }

    public static function forgetCacheForYear(int $year): void
    {
        Cache::forget(self::cacheKeyForYear($year));
    }

    /**
     * Find an active holiday matching the given date (cached per year to avoid N+1).
     */
    public static function findActiveOnDate(Carbon $date): ?self
    {
        $year = (int) $date->year;

        /** @var array<string, array{id: string, tanggal: string, nama: string, kategori: string, sumber: string, keterangan: ?string, blokir_presensi: bool}> $map */
        $map = Cache::remember(
            self::cacheKeyForYear($year),
            now()->addMinutes(30),
            static function () use ($year): array {
                return self::query()
                    ->aktif()
                    ->forYear($year)
                    ->get(['id', 'tanggal', 'nama', 'kategori', 'sumber', 'keterangan', 'blokir_presensi'])
                    ->mapWithKeys(static fn (self $item): array => [
                        $item->tanggal->toDateString() => [
                            'id' => (string) $item->id,
                            'tanggal' => $item->tanggal->toDateString(),
                            'nama' => (string) $item->nama,
                            'kategori' => $item->kategori->value,
                            'sumber' => (string) $item->sumber,
                            'keterangan' => $item->keterangan,
                            'blokir_presensi' => (bool) $item->blokir_presensi,
                        ],
                    ])
                    ->all();
            },
        );

        $entry = $map[$date->toDateString()] ?? null;

        if ($entry === null) {
            return null;
        }

        $model = new self;
        $model->forceFill([
            'id' => $entry['id'],
            'tanggal' => $entry['tanggal'],
            'nama' => $entry['nama'],
            'kategori' => $entry['kategori'],
            'sumber' => $entry['sumber'],
            'keterangan' => $entry['keterangan'],
            'is_active' => true,
            'blokir_presensi' => (bool) ($entry['blokir_presensi'] ?? true),
        ]);
        $model->exists = true;

        return $model;
    }

    public function sumberLabel(): string
    {
        return match ($this->sumber) {
            'skb_api' => 'SKB 3 Menteri (API)',
            'skb_preset' => 'SKB 3 Menteri',
            default => 'Manual',
        };
    }
}
