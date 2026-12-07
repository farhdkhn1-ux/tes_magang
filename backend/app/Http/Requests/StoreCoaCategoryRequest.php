<?php

namespace App\Http\Requests;

use App\Models\CoaCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCoaCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('coa_categories', 'name')->where('user_id', $userId),
            ],
            'type' => ['required', Rule::in([CoaCategory::TYPE_INCOME, CoaCategory::TYPE_EXPENSE])],
        ];
    }
}
