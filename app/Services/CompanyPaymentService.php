<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyPayment;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyPaymentService
{
    public function available(Company $company, string $date): string
    {
        return number_format((float) $this->eligibleInvoices($company, $date)->sum('due_amount'), 2, '.', '');
    }

    private function eligibleInvoices(Company $company, string $date): HasMany
    {
        return $company->purchaseInvoices()
            ->whereDate('invoice_date', '<=', $date)
            ->where('due_amount', '>', 0);
    }

    public function create(array $data): CompanyPayment
    {
        return DB::transaction(function () use ($data) {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $invoices = $this->eligibleInvoices($company, $data['payment_date'])
                ->orderBy('invoice_date')->orderBy('id')
                ->lockForUpdate()->get();
            $amount = (int) round((float) $data['amount'] * 100);
            $due = $invoices->sum(fn ($invoice) => (int) round((float) $invoice->due_amount * 100));
            if ($amount > $due) {
                throw ValidationException::withMessages([
                    'amount' => __('নির্বাচিত তারিখ পর্যন্ত বকেয়া বিলের চেয়ে বেশি টাকা দেওয়া যাবে না।'),
                ]);
            }

            $payment = $company->payments()->create([
                'amount' => number_format($amount / 100, 2, '.', ''),
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'note' => $data['note'] ?? null,
            ]);
            $remaining = $amount;
            foreach ($invoices as $invoice) {
                if ($remaining === 0) {
                    break;
                }
                $invoiceDue = (int) round((float) $invoice->due_amount * 100);
                $allocated = min($remaining, $invoiceDue);
                $invoice->payments()->create([
                    'company_payment_id' => $payment->id,
                    'amount' => number_format($allocated / 100, 2, '.', ''),
                    'payment_date' => $payment->payment_date,
                    'payment_method' => $payment->payment_method,
                    'note' => $payment->note,
                ]);
                $newDue = $invoiceDue - $allocated;
                $paid = (int) round((float) $invoice->paid_amount * 100) + $allocated;
                $invoice->update([
                    'paid_amount' => number_format($paid / 100, 2, '.', ''),
                    'due_amount' => number_format($newDue / 100, 2, '.', ''),
                    'status' => $newDue === 0 ? 'paid' : 'partial',
                ]);
                $remaining -= $allocated;
            }

            return $payment;
        });
    }
}
