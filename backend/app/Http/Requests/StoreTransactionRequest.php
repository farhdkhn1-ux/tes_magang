<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'debit' => $this->input('debit') ?? 0,
            'credit' => $this->input('credit') ?? 0,
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'transaction_date' => ['required', 'date'],
            'coa_id' => [
                'required',
                'integer',
                Rule::exists('coas', 'id')->where('user_id', $userId),
            ],
            'description' => ['required', 'string', 'max:255'],
            'debit' => ['required', 'numeric', 'min:0'],
            'credit' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $debit = (float) $this->input('debit', 0);
                $credit = (float) $this->input('credit', 0);

                if ($debit > 0 && $credit > 0) {
                    $validator->errors()->add('debit', 'Hanya salah satu dari debit atau credit yang boleh terisi (yang lain harus 0).');
                    $validator->errors()->add('credit', 'Hanya salah satu dari debit atau credit yang boleh terisi (yang lain harus 0).');
                }

                if ($debit <= 0 && $credit <= 0) {
                    $validator->errors()->add('debit', 'Salah satu dari debit atau credit harus lebih dari 0.');
                }
            },
        ];
    }
}
