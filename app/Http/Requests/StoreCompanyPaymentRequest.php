<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'amount' => 'required|numeric|gt:0|max:999999999999.99|decimal:0,2',
            'payment_date' => 'required|date_format:Y-m-d',
            'payment_method' => 'required|string|max:40',
            'note' => 'nullable|string|max:2000',
        ];
    }
}
