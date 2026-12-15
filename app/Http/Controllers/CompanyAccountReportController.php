<?php

namespace App\Http\Controllers;

use App\Services\CompanyAccountReportService;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CompanyAccountReportController extends Controller
{
    public function index(Request $request, CompanyAccountReportService $service)
    {
        $filters = $request->validate([
            'year' => 'nullable|integer|between:1900,2100|prohibits:from,to',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'company_id' => 'nullable|integer|exists:companies,id',
        ], [
            'year.integer' => __('বছর সংখ্যায় লিখুন।'),
            'year.between' => __('১৯০০ থেকে ২১০০ সালের মধ্যে বছর নির্বাচন করুন।'),
            'year.prohibits' => __('বছর অথবা তারিখ বেছে নিন; দুটো একসঙ্গে নয়।'),
            'from.date' => __('সঠিক শুরুর তারিখ নির্বাচন করুন।'),
            'to.date' => __('সঠিক শেষের তারিখ নির্বাচন করুন।'),
            'to.after_or_equal' => __('শেষের তারিখ শুরুর তারিখের আগে হতে পারবে না।'),
            'company_id.exists' => __('সঠিক কোম্পানি নির্বাচন করুন।'),
        ]);

        if (! empty($filters['year'])) {
            $from = sprintf('%04d-01-01', $filters['year']);
            $to = sprintf('%04d-12-31', $filters['year']);
        } else {
            $from = isset($filters['from'])
                ? Carbon::parse($filters['from'])->toDateString()
                : (isset($filters['to']) ? '1900-01-01' : now()->startOfYear()->toDateString());
            $to = isset($filters['to']) ? Carbon::parse($filters['to'])->toDateString() : now()->toDateString();
        }
        if ($from > $to) {
            return back()->withInput()->withErrors(['to' => __('শেষের তারিখ শুরুর তারিখের আগে হতে পারবে না।')]);
        }

        return view('backend.company-reports.index', [
            'rows' => $service->summaries($from, $to, isset($filters['company_id']) ? (int) $filters['company_id'] : null),
            'companies' => Company::withTrashed()->orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
