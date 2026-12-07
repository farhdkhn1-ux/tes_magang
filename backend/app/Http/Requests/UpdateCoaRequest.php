<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCoaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $coaId = $this->route('coa')?->id ?? $this->route('coa');

        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('coas', 'code')->ignore($coaId)],
            'name' => ['required', 'string', 'max:150'],
            'coa_category_id' => ['required', 'integer', 'exists:coa_categories,id'],
        ];
    }
}
