<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyRequest;
use App\Models\Company;
use App\Services\CompanyAccountReportService;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::withCount(['products', 'purchaseInvoices'])
            ->withSum('purchaseInvoices as outstanding', 'due_amount')->orderBy('name')->get();

        return view('backend.companies.index', compact('companies'));
    }
    
    public function create()
    {
        return view('backend.companies.create');
    }

    public function show(Company $company, CompanyAccountReportService $reports)
    {
        $summary = $reports->summaries('1900-01-01', now()->toDateString(), $company->id)->first();
        $company->load(['payments' => fn ($query) => $query->latest('payment_date')->latest('id')->limit(15)]);

        return view('backend.companies.show', compact('company', 'summary'));
    }

    public function store(StoreCompanyRequest $request)
    {
        Company::create($request->validated());

        return redirect()->route('companies.index')->with('success', 'Company created successfully.');
    }

    public function destroy($id)
    {
        Company::findOrFail($id)->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Company moved to trash.']);
        }

        return redirect()->route('companies.index')->with('success', 'Company moved to trash.');
    }

    public function trashed()
    {
        $companies = Company::onlyTrashed()->orderBy('name')->get();

        return view('backend.companies.trashed', compact('companies'));
    }

    public function restore($id)
    {
        Company::onlyTrashed()->findOrFail($id)->restore();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Company restored successfully.']);
        }

        return redirect()->route('companies.trashed')->with('success', 'Company restored successfully.');
    }

    public function forceDelete($id)
    {
        $company = Company::onlyTrashed()->findOrFail($id);

        if ($company->products()->withTrashed()->exists()
            || $company->purchaseInvoices()->exists()
            || $company->commissionPayouts()->exists()
            || $company->commissionReceipts()->exists()
            || $company->payments()->exists()) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot permanently delete a company with associated products, invoices, or commission payouts.',
                ], 409);
            }

            return redirect()->route('companies.trashed')
                ->with('error', 'Cannot permanently delete a company with associated products, invoices, or commission payouts.');
        }

        $company->forceDelete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Company permanently deleted.']);
        }

        return redirect()->route('companies.trashed')->with('success', 'Company permanently deleted.');
    }
}