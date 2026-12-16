<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyPayment;
use App\Models\CommissionReceipt;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseInvoiceService
{
    public function trash(PurchaseInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = $this->lockInvoice($invoice, false);
            $invoice->delete();
        });
    }

    public function restore(PurchaseInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $this->lockInvoice($invoice, true)->restore();
        });
    }

    public function forceDelete(PurchaseInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = $this->lockInvoice($invoice, true);
            foreach ($invoice->payments->groupBy('company_payment_id') as $id => $allocations) {
                if ($id === '') {
                    continue;
                }
                $payment = CompanyPayment::lockForUpdate()->findOrFail($id);
                $remaining = (int) round((float) $payment->amount * 100)
                    - $allocations->sum(fn ($allocation) => (int) round((float) $allocation->amount * 100));
                if ($remaining < 0) {
                    throw new \LogicException('Invoice allocations exceed the company payment.');
                }
                $invoice->payments()->where('company_payment_id', $id)->delete();
                if ($remaining === 0) {
                    $payment->delete();
                } else {
                    $payment->update(['amount' => number_format($remaining / 100, 2, '.', '')]);
                }
            }
            foreach ($invoice->commissionPayouts->groupBy('commission_receipt_id') as $id => $allocations) {
                if ($id === '') {
                    continue;
                }
                $receipt = CommissionReceipt::lockForUpdate()->findOrFail($id);
                $remaining = (int) round((float) $receipt->amount * 100)
                    - $allocations->sum(fn ($allocation) => (int) round((float) $allocation->amount * 100));
                if ($remaining < 0) {
                    throw new \LogicException('Invoice allocations exceed the commission receipt.');
                }
                $invoice->commissionPayouts()->where('commission_receipt_id', $id)->delete();
                if ($remaining === 0) {
                    $receipt->delete();
                } else {
                    $receipt->update(['amount' => number_format($remaining / 100, 2, '.', '')]);
                }
            }
            $invoice->payments()->delete();
            $invoice->commissionPayouts()->delete();
            $invoice->forceDelete();
        });
    }

    private function lockInvoice(PurchaseInvoice $invoice, bool $trashed): PurchaseInvoice
    {
        Company::withTrashed()->lockForUpdate()->findOrFail($invoice->company_id);

        return ($trashed ? PurchaseInvoice::onlyTrashed() : PurchaseInvoice::query())
            ->lockForUpdate()->findOrFail($invoice->id);
    }

    public function create(array $data): PurchaseInvoice
    {
        return DB::transaction(function () use ($data) {
            Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            [$gross, $commission, $netPayable, $items] = $this->calculate($data);
            $paidAmount = (int) round((float) ($data['initial_paid_amount'] ?? 0) * 100);

            if ($paidAmount > $netPayable) {
                throw ValidationException::withMessages([
                    'initial_paid_amount' => __('Initial payment cannot exceed the invoice net payable.'),
                ]);
            }

            $dueAmount = $netPayable - $paidAmount;

            $invoice = PurchaseInvoice::create([
                'company_id' => $data['company_id'],
                'invoice_number' => $data['invoice_number'],
                'invoice_date' => $data['invoice_date'],
                'commission_basis' => $data['commission_basis'],
                'commission_rate' => $data['commission_basis'] === 'percentage' ? $data['commission_rate'] : 0,
                'commission_type' => $data['commission_type'],
                'gross_amount' => number_format($gross / 100, 2, '.', ''),
                'commission_amount' => number_format($commission / 100, 2, '.', ''),
                'net_payable' => number_format($netPayable / 100, 2, '.', ''),
                'paid_amount' => number_format($paidAmount / 100, 2, '.', ''),
                'due_amount' => number_format($dueAmount / 100, 2, '.', ''),
                'status' => $dueAmount <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid'),
            ]);

            $invoice->items()->createMany($items);

            if ($paidAmount > 0) {
                $payment = Company::findOrFail($data['company_id'])->payments()->create([
                    'amount' => number_format($paidAmount / 100, 2, '.', ''),
                    'payment_date' => $data['initial_payment_date'],
                    'payment_method' => $data['initial_payment_method'],
                    'note' => $data['initial_payment_note'] ?? null,
                ]);
                $invoice->payments()->create([
                    'company_payment_id' => $payment->id,
                    'amount' => number_format($paidAmount / 100, 2, '.', ''),
                    'payment_date' => $data['initial_payment_date'],
                    'payment_method' => $data['initial_payment_method'],
                    'note' => $data['initial_payment_note'] ?? null,
                ]);
            }

            return $invoice->load(['company', 'items.product']);
        });
    }

    public function update(PurchaseInvoice $invoice, array $data, bool $canDeleteItems): PurchaseInvoice
    {
        return DB::transaction(function () use ($invoice, $data, $canDeleteItems) {
            $company = Company::withTrashed()->lockForUpdate()->findOrFail($invoice->company_id);
            $invoice = PurchaseInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ((int) $invoice->company_id !== (int) $company->id || (int) $data['company_id'] !== (int) $invoice->company_id) {
                throw ValidationException::withMessages(['company_id' => __('বিলের কোম্পানি পরিবর্তন করা যাবে না।')]);
            }

            $existingProductIds = $invoice->items()->pluck('product_id')->all();
            if (! $canDeleteItems) {
                $existingCounts = array_count_values($existingProductIds);
                $newCounts = array_count_values(array_map('intval', array_column($data['items'], 'product_id')));
                foreach ($existingCounts as $productId => $count) {
                    if (($newCounts[$productId] ?? 0) < $count) {
                        throw ValidationException::withMessages(['items' => __('users.cannot_remove_invoice_item')]);
                    }
                }
            }
            [$gross, $commission, $netPayable, $items] = $this->calculate($data, $existingProductIds, $company->trashed());
            $paidAmount = (int) round((float) $invoice->paid_amount * 100);
            $received = (int) round((float) $invoice->commissionPayouts()->sum('amount') * 100);

            if ($netPayable < $paidAmount) {
                throw ValidationException::withMessages(['items' => __('কোম্পানিকে প্রদেয় টাকা পূর্বে পরিশোধিত টাকার কম হতে পারবে না।')]);
            }
            if ($received > 0 && ($data['commission_type'] !== 'deferred' || $commission < $received)) {
                throw ValidationException::withMessages(['commission_rate' => __('পূর্বে প্রাপ্ত কমিশন অক্ষত রাখতে কমিশনের ধরন পরিবর্তন বা প্রাপ্ত অঙ্কের কম করা যাবে না।')]);
            }
            $invoiceDate = Carbon::parse($data['invoice_date'])->toDateString();
            if ($invoice->invoice_date->toDateString() !== $invoiceDate) {
                $firstPayment = $invoice->payments()->min('payment_date');
                $firstReceipt = $invoice->commissionPayouts()->min('received_date');
                if (($firstPayment && $invoiceDate > Carbon::parse($firstPayment)->toDateString())
                    || ($firstReceipt && $invoiceDate > Carbon::parse($firstReceipt)->toDateString())) {
                    throw ValidationException::withMessages(['invoice_date' => __('বিলের তারিখ বিদ্যমান পেমেন্ট বা কমিশন প্রাপ্তির তারিখের পরে হতে পারবে না।')]);
                }
            }

            $due = $netPayable - $paidAmount;
            $invoice->update([
                'invoice_number' => $data['invoice_number'],
                'invoice_date' => $data['invoice_date'],
                'commission_basis' => $data['commission_basis'],
                'commission_rate' => $data['commission_basis'] === 'percentage' ? $data['commission_rate'] : 0,
                'commission_type' => $data['commission_type'],
                'gross_amount' => number_format($gross / 100, 2, '.', ''),
                'commission_amount' => number_format($commission / 100, 2, '.', ''),
                'net_payable' => number_format($netPayable / 100, 2, '.', ''),
                'due_amount' => number_format($due / 100, 2, '.', ''),
                'status' => $due <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid'),
            ]);
            $invoice->items()->delete();
            $invoice->items()->createMany($items);

            return $invoice->load(['company', 'items.product']);
        });
    }

    private function calculate(array $data, array $existingProductIds = [], bool $companyTrashed = false): array
    {
        $products = Product::withTrashed()
            ->whereIn('id', collect($data['items'])->pluck('product_id'))
            ->get()->keyBy('id');
        $productIds = array_unique(array_map('intval', array_column($data['items'], 'product_id')));
        if ($products->count() !== count($productIds)) {
            throw ValidationException::withMessages(['items' => __('এক বা একাধিক নির্বাচিত পণ্য পাওয়া যায়নি।')]);
        }

        foreach ($products as $product) {
            $isExisting = in_array($product->id, $existingProductIds);
            if ((! $isExisting && ($product->trashed() || $companyTrashed))
                || (! $isExisting && (int) $product->company_id !== (int) $data['company_id'])) {
                throw ValidationException::withMessages(['items' => __('নতুন পণ্য অবশ্যই নির্বাচিত কোম্পানির সক্রিয় পণ্য হতে হবে।')]);
            }
        }

        $gross = 0;
        $items = [];
        foreach ($data['items'] as $item) {
            $lineAmount = (float) $item['quantity'] * (float) $item['unit_price'];
            if ($lineAmount > 999999999999.99 || $gross / 100 + $lineAmount > 999999999999.99) {
                throw ValidationException::withMessages(['items' => __('বিলের মোট টাকা গ্রহণযোগ্য সীমার বেশি।')]);
            }
            $lineTotal = (int) round($lineAmount * 100);
            $gross += $lineTotal;
            $items[] = [
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => number_format($lineTotal / 100, 2, '.', ''),
            ];
        }
        $commission = $data['commission_basis'] === 'flat'
            ? (int) round((float) $data['commission_rate'] * 100)
            : (int) round($gross * ((float) $data['commission_rate'] / 100));
        if ($data['commission_type'] === 'instant' && $commission > $gross) {
            throw ValidationException::withMessages(['commission_rate' => __('বিলে বাদ দেওয়া কমিশন পণ্যের মোট দামের বেশি হতে পারে না।')]);
        }

        return [$gross, $commission, $data['commission_type'] === 'instant' ? $gross - $commission : $gross, $items];
    }
}
