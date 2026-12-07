<?php

namespace App\Http\Requests;

use App\Models\CoaCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCoaCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $categoryId = $this->route('coa_category')?->id ?? $this->route('coa_category');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('coa_categories', 'name')
                    ->where('user_id', $userId)
                    ->ignore($categoryId),
            ],
            'type' => ['required', Rule::in([CoaCategory::TYPE_INCOME, CoaCategory::TYPE_EXPENSE])],
        ];
    }
}
