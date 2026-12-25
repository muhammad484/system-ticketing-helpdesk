<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Field form bernama "name"; dipetakan ke kolom department lewat data().
            'name' => ['required', 'string', 'max:150', Rule::unique('departments', 'department')->ignore($this->route('department'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama departemen'];
    }

    /** @return array{department: string} */
    public function modelData(): array
    {
        return ['department' => $this->validated('name')];
    }
}
