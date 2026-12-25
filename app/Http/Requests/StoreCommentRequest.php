<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'max:2000'],
            'attachment' => [
                'nullable',
                'file',
                'mimes:'.implode(',', config('helpdesk.attachment.mimes')),
                'mimetypes:image/jpeg,image/png',
                'max:'.config('helpdesk.attachment.max_kb'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required' => 'Pesan tidak boleh kosong.',
            'attachment.mimes' => 'Lampiran harus berformat JPG atau PNG.',
            'attachment.mimetypes' => 'Lampiran harus berformat JPG atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }
}
