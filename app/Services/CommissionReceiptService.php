<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CommissionReceipt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommissionReceiptService
{
    private function pendingInvoices(Company $company, string $date, bool $lock = false): Collection
    {
        $query = $company->purchaseInvoices()
            ->where('commission_type', 'deferred')
            ->whereDate('invoice_date', '<=', $date)
            ->withSum('commissionPayouts as received', 'amount')
            ->orderBy('invoice_date')->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->map(function ($invoice) {
            $invoice->pending_cents = max(0, (int) round((float) $invoice->commission_amount * 100)
                - (int) round((float) $invoice->received * 100));

            return $invoice;
        })->filter(fn ($invoice) => $invoice->pending_cents > 0);
    }

    public function available(Company $company, string $date): array
    {
        $invoices = $this->pendingInvoices($company, $date);

        return ['amount' => number_format($invoices->sum('pending_cents') / 100, 2, '.', ''), 'invoice_count' => $invoices->count()];
    }

    public function create(array $data): CommissionReceipt
    {
        return DB::transaction(function () use ($data) {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $invoices = $this->pendingInvoices($company, $data['received_date'], true);
            $amount = (int) round((float) $data['amount'] * 100);
            if ($amount > $invoices->sum('pending_cents')) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount cannot exceed the unreceived deferred commission for invoices dated on or before the receipt date.',
                ]);
            }

            $receipt = $company->commissionReceipts()->create([
                'amount' => number_format($amount / 100, 2, '.', ''),
                'received_date' => $data['received_date'],
                'payment_method' => $data['payment_method'] ?? null,
                'note' => $data['note'] ?? null,
            ]);
            $remaining = $amount;
            foreach ($invoices as $invoice) {
                if ($remaining === 0) {
                    break;
                }
                $allocated = min($remaining, $invoice->pending_cents);
                $invoice->commissionPayouts()->create([
                    'company_id' => $company->id,
                    'commission_receipt_id' => $receipt->id,
                    'amount' => number_format($allocated / 100, 2, '.', ''),
                    'received_date' => $receipt->received_date,
                    'payment_method' => $receipt->payment_method,
                    'note' => $receipt->note,
                ]);
                $remaining -= $allocated;
            }

            return $receipt;
        });
    }
}
