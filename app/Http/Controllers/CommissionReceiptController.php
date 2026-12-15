<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommissionPayoutRequest;
use App\Models\CommissionReceipt;
use App\Models\Company;
use App\Services\CommissionReceiptService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommissionReceiptController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['company_id' => 'nullable|integer|min:1']);
        $receipts = CommissionReceipt::visible()->withVisibleAmount()->with(['company', 'activeAllocations.invoice'])
            ->when($filters['company_id'] ?? null, fn ($query, $id) => $query->where('company_id', $id))
            ->latest('received_date')->latest('id')->paginate(15)->withQueryString();

        return view('backend.commission-receipts.index', [
            'companies' => Company::orderBy('name')->get(),
            'receipts' => $receipts,
            'selectedCompany' => old('company_id', $request->query('company_id')),
            'historyCompany' => $filters['company_id'] ?? null,
        ]);
    }

    public function available(Request $request, CommissionReceiptService $service)
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'received_date' => 'required|date_format:Y-m-d',
        ]);
        $company = Company::findOrFail($data['company_id']);

        return response()->json($service->available($company, $data['received_date']));
    }

    public function store(StoreCommissionPayoutRequest $request, CommissionReceiptService $service)
    {
        $service->create($request->validated());

        return redirect()->route('commission-receipts.index', ['company_id' => $request->validated('company_id')])
            ->with('success', __('কমিশন প্রাপ্তির তথ্য সংরক্ষিত হয়েছে।'));
    }
}
