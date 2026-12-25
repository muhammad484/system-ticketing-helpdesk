<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role_id' => ['required', 'integer', 'exists:roles,id_role'],
            'department_id' => ['required', 'integer', 'exists:departments,id_department'],
            // Wajib saat membuat akun; saat edit boleh kosong (password tidak diubah).
            'password' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'min:8'],
        ];
    }
}
