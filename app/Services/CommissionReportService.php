<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Carbon;

class CommissionReportService
{
    public function forYear(Company $company, int $year): array
    {
        $yearEnd = Carbon::create($year, 12, 31)->toDateString();
        $invoices = $company->purchaseInvoices()
            ->whereDate('invoice_date', '<=', $yearEnd)
            ->withSum([
                'commissionPayouts as commission_payouts_sum_amount' => function ($query) use ($yearEnd) {
                    $query->whereDate('received_date', '<=', $yearEnd);
                },
            ], 'amount')
            ->get();

        $earned = 0;
        $realized = 0;
        $receivable = 0;

        foreach ($invoices as $invoice) {
            $commission = (int) round((float) $invoice->commission_amount * 100);
            $payoutsReceived = (int) round((float) $invoice->commission_payouts_sum_amount * 100);

            $earned += $commission;
            if ($invoice->commission_type === 'instant') {
                $realized += $commission;
            } else {
                $realized += $payoutsReceived;
                $receivable += max(0, $commission - $payoutsReceived);
            }
        }

        return [
            'earned' => $earned / 100,
            'realized' => $realized / 100,
            'receivable' => $receivable / 100,
            'year_end' => $yearEnd,
        ];
    }
}
