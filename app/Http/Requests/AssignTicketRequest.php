<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Hanya akun ber-role IT Support yang boleh ditugaskan.
            'assigned_id' => ['required', 'integer', Rule::exists('users', 'id_user')->where(
                fn (Builder $q) => $q->whereIn('role_id', Role::query()->where('role', Role::IT_SUPPORT)->select('id_role'))
            )],
        ];
    }

    public function messages(): array
    {
        return ['assigned_id.exists' => 'Teknisi yang dipilih tidak valid.'];
    }
}
