<?php

namespace App\Http\Requests\Absensi;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAbsensiPengaturanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang_senin_kamis' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_pulang_jumat_sabtu_masuk' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_pulang_jumat_sabtu_libur' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_pulang_sabtu' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_masuk_kader_pustu' => ['nullable', 'date_format:H:i'],
            'jam_pulang_kader_pustu' => ['nullable', 'date_format:H:i', 'after:jam_masuk_kader_pustu'],
            'toleransi_terlambat_menit' => ['required', 'integer', 'min:0', 'max:240'],
            'batas_awal_masuk' => ['nullable', 'date_format:H:i', 'before_or_equal:jam_masuk'],
            'batas_akhir_pulang' => ['nullable', 'date_format:H:i', 'after_or_equal:jam_pulang_senin_kamis'],
            'wajib_selfie' => ['nullable', 'boolean'],
            'maks_akurasi_gps_meter' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'blokir_multi_akun_perangkat' => ['nullable', 'boolean'],
            'wajib_wifi_kantor' => ['nullable', 'boolean'],
            'daftar_ip_kantor' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:wajib_wifi_kantor,1,true',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! filled($value)) {
                        return;
                    }

                    $entries = preg_split('/[\s,;]+/', (string) $value) ?: [];
                    $entries = array_values(array_filter(array_map('trim', $entries), static fn (string $ip): bool => $ip !== ''));

                    foreach ($entries as $entry) {
                        if (! $this->isValidIpOrCidr($entry)) {
                            $fail("Format IP atau CIDR '{$entry}' tidak valid.");

                            return;
                        }
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jam_masuk' => 'jam masuk',
            'jam_pulang_senin_kamis' => 'jam pulang Senin–Kamis',
            'jam_pulang_jumat_sabtu_masuk' => 'jam pulang Jumat (Sabtu masuk)',
            'jam_pulang_jumat_sabtu_libur' => 'jam pulang Jumat (Sabtu libur)',
            'jam_pulang_sabtu' => 'jam pulang Sabtu',
            'jam_masuk_kader_pustu' => 'jam masuk Kader Pustu',
            'jam_pulang_kader_pustu' => 'jam pulang Kader Pustu',
            'toleransi_terlambat_menit' => 'toleransi keterlambatan',
            'batas_awal_masuk' => 'batas awal masuk',
            'batas_akhir_pulang' => 'batas akhir pulang',
            'wajib_selfie' => 'wajib foto selfie',
            'maks_akurasi_gps_meter' => 'maksimal akurasi GPS',
            'blokir_multi_akun_perangkat' => 'blokir multi-akun perangkat',
            'wajib_wifi_kantor' => 'wajib WiFi / IP kantor',
            'daftar_ip_kantor' => 'daftar IP / CIDR kantor',
        ];
    }

    private function isValidIpOrCidr(string $entry): bool
    {
        if (! str_contains($entry, '/')) {
            return filter_var($entry, FILTER_VALIDATE_IP) !== false;
        }

        $parts = explode('/', $entry, 2);
        if (count($parts) !== 2) {
            return false;
        }

        [$ip, $prefix] = $parts;
        if (! ctype_digit($prefix)) {
            return false;
        }

        $prefixInt = (int) $prefix;

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $prefixInt >= 0 && $prefixInt <= 32;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $prefixInt >= 0 && $prefixInt <= 128;
        }

        return false;
    }
}
