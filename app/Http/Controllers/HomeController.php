<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Services\CompanyAccountReportService;

class HomeController extends Controller
{
    public function dashboard(CompanyAccountReportService $reports)
    {
        $today = now()->toDateString();
        $companies = $reports->summaries('1000-01-01', $today);
        $totals = [];
        foreach (['purchases', 'paid', 'due', 'commission_earned', 'commission_received', 'commission_due'] as $key) {
            $totals[$key] = $companies->sum($key);
        }

        return view('backend.index', [
            'today' => $today,
            'totals' => $totals,
            'dueCompanies' => $companies->filter(fn ($row) => $row['due'] > 0)
                ->sortByDesc('due')->take(5),
            'recentInvoices' => PurchaseInvoice::with('company')
                ->whereDate('invoice_date', '<=', $today)
                ->latest('invoice_date')->latest('id')->limit(5)->get(),
            'counts' => [
                'companies' => Company::count(),
                'products' => Product::count(),
                'groups' => Group::count(),
            ],
        ]);
    }
}