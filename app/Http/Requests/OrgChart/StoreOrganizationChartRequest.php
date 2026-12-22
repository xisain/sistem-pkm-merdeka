<?php

namespace App\Http\Requests\OrgChart;

use App\Services\OrgChart\OrgChartTemplateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrganizationChartRequest extends FormRequest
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
            'template_key' => ['nullable', 'string', 'max:50'],
            'title' => ['required_without:template_key', 'nullable', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'orientation' => ['nullable', Rule::in(OrgChartTemplateService::ORIENTATIONS)],
            'theme' => ['nullable', Rule::in(OrgChartTemplateService::THEMES)],
            'nodes' => ['required_without:template_key', 'nullable', 'array', 'min:1', 'max:300'],
            'nodes.*.id' => ['required_with:nodes', 'string', 'max:80'],
            'nodes.*.parent_id' => ['nullable', 'string', 'max:80'],
            'nodes.*.title' => ['required_with:nodes', 'string', 'max:150'],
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
            'title.required_without' => 'Judul bagan organisasi wajib diisi.',
            'nodes.required_without' => 'Minimal harus ada satu node pada bagan organisasi.',
            'nodes.min' => 'Minimal harus ada satu node pada bagan organisasi.',
            'nodes.max' => 'Jumlah node maksimal adalah 300 dalam satu bagan.',
            'nodes.*.id.required_with' => 'Setiap node harus memiliki ID unik.',
            'nodes.*.title.required_with' => 'Jabatan atau judul pada setiap node wajib diisi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $templateKey = $this->input('template_key');
            $service = app(OrgChartTemplateService::class);

            if (is_string($templateKey) && $templateKey !== '' && $service->templateByKey($templateKey) === null) {
                $validator->errors()->add('template_key', 'Template bagan yang dipilih tidak valid.');
            }

            $nodes = $this->input('nodes');
            if (is_array($nodes) && $nodes !== [] && $service->hasCycle($nodes)) {
                $validator->errors()->add('nodes', 'Struktur node tidak valid karena terdapat relasi atasan yang melingkar.');
            }
        });
    }
}
