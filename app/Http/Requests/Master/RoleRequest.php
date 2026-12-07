<?php

namespace App\Http\Requests\Master;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'programmer') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $roleId = $role instanceof Role ? $role->id : $role;

        return [
            'nama' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('role', 'slug')->ignore($roleId),
            ],
            'tugas' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama role',
            'slug' => 'slug role',
            'tugas' => 'deskripsi tugas',
        ];
    }
}
