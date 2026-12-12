<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CompanyAccountReportService
{
    public function summaries(string $from, string $to, ?int $companyId = null): Collection
    {
        $invoices = DB::table('purchase_invoices')
            ->whereDate('invoice_date', '<=', $to)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->select('company_id')
            ->selectRaw('SUM(CASE WHEN invoice_date >= ? THEN gross_amount ELSE 0 END) AS purchases', [$from])
            ->selectRaw('SUM(CASE WHEN invoice_date >= ? THEN commission_amount ELSE 0 END) AS commission_earned', [$from])
            ->selectRaw("SUM(CASE WHEN invoice_date >= ? AND commission_type = 'instant' THEN commission_amount ELSE 0 END) AS instant_received", [$from])
            ->selectRaw("SUM(CASE WHEN commission_type = 'deferred' THEN commission_amount ELSE 0 END) AS deferred_earned")
            ->selectRaw('SUM(net_payable) AS net_payable')
            ->groupBy('company_id')->get()->keyBy('company_id');
        $payments = DB::table('company_payments')->whereDate('payment_date', '<=', $to)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->select('company_id')
            ->selectRaw('SUM(CASE WHEN payment_date >= ? THEN amount ELSE 0 END) AS period_paid', [$from])
            ->selectRaw('SUM(amount) AS total_paid')
            ->groupBy('company_id')->get()->keyBy('company_id');
        $payouts = DB::table('commission_payouts')->whereDate('received_date', '<=', $to)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->select('company_id')
            ->selectRaw('SUM(CASE WHEN received_date >= ? THEN amount ELSE 0 END) AS period_received', [$from])
            ->selectRaw('SUM(amount) AS total_received')
            ->groupBy('company_id')->get()->keyBy('company_id');

        return Company::withTrashed()->when($companyId, fn ($query) => $query->whereKey($companyId))
            ->orderBy('name')->get()->map(function (Company $company) use ($invoices, $payments, $payouts) {
            $invoice = $invoices->get($company->id);
            $payment = $payments->get($company->id);
            $payout = $payouts->get($company->id);

            return [
                'company' => $company,
                'purchases' => (float) ($invoice->purchases ?? 0),
                'paid' => (float) ($payment->period_paid ?? 0),
                'due' => round((float) ($invoice->net_payable ?? 0) - (float) ($payment->total_paid ?? 0), 2),
                'commission_earned' => (float) ($invoice->commission_earned ?? 0),
                'commission_received' => round((float) ($invoice->instant_received ?? 0) + (float) ($payout->period_received ?? 0), 2),
                'commission_due' => round((float) ($invoice->deferred_earned ?? 0) - (float) ($payout->total_received ?? 0), 2),
            ];
        });
    }
}
