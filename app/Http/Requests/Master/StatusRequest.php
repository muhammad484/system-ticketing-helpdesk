<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Field form bernama "name"; dipetakan ke kolom status lewat data().
            'name' => ['required', 'string', 'max:100', Rule::unique('status', 'status')->ignore($this->route('status'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama status'];
    }

    /** @return array{status: string} */
    public function modelData(): array
    {
        return ['status' => $this->validated('name')];
    }
}
