<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyPaymentRequest;
use App\Models\Company;
use App\Models\CompanyPayment;
use App\Services\CompanyPaymentService;
use Illuminate\Http\Request;

class CompanyPaymentController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::withSum('purchaseInvoices as outstanding', 'due_amount')->orderBy('name')->get();
        $filters = $request->validate(['company_id' => 'nullable|integer|min:1']);
        $payments = CompanyPayment::with(['company', 'allocations.invoice'])
            ->when($filters['company_id'] ?? null, fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->latest('payment_date')->latest('id')->paginate(15)->withQueryString();

        return view('backend.company-payments.index', [
            'companies' => $companies,
            'payments' => $payments,
            'selectedCompany' => old('company_id', $request->query('company_id')),
            'historyCompany' => $filters['company_id'] ?? null,
        ]);
    }

    public function store(StoreCompanyPaymentRequest $request, CompanyPaymentService $service)
    {
        $service->create($request->validated());

        return redirect()->route('company-payments.index', ['company_id' => $request->validated('company_id')])
            ->with('success', 'Company payment recorded.');
    }
}
