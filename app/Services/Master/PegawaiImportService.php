<?php

namespace App\Services\Master;

use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PegawaiImportService
{
    public const string DEFAULT_PASSWORD = 'merdeka114';

    /**
     * @var list<string>
     */
    public const array HEADERS = [
        'nama',
        'username',
        'password',
        'role',
        'jabatan',
        'unit',
        'jenis_kelamin',
        'nip',
        'nik',
        'tempat',
        'tanggal_lahir',
        'status_perkawinan',
        'agama',
        'status_kepegawaian',
        'golongan_ruang',
        'tmt_golongan',
        'masa_kerja_tahun',
        'masa_kerja_bulan',
        'pendidikan',
        'nama_sekolah',
        'tahun_lulus',
        'nomor_ijazah',
        'wajib_str',
        'str_nomor',
        'str_seumur_hidup',
        'str_periode',
        'str_kadaluarsa',
        'sip_nomor',
        'sip_periode',
        'sip_kadaluarsa',
        'email',
        'nomor_hp',
    ];

    /**
     * Generate a unique username from preferred input, NIP, email, or full name.
     *
     * @param  array<string, bool>  $reservedUsernames
     */
    public function generateUniqueUsername(
        ?string $preferred,
        ?string $nip,
        ?string $email,
        string $nama,
        array $reservedUsernames = []
    ): string {
        $rawBase = match (true) {
            filled($preferred) => (string) $preferred,
            filled($nip) => (string) $nip,
            filled($email) => Str::before((string) $email, '@'),
            default => Str::slug($nama, '.'),
        };

        $base = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]+/', '', $rawBase));
        $base = trim($base, '.-');

        if ($base === '') {
            $base = 'pegawai';
        }

        $base = substr($base, 0, 240);
        $candidate = $base;
        $suffix = 2;

        while (
            isset($reservedUsernames[$candidate])
            || User::query()->where('username', $candidate)->exists()
        ) {
            $candidate = substr($base, 0, 240).$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Generate a UTF-8 BOM CSV template aligned with master_pegawai columns.
     */
    public function generateTemplateCsv(): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS);
        fputcsv($handle, [
            'dr. Contoh Pegawai',
            'contoh.pegawai',
            self::DEFAULT_PASSWORD,
            'pegawai',
            'Dokter Ahli Pertama',
            'Klaster 2 - Ibu dan Anak',
            'L',
            '199001012020011001',
            '1671010101900001',
            'Bogor',
            '1990-01-01',
            'Kawin',
            'Islam',
            'PNS',
            'III/b',
            '2024-01-01',
            '4',
            '6',
            'Profesi Dokter',
            'Universitas Indonesia',
            '2015',
            'UI/FK/2015/001',
            '1',
            '1611100123456789',
            '1',
            '2024-01-01',
            '',
            '503/SIPD/0001/2024',
            '2024-02-01',
            '2029-02-01',
            'contoh.pegawai@pkm-merdeka.go.id',
            '081234567890',
        ]);

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        return $contents === false ? '' : $contents;
    }

    /**
     * Parse and import pegawai records alongside user accounts from a CSV file.
     *
     * @return array{imported: int}
     *
     * @throws ValidationException
     */
    public function import(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        $handle = fopen($realPath, 'r');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibuka.',
            ]);
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                throw ValidationException::withMessages([
                    'file' => 'File CSV kosong.',
                ]);
            }

            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            $rawHeaders = str_getcsv($firstLine, $delimiter);
            $headers = array_map(
                static fn (?string $header): string => strtolower(trim((string) $header)),
                $rawHeaders
            );

            if (! in_array('nama', $headers, true)) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV wajib memiliki kolom "nama". Silakan gunakan template yang tersedia.',
                ]);
            }

            $rolesBySlug = Role::query()
                ->get(['id', 'slug'])
                ->mapWithKeys(static fn (Role $role): array => [strtolower(trim($role->slug)) => $role->id])
                ->all();

            $jabatansByName = Jabatan::query()
                ->get(['id', 'nama_jabatan'])
                ->mapWithKeys(static fn (Jabatan $jabatan): array => [strtolower(trim($jabatan->nama_jabatan)) => $jabatan->id])
                ->all();

            $unitsByName = Unit::query()
                ->get(['id', 'nama_unit'])
                ->mapWithKeys(static fn (Unit $unit): array => [strtolower(trim($unit->nama_unit)) => $unit->id])
                ->all();

            $existingUsernames = User::query()
                ->pluck('username')
                ->filter()
                ->mapWithKeys(static fn (string $username): array => [strtolower($username) => true])
                ->all();

            $existingUserEmails = User::query()
                ->whereNotNull('email')
                ->pluck('email')
                ->mapWithKeys(static fn (string $email): array => [strtolower($email) => true])
                ->all();

            $existingPegawaiEmails = Pegawai::query()
                ->whereNotNull('email')
                ->pluck('email')
                ->mapWithKeys(static fn (string $email): array => [strtolower($email) => true])
                ->all();

            $existingEmails = $existingUserEmails + $existingPegawaiEmails;

            $existingNips = Pegawai::query()
                ->whereNotNull('nip')
                ->pluck('nip')
                ->mapWithKeys(static fn (string $nip): array => [$nip => true])
                ->all();

            $existingNiks = Pegawai::query()
                ->whereNotNull('nik')
                ->pluck('nik')
                ->mapWithKeys(static fn (string $nik): array => [$nik => true])
                ->all();

            $seenUsernames = $existingUsernames;
            $seenEmails = $existingEmails;
            $seenNips = $existingNips;
            $seenNiks = $existingNiks;

            $preparedRows = [];
            $errors = [];
            $lineNumber = 1;

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNumber++;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $assoc = $this->mapRowToHeaders($headers, $row);
                $rowErrors = [];

                $nama = $this->cleanString($assoc['nama'] ?? null);
                if ($nama === null) {
                    $rowErrors[] = 'kolom nama wajib diisi';
                } elseif (mb_strlen($nama) > 255) {
                    $rowErrors[] = 'kolom nama maksimal 255 karakter';
                }

                $roleSlug = strtolower($this->cleanString($assoc['role'] ?? null) ?? 'pegawai');
                $roleId = $rolesBySlug[$roleSlug] ?? null;
                if ($roleId === null) {
                    $rowErrors[] = "role \"{$roleSlug}\" tidak ditemukan";
                }

                $jabatanName = $this->cleanString($assoc['jabatan'] ?? null);
                $jabatanId = $jabatanName !== null ? ($jabatansByName[strtolower($jabatanName)] ?? null) : null;

                $unitName = $this->cleanString($assoc['unit'] ?? null);
                $unitId = $unitName !== null ? ($unitsByName[strtolower($unitName)] ?? null) : null;

                $jenisKelamin = $this->parseJenisKelamin(
                    $this->cleanString($assoc['jenis_kelamin'] ?? null),
                    $rowErrors
                );

                $nip = $this->cleanString($assoc['nip'] ?? null);
                if ($nip !== null) {
                    if (mb_strlen($nip) > 255) {
                        $rowErrors[] = 'NIP maksimal 255 karakter';
                    } elseif (isset($seenNips[$nip])) {
                        $rowErrors[] = "NIP \"{$nip}\" sudah digunakan";
                    } else {
                        $seenNips[$nip] = true;
                    }
                }

                $nik = $this->cleanString($assoc['nik'] ?? null);
                if ($nik !== null) {
                    if (mb_strlen($nik) !== 16) {
                        $rowErrors[] = 'NIK harus terdiri dari 16 karakter';
                    } elseif (isset($seenNiks[$nik])) {
                        $rowErrors[] = "NIK \"{$nik}\" sudah digunakan";
                    } else {
                        $seenNiks[$nik] = true;
                    }
                }

                $tanggalLahir = $this->parseDate($this->cleanString($assoc['tanggal_lahir'] ?? null), 'tanggal_lahir', $rowErrors);
                $tmtGolongan = $this->parseDate($this->cleanString($assoc['tmt_golongan'] ?? null), 'tmt_golongan', $rowErrors);
                $strPeriode = $this->parseDate($this->cleanString($assoc['str_periode'] ?? null), 'str_periode', $rowErrors);
                $strKadaluarsa = $this->parseDate($this->cleanString($assoc['str_kadaluarsa'] ?? null), 'str_kadaluarsa', $rowErrors);
                $sipPeriode = $this->parseDate($this->cleanString($assoc['sip_periode'] ?? null), 'sip_periode', $rowErrors);
                $sipKadaluarsa = $this->parseDate($this->cleanString($assoc['sip_kadaluarsa'] ?? null), 'sip_kadaluarsa', $rowErrors);

                $masaKerjaTahun = $this->parseDurationInteger(
                    $this->cleanString($assoc['masa_kerja_tahun'] ?? null),
                    'masa_kerja_tahun',
                    0,
                    65535,
                    ['tahun', 'thn'],
                    $rowErrors
                );
                $masaKerjaBulan = $this->parseDurationInteger(
                    $this->cleanString($assoc['masa_kerja_bulan'] ?? null),
                    'masa_kerja_bulan',
                    0,
                    600,
                    ['bulan', 'bln'],
                    $rowErrors
                );
                if ($masaKerjaBulan !== null && $masaKerjaBulan >= 12) {
                    $masaKerjaTahun = ($masaKerjaTahun ?? 0) + intdiv($masaKerjaBulan, 12);
                    $masaKerjaBulan = $masaKerjaBulan % 12;
                }
                $tahunLulus = $this->parseInteger(
                    $this->cleanString($assoc['tahun_lulus'] ?? null),
                    'tahun_lulus',
                    0,
                    65535,
                    $rowErrors
                );

                $wajibStr = $this->parseBooleanFlag(
                    $this->cleanString($assoc['wajib_str'] ?? null),
                    'wajib_str',
                    $rowErrors
                );
                $strSeumurHidup = $this->parseBooleanFlag(
                    $this->cleanString($assoc['str_seumur_hidup'] ?? null),
                    'str_seumur_hidup',
                    $rowErrors
                );

                $email = $this->extractFirstEmail($this->cleanString($assoc['email'] ?? null));
                if ($email !== null) {
                    if (mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $rowErrors[] = "email \"{$email}\" tidak valid";
                    } elseif (isset($seenEmails[strtolower($email)])) {
                        $rowErrors[] = "email \"{$email}\" sudah digunakan";
                    } else {
                        $seenEmails[strtolower($email)] = true;
                    }
                }

                $nomorHp = $this->cleanString($assoc['nomor_hp'] ?? null);
                if ($nomorHp !== null && mb_strlen($nomorHp) > 20) {
                    $rowErrors[] = 'nomor_hp maksimal 20 karakter';
                }

                $rawUsername = $this->cleanString($assoc['username'] ?? null);
                $username = null;
                if ($rawUsername !== null) {
                    $sanitizedUsername = preg_replace('/\s+/', '', $rawUsername) ?? $rawUsername;
                    if (mb_strlen($sanitizedUsername) > 255 || preg_match('/^[a-zA-Z0-9._-]+$/', $sanitizedUsername) !== 1) {
                        $rowErrors[] = "username \"{$rawUsername}\" hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung";
                    } elseif (isset($seenUsernames[strtolower($sanitizedUsername)])) {
                        $rowErrors[] = "username \"{$sanitizedUsername}\" sudah digunakan";
                    } else {
                        $username = $sanitizedUsername;
                        $seenUsernames[strtolower($sanitizedUsername)] = true;
                    }
                } elseif ($nama !== null) {
                    $username = $this->generateUniqueUsername(null, $nip, $email, $nama, $seenUsernames);
                    $seenUsernames[strtolower($username)] = true;
                }

                if ($rowErrors !== []) {
                    $errors[] = "Baris {$lineNumber}: ".implode('; ', $rowErrors).'.';

                    continue;
                }

                $password = $this->cleanString($assoc['password'] ?? null) ?? self::DEFAULT_PASSWORD;

                $preparedRows[] = [
                    'jabatan_name' => $jabatanName,
                    'unit_name' => $unitName,
                    'user' => [
                        'name' => $nama,
                        'username' => $username,
                        'email' => $email,
                        'password' => $password,
                        'role_id' => $roleId,
                    ],
                    'pegawai' => [
                        'jabatan_id' => $jabatanId,
                        'unit_id' => $unitId,
                        'nama' => $nama,
                        'jenis_kelamin' => $jenisKelamin,
                        'nip' => $nip,
                        'nik' => $nik,
                        'tempat' => $this->cleanString($assoc['tempat'] ?? null),
                        'tanggal_lahir' => $tanggalLahir,
                        'status_perkawinan' => $this->cleanString($assoc['status_perkawinan'] ?? null),
                        'agama' => $this->cleanString($assoc['agama'] ?? null),
                        'status_kepegawaian' => $this->cleanString($assoc['status_kepegawaian'] ?? null),
                        'golongan_ruang' => $this->cleanString($assoc['golongan_ruang'] ?? null),
                        'tmt_golongan' => $tmtGolongan,
                        'masa_kerja_tahun' => $masaKerjaTahun,
                        'masa_kerja_bulan' => $masaKerjaBulan,
                        'pendidikan' => $this->cleanString($assoc['pendidikan'] ?? null),
                        'nama_sekolah' => $this->cleanString($assoc['nama_sekolah'] ?? null),
                        'tahun_lulus' => $tahunLulus,
                        'nomor_ijazah' => $this->cleanString($assoc['nomor_ijazah'] ?? null),
                        'wajib_str' => $wajibStr,
                        'str_nomor' => $this->cleanString($assoc['str_nomor'] ?? null),
                        'str_seumur_hidup' => $strSeumurHidup,
                        'str_periode' => $strPeriode,
                        'str_kadaluarsa' => $strKadaluarsa,
                        'sip_nomor' => $this->cleanString($assoc['sip_nomor'] ?? null),
                        'sip_periode' => $sipPeriode,
                        'sip_kadaluarsa' => $sipKadaluarsa,
                        'email' => $email,
                        'nomor_hp' => $nomorHp,
                    ],
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => $errors,
            ]);
        }

        if ($preparedRows === []) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak memiliki baris data pegawai untuk diimpor.',
            ]);
        }

        DB::transaction(function () use ($preparedRows, &$jabatansByName, &$unitsByName): void {
            foreach ($preparedRows as $prepared) {
                $userData = $prepared['user'];
                $pegawaiData = $prepared['pegawai'];

                if ($pegawaiData['jabatan_id'] === null && $prepared['jabatan_name'] !== null) {
                    $jabatanKey = strtolower($prepared['jabatan_name']);
                    if (! isset($jabatansByName[$jabatanKey])) {
                        $jabatan = Jabatan::create([
                            'nama_jabatan' => $prepared['jabatan_name'],
                            'jenis_jabatan' => null,
                        ]);
                        $jabatansByName[$jabatanKey] = $jabatan->id;
                    }

                    $pegawaiData['jabatan_id'] = $jabatansByName[$jabatanKey];
                }

                if ($pegawaiData['unit_id'] === null && $prepared['unit_name'] !== null) {
                    $unitKey = strtolower($prepared['unit_name']);
                    if (! isset($unitsByName[$unitKey])) {
                        $unit = Unit::create([
                            'nama_unit' => $prepared['unit_name'],
                            'is_active' => true,
                        ]);
                        $unitsByName[$unitKey] = $unit->id;
                    }

                    $pegawaiData['unit_id'] = $unitsByName[$unitKey];
                }

                $user = User::create([
                    'name' => $userData['name'],
                    'username' => $userData['username'],
                    'email' => $userData['email'],
                    'password' => Hash::make($userData['password']),
                    'role_id' => $userData['role_id'],
                ]);

                Pegawai::create([
                    'user_id' => $user->id,
                    ...$pegawaiData,
                ]);
            }
        });

        return [
            'imported' => count($preparedRows),
        ];
    }

    /**
     * @param  list<string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string|null>  $row
     * @return array<string, string|null>
     */
    private function mapRowToHeaders(array $headers, array $row): array
    {
        $mapped = [];

        foreach ($headers as $index => $header) {
            if ($header === '') {
                continue;
            }

            $mapped[$header] = $row[$index] ?? null;
        }

        return $mapped;
    }

    private function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '' || in_array($trimmed, ['-', '—', '–'], true)) {
            return null;
        }

        return $trimmed;
    }

    private function extractFirstEmail(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $parts = preg_split('/[\/,;]+/', $value);
        if ($parts === false) {
            return $value;
        }

        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $rowErrors
     */
    private function parseJenisKelamin(?string $value, array &$rowErrors): ?bool
    {
        if ($value === null) {
            return null;
        }

        return match (strtolower($value)) {
            'l', 'laki-laki', 'laki', 'pria', '1', 'true' => true,
            'p', 'perempuan', 'wanita', '0', 'false' => false,
            default => (static function () use ($value, &$rowErrors): ?bool {
                $rowErrors[] = "jenis_kelamin \"{$value}\" tidak valid (gunakan L atau P)";

                return null;
            })(),
        };
    }

    /**
     * @param  list<string>  $rowErrors
     */
    private function parseBooleanFlag(?string $value, string $field, array &$rowErrors): bool
    {
        if ($value === null) {
            return false;
        }

        return match (strtolower($value)) {
            '1', 'true', 'ya', 'yes' => true,
            '0', 'false', 'tidak', 'no' => false,
            default => (static function () use ($value, $field, &$rowErrors): bool {
                $rowErrors[] = "{$field} \"{$value}\" tidak valid (gunakan 1/0 atau Ya/Tidak)";

                return false;
            })(),
        };
    }

    /**
     * @param  list<string>  $rowErrors
     */
    private function parseDate(?string $value, string $field, array &$rowErrors): ?string
    {
        if ($value === null) {
            return null;
        }

        if (preg_match('/^\d{4}$/', $value) === 1) {
            return str_ends_with($field, '_kadaluarsa')
                ? "{$value}-12-31"
                : "{$value}-01-01";
        }

        foreach (['Y-m-d', 'Y/m/d'] as $format) {
            $parsed = $this->tryParseExactDate($format, $value);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        if (preg_match('/^(\d{1,2})([\/-])(\d{1,2})\2(\d{4})$/', $value, $matches) === 1) {
            $first = (int) $matches[1];
            $second = (int) $matches[3];
            $year = (int) $matches[4];

            [$month, $day] = match (true) {
                $first > 12 => [$second, $first],
                $second > 12 => [$first, $second],
                default => [$first, $second],
            };

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        $normalizedTextDate = $this->normalizeIndonesianMonths($value);
        foreach (['j M Y', 'j F Y', 'd M Y', 'd F Y'] as $format) {
            $parsed = $this->tryParseExactDate($format, $normalizedTextDate);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        $rowErrors[] = "{$field} \"{$value}\" tidak valid (gunakan format YYYY-MM-DD, DD/MM/YYYY, atau MM/DD/YYYY)";

        return null;
    }

    private function tryParseExactDate(string $format, string $value): ?string
    {
        try {
            $parsed = CarbonImmutable::createFromFormat("!{$format}", $value);
            if ($parsed !== false && $parsed->format($format) === $value) {
                return $parsed->toDateString();
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function normalizeIndonesianMonths(string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($value)) ?? trim($value);

        $months = [
            'januari' => 'Jan',
            'jan' => 'Jan',
            'februari' => 'Feb',
            'pebruari' => 'Feb',
            'feb' => 'Feb',
            'peb' => 'Feb',
            'maret' => 'Mar',
            'mar' => 'Mar',
            'april' => 'Apr',
            'apr' => 'Apr',
            'mei' => 'May',
            'juni' => 'Jun',
            'jun' => 'Jun',
            'juli' => 'Jul',
            'jul' => 'Jul',
            'agustus' => 'Aug',
            'agu' => 'Aug',
            'agt' => 'Aug',
            'september' => 'Sep',
            'sept' => 'Sep',
            'sep' => 'Sep',
            'oktober' => 'Oct',
            'okt' => 'Oct',
            'november' => 'Nov',
            'nopember' => 'Nov',
            'nov' => 'Nov',
            'nop' => 'Nov',
            'desember' => 'Dec',
            'des' => 'Dec',
        ];

        return (string) preg_replace_callback(
            '/\b([a-zA-Z]+)\b/',
            static fn (array $match): string => $months[strtolower($match[1])] ?? $match[1],
            $collapsed
        );
    }

    /**
     * @param  list<string>  $unitSuffixes
     * @param  list<string>  $rowErrors
     */
    private function parseDurationInteger(
        ?string $value,
        string $field,
        int $min,
        int $max,
        array $unitSuffixes,
        array &$rowErrors
    ): ?int {
        if ($value === null) {
            return null;
        }

        $pattern = '/\s*(?:'.implode('|', array_map('preg_quote', $unitSuffixes)).')\.?$/i';
        $stripped = trim((string) preg_replace($pattern, '', $value));

        return $this->parseInteger($stripped === '' ? null : $stripped, $field, $min, $max, $rowErrors);
    }

    /**
     * @param  list<string>  $rowErrors
     */
    private function parseInteger(?string $value, string $field, int $min, int $max, array &$rowErrors): ?int
    {
        if ($value === null) {
            return null;
        }

        if (preg_match('/^-?\d+$/', $value) !== 1) {
            $rowErrors[] = "{$field} \"{$value}\" harus berupa angka bulat";

            return null;
        }

        $intValue = (int) $value;
        if ($intValue < $min || $intValue > $max) {
            $rowErrors[] = "{$field} harus di antara {$min} dan {$max}";

            return null;
        }

        return $intValue;
    }
}
