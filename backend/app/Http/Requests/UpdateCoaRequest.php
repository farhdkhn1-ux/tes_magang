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
        $userId = $this->user()->id;
        $coaId = $this->route('coa')?->id ?? $this->route('coa');

        return [
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('coas', 'code')
                    ->where('user_id', $userId)
                    ->ignore($coaId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'coa_category_id' => [
                'required',
                'integer',
                Rule::exists('coa_categories', 'id')->where('user_id', $userId),
            ],
        ];
    }
}
