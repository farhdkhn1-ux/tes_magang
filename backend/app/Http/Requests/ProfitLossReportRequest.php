<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfitLossReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start' => ['nullable', 'date_format:Y-m'],
            'end' => ['nullable', 'date_format:Y-m', 'after_or_equal:start'],
        ];
    }

    public function messages(): array
    {
        return [
            'start.date_format' => 'Format periode awal harus YYYY-MM (contoh: 2022-01).',
            'end.date_format' => 'Format periode akhir harus YYYY-MM (contoh: 2022-03).',
            'end.after_or_equal' => 'Periode akhir harus sama dengan atau setelah periode awal.',
        ];
    }
}
