<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommissionPayoutRequest extends FormRequest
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
            'received_date' => 'required|date_format:Y-m-d',
            'payment_method' => 'nullable|string|max:40',
            'note' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'company_id.required' => __('কোম্পানি নির্বাচন করুন।'),
            'company_id.exists' => __('সক্রিয় কোম্পানি নির্বাচন করুন।'),
            'amount.required' => __('কত টাকা কমিশন পেয়েছেন লিখুন।'),
            'amount.numeric' => __('টাকার পরিমাণ সংখ্যায় লিখুন।'),
            'amount.gt' => __('টাকার পরিমাণ শূন্যের বেশি হতে হবে।'),
            'amount.max' => __('টাকার পরিমাণ অনুমোদিত সীমার বেশি।'),
            'amount.decimal' => __('টাকার অঙ্কে দশমিকের পরে সর্বোচ্চ দুই ঘর লিখুন।'),
            'received_date.required' => __('কমিশন পাওয়ার তারিখ নির্বাচন করুন।'),
            'received_date.date_format' => __('সঠিক তারিখ নির্বাচন করুন।'),
            'payment_method.max' => __('পদ্ধতির নাম খুব বড়।'),
            'note.max' => __('মন্তব্য ২০০০ অক্ষরের মধ্যে লিখুন।'),
        ];
    }
}
