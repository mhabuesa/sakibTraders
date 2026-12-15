@extends('backend.layouts.app')

@section('title', __('dashboard.title'))

@section('content')
    <div>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">{{ __('dashboard.title') }}</h1>
                <p class="text-muted mb-0">{{ __('dashboard.overview', ['date' => \Illuminate\Support\Carbon::parse($today)->format('d-m-Y')]) }}</p>
            </div>
            <a href="{{ route('company-reports.index', ['from' => '1000-01-01', 'to' => $today]) }}" class="btn btn-alt-primary mt-3 mt-md-0">
                <i class="fa fa-chart-bar me-1"></i> {{ __('dashboard.full_report') }}
            </a>
        </div>

        <div class="row items-push">
            @foreach ([
                ['purchases', 'dashboard.purchases', 'fa-shopping-cart', 'text-primary'],
                ['paid', 'dashboard.paid', 'fa-money-bill-wave', 'text-success'],
                ['due', 'dashboard.due', 'fa-file-invoice-dollar', 'text-danger'],
                ['commission_earned', 'dashboard.commission_earned', 'fa-chart-line', 'text-primary'],
                ['commission_received', 'dashboard.commission_received', 'fa-check-circle', 'text-success'],
                ['commission_due', 'dashboard.commission_due', 'fa-hand-holding-usd', 'text-warning'],
            ] as [$key, $label, $icon, $color])
                <div class="col-sm-6 col-xl-4">
                    <div class="block block-rounded h-100 mb-0">
                        <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fs-sm text-muted mb-1">{{ __($label) }}</div>
                                <div class="fs-4 fw-bold {{ $color }}">৳ {{ number_format($totals[$key], 2) }}</div>
                            </div>
                            <i class="fa {{ $icon }} fs-3 {{ $color }}" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="text-muted fs-sm mb-4">{{ __('dashboard.balance_explanation') }}</p>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h2 class="block-title">{{ __('dashboard.quick_actions') }}</h2>
            </div>
            <div class="block-content block-content-full d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ route('invoices.create') }}"><i class="fa fa-plus me-1"></i> {{ __('dashboard.new_invoice') }}</a>
                <a class="btn btn-alt-primary" href="{{ route('company-payments.index') }}">{{ __('dashboard.make_payment') }}</a>
                <a class="btn btn-alt-success" href="{{ route('commission-receipts.index') }}">{{ __('dashboard.record_commission') }}</a>
                <a class="btn btn-alt-secondary" href="{{ route('companies.create') }}">{{ __('dashboard.add_company') }}</a>
                <a class="btn btn-alt-secondary" href="{{ route('products.create') }}">{{ __('dashboard.add_product') }}</a>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-6">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h2 class="block-title">{{ __('dashboard.due_companies') }}</h2>
                        <a href="{{ route('company-reports.index', ['from' => '1000-01-01', 'to' => $today]) }}" class="btn btn-sm btn-alt-primary">{{ __('dashboard.view_all') }}</a>
                    </div>
                    <div class="block-content block-content-full">
                        <div class="table-responsive">
                            <table class="table table-vcenter">
                                <thead><tr><th>{{ __('dashboard.company') }}</th><th class="text-end">{{ __('dashboard.amount_due') }}</th><th></th></tr></thead>
                                <tbody>
                                    @forelse ($dueCompanies as $row)
                                        <tr>
                                            <td>{{ $row['company']->name }}{{ $row['company']->trashed() ? __(' (মুছে ফেলা)') : '' }}</td>
                                            <td class="text-end">৳ {{ number_format($row['due'], 2) }}</td>
                                            <td class="text-end"><a class="btn btn-sm btn-alt-primary" href="{{ route('company-reports.index', ['company_id' => $row['company']->id, 'from' => '1000-01-01', 'to' => $today]) }}">{{ __('dashboard.view_account') }}</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-muted">{{ __('dashboard.no_due') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h2 class="block-title">{{ __('dashboard.recent_invoices') }}</h2>
                        <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-alt-primary">{{ __('dashboard.view_all') }}</a>
                    </div>
                    <div class="block-content block-content-full">
                        <div class="table-responsive">
                            <table class="table table-vcenter">
                                <thead><tr><th>{{ __('dashboard.invoice') }}</th><th>{{ __('dashboard.company') }}</th><th>{{ __('dashboard.date') }}</th><th class="text-end">{{ __('dashboard.invoice_total') }}</th></tr></thead>
                                <tbody>
                                    @forelse ($recentInvoices as $invoice)
                                        <tr>
                                            <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a></td>
                                            <td>{{ $invoice->company->name }}{{ $invoice->company->trashed() ? __(' (মুছে ফেলা)') : '' }}</td>
                                            <td>{{ $invoice->invoice_date->format('d-m-Y') }}</td>
                                            <td class="text-end">৳ {{ number_format((float) $invoice->gross_amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">{{ __('dashboard.no_invoices') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default"><h2 class="block-title">{{ __('dashboard.active_records') }}</h2></div>
            <div class="block-content block-content-full">
                <div class="row g-3">
                    @foreach ([
                        ['companies', 'dashboard.companies', 'companies.index'],
                        ['products', 'dashboard.products', 'products.index'],
                        ['groups', 'dashboard.groups', 'groups.index'],
                    ] as [$key, $label, $route])
                        <div class="col-6 col-lg-4">
                            <a class="d-block rounded bg-body-light p-3 text-decoration-none" href="{{ route($route) }}">
                                <span class="d-block fs-sm text-muted">{{ __($label) }}</span>
                                <span class="fs-4 fw-bold">{{ $counts[$key] }}</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
