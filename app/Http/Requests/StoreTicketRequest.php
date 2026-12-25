<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id_categories'],
            'priority_id' => ['required', 'integer', 'exists:priority,id_priority'],
            'description' => ['required', 'string', 'max:5000'],
            'attachment' => [
                'nullable',
                'file',
                'mimes:'.implode(',', config('helpdesk.attachment.mimes')),
                'mimetypes:image/jpeg,image/png',
                'max:'.config('helpdesk.attachment.max_kb'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'category_id' => 'kategori',
            'priority_id' => 'prioritas',
            'description' => 'deskripsi',
            'attachment' => 'lampiran',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'title.max' => 'Judul maksimal 200 karakter.',
            'attachment.mimes' => 'Lampiran harus berformat JPG atau PNG.',
            'attachment.mimetypes' => 'Lampiran harus berformat JPG atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }

    /** Data siap dipakai TicketService (field "title" pada form = kolom subject). */
    public function ticketData(): array
    {
        $data = $this->validated();

        return [
            'subject' => $data['title'],
            'category_id' => $data['category_id'],
            'priority_id' => $data['priority_id'],
            'description' => $data['description'],
        ];
    }
}
