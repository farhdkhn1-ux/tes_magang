<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCoaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:10', 'unique:coas,code'],
            'name' => ['required', 'string', 'max:150'],
            'coa_category_id' => ['required', 'integer', 'exists:coa_categories,id'],
        ];
    }
}
