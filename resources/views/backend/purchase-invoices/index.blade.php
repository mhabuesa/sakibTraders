@extends('backend.layouts.app')

@section('content')
    <div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">কোম্পানি থেকে পণ্য কেনার বিল</h3>
                <div class="block-options"><a href="{{ route('invoices.create') }}" class="btn btn-primary btn-sm">নতুন কেনার বিল</a></div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>বিল নম্বর</th>
                                <th>তারিখ</th>
                                <th>কোম্পানি</th>
                                <th>পণ্যের দাম</th>
                                <th>কমিশন</th>
                                <th>মোট দিতে হবে</th>
                                <th>দিয়েছি</th>
                                <th>বাকি</th>
                                <th>অবস্থা</th>
                                <th>কাজ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                                    </td>
                                    <td>{{ $invoice->invoice_date->format('d-M-Y') }}</td>
                                    <td>{{ $invoice->company->name }}</td>
                                    <td>{{ number_format($invoice->gross_amount, 2) }}</td>
                                    <td>{{ number_format($invoice->commission_amount, 2) }}
                                        ({{ $invoice->commission_type === 'instant' ? 'বিলে বাদ' : 'পরে পাব' }})</td>
                                    <td>{{ number_format($invoice->net_payable, 2) }}</td>
                                    <td>{{ number_format($invoice->paid_amount, 2) }}</td>
                                    <td>{{ number_format($invoice->due_amount, 2) }}</td>
                                    <td><span class="badge bg-secondary">{{ ['paid' => 'পরিশোধিত', 'partial' => 'আংশিক পরিশোধিত', 'unpaid' => 'বকেয়া'][$invoice->status] ?? $invoice->status }}</span></td>
                                    <td>
                                        <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm btn-primary fa fa-edit"></a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center">কোনো কেনার বিল পাওয়া যায়নি।</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
