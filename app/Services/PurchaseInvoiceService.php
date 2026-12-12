<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseInvoiceService
{
    public function create(array $data): PurchaseInvoice
    {
        return DB::transaction(function () use ($data) {
            Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $products = Product::query()
                ->whereIn('id', collect($data['items'])->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $productIds = array_unique(array_map('intval', array_column($data['items'], 'product_id')));
            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected products are no longer available.',
                ]);
            }

            foreach ($products as $product) {
                if ((int) $product->company_id !== (int) $data['company_id']) {
                    throw ValidationException::withMessages([
                        'items' => 'Every invoice product must belong to the selected company.',
                    ]);
                }
            }

            $gross = 0;
            $items = [];
            foreach ($data['items'] as $item) {
                $lineAmount = (float) $item['quantity'] * (float) $item['unit_price'];
                if ($lineAmount > 999999999999.99 || $gross / 100 + $lineAmount > 999999999999.99) {
                    throw ValidationException::withMessages([
                        'items' => 'Invoice total exceeds the supported amount.',
                    ]);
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
                throw ValidationException::withMessages([
                    'commission_rate' => 'Instant commission cannot exceed the invoice total.',
                ]);
            }
            $netPayable = $data['commission_type'] === 'instant' ? $gross - $commission : $gross;
            $paidAmount = (int) round((float) ($data['initial_paid_amount'] ?? 0) * 100);

            if ($paidAmount > $netPayable) {
                throw ValidationException::withMessages([
                    'initial_paid_amount' => 'Initial payment cannot exceed the invoice net payable.',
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

}
