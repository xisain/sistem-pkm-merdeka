<?php

namespace App\Http\Requests\Backup;

use App\Services\Backup\SystemBackupService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => [
                'required',
                'string',
                Rule::in([
                    SystemBackupService::TYPE_FULL,
                    SystemBackupService::TYPE_DATABASE,
                    SystemBackupService::TYPE_STORAGE,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Tipe backup wajib dipilih.',
            'type.in' => 'Tipe backup tidak valid. Pilih full, database, atau storage.',
        ];
    }
}
