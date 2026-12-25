<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Field form bernama "name"; dipetakan ke kolom role lewat data().
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'role')->ignore($this->route('role'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama role'];
    }

    /** @return array{role: string} */
    public function modelData(): array
    {
        return ['role' => $this->validated('name')];
    }
}
