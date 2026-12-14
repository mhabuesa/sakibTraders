@extends('backend.layouts.app')
@section('title', 'কোম্পানি')
@section('content')
    <div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="row">
            <div class="col-lg-12">
                <div class="block block-rounded">
                    <div class="block-header">
                        <h3 class="block-title">কোম্পানির তালিকা</h3>
                        <div class="block-options">
                            <a href="{{ route('companies.create') }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus me-1"></i> নতুন কোম্পানি যোগ করুন
                            </a>
                        </div>
                    </div>
                    <div class="block-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>কোম্পানি</th>
                                        <th>ফোন</th>
                                        <th>পণ্য</th>
                                        <th>কেনার বিল</th>
                                        <th>কোম্পানিকে প্রদেয় বকেয়া</th>
                                        <th>কার্যক্রম</th>
                                    </tr>
                                </thead>
                                <tbody data-empty-message="কোনো কোম্পানি নেই।" data-colspan="6">
                                    @forelse ($companies as $company)
                                        <tr>
                                            <td>{{ $company->name }}</td>
                                            <td>{{ $company->phone ?: '—' }}</td>
                                            <td>{{ $company->products_count }}</td>
                                            <td>{{ $company->purchase_invoices_count }}</td>
                                            <td>{{ number_format($company->outstanding ?? 0, 2) }}</td>
                                            <td>
                                                <a href="{{ route('companies.show', $company) }}" class="btn btn-sm btn-alt-primary">হিসাব দেখুন</a>
                                                <a href="{{ route('company-payments.index', ['company_id' => $company->id]) }}" class="btn btn-sm btn-alt-success">পেমেন্ট</a>
                                                <a href="{{ route('commission-receipts.index', ['company_id' => $company->id]) }}" class="btn btn-sm btn-alt-info">কমিশন প্রাপ্তি</a>
                                                <a href="" class="btn btn-sm btn-primary"> <i class="fas fa-pencil"></i> </a>
                                                <form method="POST" action="{{ route('companies.destroy', $company->id) }}" class="d-inline js-company-confirm"
                                                    data-title="Move company to trash?" data-text="You can restore this company later."
                                                    data-icon="warning" data-confirm-text="Yes, move to trash!">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Move to trash" aria-label="Move {{ $company->name }} to trash"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">কোনো কোম্পানি নেই।</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('backend.companies.partials.confirmation')
