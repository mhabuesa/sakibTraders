<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use App\Services\CompanyAccountReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseInvoiceEditTest extends TestCase
{
    use RefreshDatabase;

    private function createInvoice(): array
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Company']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id]);
        $data = [
            'company_id' => $company->id,
            'invoice_number' => 'INV-1',
            'invoice_date' => '2026-01-01',
            'commission_basis' => 'flat',
            'commission_rate' => '30',
            'commission_type' => 'deferred',
            'items' => [['product_id' => $product->id, 'quantity' => '1', 'unit_price' => '100']],
        ];
        $this->post(route('invoices.store'), $data)->assertSessionHasNoErrors();

        return [$company, $product, PurchaseInvoice::where('invoice_number', 'INV-1')->firstOrFail(), $data];
    }

    public function test_edit_page_prefills_existing_lines_and_flat_commission(): void
    {
        [$company, $product, $invoice, $data] = $this->createInvoice();
        $data['items'][] = ['product_id' => $product->id, 'quantity' => '2', 'unit_price' => '15'];
        $this->put(route('invoices.update', $invoice), $data)->assertSessionHasNoErrors();

        $this->get(route('invoices.edit', $invoice))->assertOk()
            ->assertSee('পণ্য কেনার বিল সম্পাদনা')
            ->assertSee('action="'.route('invoices.update', $invoice).'"', false)
            ->assertSee('value="INV-1"', false)
            ->assertSee('value="30"', false)
            ->assertSee('"quantity":"1.000"', false)
            ->assertSee('"quantity":"2.000"', false)
            ->assertSee('name="company_id" value="'.$company->id.'"', false)
            ->assertDontSee('এখন কত টাকা দিয়েছেন');

        $this->withSession(['_old_input' => [
            'items' => [['product_id' => $product->id, 'quantity' => '3', 'unit_price' => '20']],
            'invoice_number' => 'CHANGED',
        ]])->get(route('invoices.edit', $invoice))->assertOk()
            ->assertSee('value="CHANGED"', false)->assertSee('"quantity":"3"', false);

        $this->withSession(['_old_input' => ['_invoice_form' => '1']])
            ->get(route('invoices.edit', $invoice))->assertOk()->assertSee('const oldItems = [];', false);
    }

    public function test_update_recalculates_balances_and_preserves_payments_and_receipts(): void
    {
        [$company, $product, $invoice, $data] = $this->createInvoice();
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => '40', 'payment_date' => '2026-02-01', 'payment_method' => 'Bank', 'note' => 'Payment',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => '10', 'received_date' => '2026-03-01', 'note' => 'Receipt',
        ])->assertSessionHasNoErrors();
        $data['invoice_number'] = 'INV-UPDATED';
        $data['items'][0]['unit_price'] = '200';
        $data['commission_basis'] = 'percentage';
        $data['commission_rate'] = '10';
        $this->put(route('invoices.update', $invoice), $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('200.00', $invoice->gross_amount);
        $this->assertSame('20.00', $invoice->commission_amount);
        $this->assertSame('200.00', $invoice->net_payable);
        $this->assertSame('40.00', $invoice->paid_amount);
        $this->assertSame('160.00', $invoice->due_amount);
        $this->assertSame('partial', $invoice->status);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame(1, $invoice->commissionPayouts()->count());
        $this->assertDatabaseHas('company_payments', ['company_id' => $company->id, 'amount' => 40, 'note' => 'Payment']);
        $this->assertDatabaseHas('commission_receipts', ['company_id' => $company->id, 'amount' => 10, 'note' => 'Receipt']);
        $report = app(CompanyAccountReportService::class)->summaries('2026-01-01', '2026-12-31', $company->id)->first();
        $this->assertEquals([200, 40, 160, 20, 10, 10], [
            $report['purchases'], $report['paid'], $report['due'], $report['commission_earned'], $report['commission_received'], $report['commission_due'],
        ]);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('INV-UPDATED')->assertSee('160');
    }

    public function test_invoice_displays_truncated_whole_numbers_without_changing_saved_amounts(): void
    {
        [$company, $product, $invoice] = $this->createInvoice();
        $invoice->update(['gross_amount' => '105.45', 'net_payable' => '105.45', 'due_amount' => '105.45']);
        $invoice->items()->update(['quantity' => '5.450', 'unit_price' => '21.09', 'line_total' => '105.45']);

        $this->get(route('invoices.show', $invoice))->assertOk()
            ->assertSee('>5</td>', false)
            ->assertSee('>21</td>', false)
            ->assertSee('>105</td>', false)
            ->assertDontSee('105.45');
        $this->get(route('invoices.index'))->assertOk()
            ->assertSee('>105</td>', false)->assertDontSee('105.45');
        $this->assertSame('105.45', $invoice->fresh()->gross_amount);
    }

    public function test_update_rejects_conflicts_without_changing_records(): void
    {
        [$company, $product, $invoice, $data] = $this->createInvoice();
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => '40', 'payment_date' => '2026-02-01', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => '10', 'received_date' => '2026-03-01',
        ])->assertSessionHasNoErrors();
        $other = Company::create(['name' => 'Other']);
        $otherProduct = Product::create(['name' => 'Other product', 'company_id' => $other->id]);
        $cases = [
            ['company_id' => $other->id],
            ['items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 39]]],
            ['commission_rate' => 9],
            ['commission_type' => 'instant'],
            ['invoice_date' => '2026-02-02'],
            ['items' => [['product_id' => $otherProduct->id, 'quantity' => 1, 'unit_price' => 100]]],
            ['initial_paid_amount' => 20],
        ];
        $errors = ['company_id', 'items', 'commission_rate', 'commission_rate', 'invoice_date', 'items', 'initial_paid_amount'];
        foreach ($cases as $index => $changes) {
            $this->from(route('invoices.edit', $invoice))
                ->put(route('invoices.update', $invoice), array_replace($data, $changes))
                ->assertRedirect(route('invoices.edit', $invoice))->assertSessionHasErrors($errors[$index]);
            $this->assertSame('100.00', $invoice->fresh()->gross_amount);
            $this->assertSame('60.00', $invoice->fresh()->due_amount);
            $this->assertDatabaseHas('purchase_invoice_items', ['purchase_invoice_id' => $invoice->id, 'product_id' => $product->id, 'unit_price' => 100]);
        }
    }

    public function test_existing_deleted_products_can_be_preserved_but_not_added_to_another_invoice(): void
    {
        [$company, $product, $invoice, $data] = $this->createInvoice();
        $product->delete();
        $this->get(route('invoices.edit', $invoice))->assertOk()->assertSee('Product');
        $this->put(route('invoices.update', $invoice), $data)->assertSessionHasNoErrors();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Product');

        $new = $data;
        $new['invoice_number'] = 'INV-NEW';
        $this->post(route('invoices.store'), $new)->assertSessionHasErrors('items');
    }

    public function test_instant_commission_and_status_are_recalculated(): void
    {
        [$company, $product, $invoice, $data] = $this->createInvoice();
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => '40', 'payment_date' => '2026-02-01', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $data['commission_type'] = 'instant';
        $data['commission_basis'] = 'percentage';
        $data['commission_rate'] = '20';
        $data['items'][0]['unit_price'] = '50';
        $this->put(route('invoices.update', $invoice), $data)->assertSessionHasNoErrors();
        $this->assertSame('10.00', $invoice->fresh()->commission_amount);
        $this->assertSame('0.00', $invoice->fresh()->due_amount);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_edit_routes_require_authentication(): void
    {
        [$company, $product, $invoice, $data] = $this->createInvoice();
        auth()->logout();
        $this->get(route('invoices.edit', $invoice))->assertRedirect(route('login'));
        $this->put(route('invoices.update', $invoice), $data)->assertRedirect(route('login'));
    }
}
