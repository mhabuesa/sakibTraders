<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdatePurchaseInvoiceRequest extends StorePurchaseInvoiceRequest
{
    public function rules(): array
    {
        $invoice = $this->route('purchaseInvoice');
        $rules = parent::rules();
        $rules['company_id'] = ['required', 'integer', Rule::in([$invoice->company_id])];
        $rules['invoice_number'] = ['required', 'string', 'max:255', Rule::unique('purchase_invoices', 'invoice_number')->ignore($invoice->id)];
        $rules['initial_paid_amount'] = ['prohibited'];
        $rules['initial_payment_date'] = ['prohibited'];
        $rules['initial_payment_method'] = ['prohibited'];
        $rules['initial_payment_note'] = ['prohibited'];

        return $rules;
    }
}
