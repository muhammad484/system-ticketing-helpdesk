<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} Awal dan akhir periode (default: awal bulan ini sampai hari ini). */
    public function period(): array
    {
        return [
            Carbon::parse($this->input('start', now()->startOfMonth()))->startOfDay(),
            Carbon::parse($this->input('end', now()))->endOfDay(),
        ];
    }
}
