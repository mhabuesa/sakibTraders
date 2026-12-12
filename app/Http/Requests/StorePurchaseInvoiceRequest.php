<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseInvoiceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['commission_basis' => 'percentage']);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'invoice_number' => 'required|string|max:255|unique:purchase_invoices,invoice_number',
            'invoice_date' => 'required|date',
            'commission_basis' => 'required|in:percentage,flat',
            'commission_rate' => $this->input('commission_basis') === 'flat'
                ? 'required|numeric|min:0|max:999999999999.99|decimal:0,2'
                : 'required|numeric|min:0|max:100|decimal:0,4',
            'commission_type' => 'required|in:instant,deferred',
            'initial_paid_amount' => 'nullable|numeric|gt:0',
            'initial_payment_date' => 'required_with:initial_paid_amount|date',
            'initial_payment_method' => 'nullable|required_with:initial_paid_amount|string|max:40',
            'initial_payment_note' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|numeric|gt:0|max:999999999.999',
            'items.*.unit_price' => 'required|numeric|min:0|max:999999999999.99',
        ];
    }
}
