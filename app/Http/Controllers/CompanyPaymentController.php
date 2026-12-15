<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyPaymentRequest;
use App\Models\Company;
use App\Models\CompanyPayment;
use App\Services\CompanyPaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyPaymentController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::orderBy('name')->get();
        $filters = $request->validate([
            'company_id' => 'nullable|integer|exists:companies,id',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ], [
            'company_id.exists' => __('সঠিক কোম্পানি নির্বাচন করুন।'),
            'from.date_format' => __('সঠিক শুরুর তারিখ নির্বাচন করুন।'),
            'to.date_format' => __('সঠিক শেষের তারিখ নির্বাচন করুন।'),
            'to.after_or_equal' => __('শেষের তারিখ শুরুর তারিখের আগে হতে পারবে না।'),
        ]);
        $query = CompanyPayment::query()
            ->when($filters['company_id'] ?? null, fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('payment_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('payment_date', '<=', $to));
        $totalPaid = (clone $query)->selectRaw('COALESCE(SUM('.CompanyPayment::VISIBLE_AMOUNT.'), 0) AS total')->value('total');
        $payments = $query->visible()->withVisibleAmount()->with(['company', 'activeAllocations.invoice'])
            ->latest('payment_date')->latest('id')->paginate(15)->withQueryString();

        return view('backend.company-payments.index', [
            'companies' => $companies,
            'historyCompanies' => Company::withTrashed()->orderBy('name')->get(),
            'payments' => $payments,
            'totalPaid' => $totalPaid,
            'selectedCompany' => old('company_id', $request->query('company_id')),
            'historyCompany' => $filters['company_id'] ?? null,
        ]);
    }

    public function available(Request $request, CompanyPaymentService $service)
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'payment_date' => 'required|date_format:Y-m-d',
        ]);
        $company = Company::findOrFail($data['company_id']);

        return response()->json(['amount' => $service->available($company, $data['payment_date'])]);
    }

    public function store(StoreCompanyPaymentRequest $request, CompanyPaymentService $service)
    {
        $service->create($request->validated());

        return redirect()->route('company-payments.index', ['company_id' => $request->validated('company_id')])
            ->with('success', __('কোম্পানি পেমেন্টের তথ্য সংরক্ষিত হয়েছে।'));
    }
}
