<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CommissionReportService;
use Illuminate\Http\Request;

class CommissionReportController extends Controller
{
    public function index(Request $request, CommissionReportService $service)
    {
        $companies = Company::withTrashed()->orderBy('name')->get();
        $year = (int) $request->input('year', now()->year);
        abort_if($year < 2000 || $year > 2100, 422, 'Invalid report year.');

        $selectedCompany = $request->filled('company_id')
            ? $companies->firstWhere('id', (int) $request->input('company_id'))
            : null;

        abort_if($request->filled('company_id') && ! $selectedCompany, 404);

        $report = $selectedCompany ? $service->forYear($selectedCompany, $year) : null;

        return view('backend.commission-reports.index', compact(
            'companies',
            'year',
            'selectedCompany',
            'report'
        ));
    }
}
