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

    public function messages(): array
    {
        return [
            'company_id.required' => 'কোম্পানি নির্বাচন করুন।',
            'company_id.exists' => 'সক্রিয় কোম্পানি নির্বাচন করুন।',
            'amount.required' => 'কত টাকা দিয়েছেন লিখুন।',
            'amount.numeric' => 'টাকার পরিমাণ সংখ্যায় লিখুন।',
            'amount.gt' => 'টাকার পরিমাণ শূন্যের বেশি হতে হবে।',
            'amount.max' => 'টাকার পরিমাণ অনুমোদিত সীমার বেশি।',
            'amount.decimal' => 'টাকার অঙ্কে দশমিকের পরে সর্বোচ্চ দুই ঘর লিখুন।',
            'payment_date.required' => 'টাকা দেওয়ার তারিখ নির্বাচন করুন।',
            'payment_date.date_format' => 'সঠিক তারিখ নির্বাচন করুন।',
            'payment_method.required' => 'কীভাবে টাকা দিয়েছেন নির্বাচন করুন।',
            'payment_method.max' => 'পদ্ধতির নাম খুব বড়।',
            'note.max' => 'মন্তব্য ২০০০ অক্ষরের মধ্যে লিখুন।',
        ];
    }
}
