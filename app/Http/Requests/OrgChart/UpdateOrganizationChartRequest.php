<?php

namespace App\Http\Requests\OrgChart;

use App\Services\OrgChart\OrgChartTemplateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateOrganizationChartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin', 'kapus', 'kepala_tu');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'orientation' => ['required', Rule::in(OrgChartTemplateService::ORIENTATIONS)],
            'theme' => ['required', Rule::in(OrgChartTemplateService::THEMES)],
            'nodes' => ['required', 'array', 'min:1', 'max:300'],
            'nodes.*.id' => ['required', 'string', 'max:80'],
            'nodes.*.parent_id' => ['nullable', 'string', 'max:80'],
            'nodes.*.title' => ['required', 'string', 'max:150'],
            'nodes.*.name' => ['nullable', 'string', 'max:150'],
            'nodes.*.subtitle' => ['nullable', 'string', 'max:200'],
            'nodes.*.badge' => ['nullable', 'string', 'max:50'],
            'nodes.*.accent' => ['nullable', Rule::in(OrgChartTemplateService::ACCENTS)],
            'nodes.*.collapsed' => ['nullable', 'boolean'],
            'nodes.*.order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul bagan organisasi wajib diisi.',
            'nodes.required' => 'Minimal harus ada satu node pada bagan organisasi.',
            'nodes.min' => 'Minimal harus ada satu node pada bagan organisasi.',
            'nodes.max' => 'Jumlah node maksimal adalah 300 dalam satu bagan.',
            'nodes.*.id.required' => 'Setiap node harus memiliki ID unik.',
            'nodes.*.title.required' => 'Jabatan atau judul pada setiap node wajib diisi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $nodes = $this->input('nodes');
            if (is_array($nodes) && $nodes !== [] && app(OrgChartTemplateService::class)->hasCycle($nodes)) {
                $validator->errors()->add('nodes', 'Struktur node tidak valid karena terdapat relasi atasan yang melingkar.');
            }
        });
    }
}
