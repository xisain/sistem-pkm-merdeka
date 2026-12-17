<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitAbsensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'device_id' => ['nullable', 'string', 'max:120'],
            'foto_selfie' => $this->hasFile('foto_selfie')
                ? ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['nullable', 'string'],
        ];
    }
}
