<?php

namespace App\Http\Requests\Spm;

use App\Models\Spm\SpmIndikator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpsertSpmCapaianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($user->hasRole('admin', 'programmer', 'kapus', 'kepala_tu')) {
            return true;
        }

        $hasAssignedIndicator = SpmIndikator::query()
            ->where('is_active', true)
            ->where('pj_user_id', $user->id)
            ->exists();

        if (! $hasAssignedIndicator) {
            return false;
        }

        $items = $this->input('items');

        if (! is_array($items) || $items === []) {
            return true;
        }

        $submittedIds = [];

        foreach ($items as $item) {
            $id = is_array($item) ? ($item['indikator_id'] ?? null) : null;

            if (! is_string($id) || ! Str::isUuid($id)) {
                return true;
            }

            $submittedIds[] = $id;
        }

        $uniqueIds = array_values(array_unique($submittedIds));

        $ownedCount = SpmIndikator::query()
            ->where('is_active', true)
            ->where('pj_user_id', $user->id)
            ->whereIn('id', $uniqueIds)
            ->count();

        return $ownedCount === count($uniqueIds);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.indikator_id' => ['required', 'uuid', 'exists:spm_indikator,id'],
            'items.*.jumlah_dilayani' => ['required', 'integer', 'min:0'],
            'items.*.kendala' => ['nullable', 'string', 'max:2000'],
            'items.*.rencana_tindak_lanjut' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tahun' => 'tahun pelaporan',
            'bulan' => 'bulan pelaporan',
            'items' => 'daftar capaian indikator',
            'items.*.indikator_id' => 'indikator SPM',
            'items.*.jumlah_dilayani' => 'jumlah dilayani',
            'items.*.kendala' => 'kendala',
            'items.*.rencana_tindak_lanjut' => 'rencana tindak lanjut',
        ];
    }
}
