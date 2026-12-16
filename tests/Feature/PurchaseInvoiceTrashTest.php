<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use App\Services\CompanyAccountReportService;
use App\Services\CommissionReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseInvoiceTrashTest extends TestCase
{
    use RefreshDatabase;

    private function createInvoice(Company $company, Product $product, string $number, string $type = 'deferred'): PurchaseInvoice
    {
        $this->post(route('invoices.store'), [
            'company_id' => $company->id,
            'invoice_number' => $number,
            'invoice_date' => '2026-01-01',
            'commission_basis' => 'percentage',
            'commission_rate' => 10,
            'commission_type' => $type,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->assertSessionHasNoErrors();

        return PurchaseInvoice::where('invoice_number', $number)->firstOrFail();
    }

    public function test_unsettled_invoice_can_be_trashed_restored_and_permanently_deleted(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $invoice = $this->createInvoice($company, $product, 'TRASH-1');
        $itemId = $invoice->items()->firstOrFail()->id;

        $this->get(route('invoices.index'))->assertOk()->assertSee(route('invoices.destroy', $invoice));
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect(route('invoices.index'));
        $this->assertSoftDeleted($invoice);
        $this->get(route('invoices.index'))->assertDontSee('TRASH-1');
        $this->get(route('invoices.show', $invoice))->assertNotFound();
        $this->get(route('invoices.trashed'))->assertOk()->assertSee('TRASH-1')
            ->assertSee(route('invoices.restore', $invoice->id))
            ->assertSee(route('invoices.forceDelete', $invoice->id))
            ->assertSee('স্থায়ীভাবে মুছুন');
        $this->withSession(['locale' => 'en'])->get(route('invoices.trashed'))
            ->assertOk()->assertSee('Permanently delete');
        $this->get(route('products.show', $product))->assertOk()->assertDontSee('TRASH-1');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('TRASH-1')
            ->assertViewHas('totals', fn ($totals) => $totals['purchases'] == 0 && $totals['due'] == 0 && $totals['commission_due'] == 0);
        $this->assertEquals(0, app(CommissionReportService::class)->forYear($company, 2026)['receivable']);
        $this->getJson(route('company-payments.available', ['company_id' => $company->id, 'payment_date' => '2026-03-01']))
            ->assertJson(['amount' => '0.00']);
        $this->getJson(route('commission-receipts.available', ['company_id' => $company->id, 'received_date' => '2026-03-01']))
            ->assertJson(['amount' => '0.00']);

        $this->put(route('invoices.restore', $invoice->id))->assertRedirect(route('invoices.trashed'));
        $this->assertNotSoftDeleted($invoice);
        $this->get(route('products.show', $product))->assertOk()->assertSee('TRASH-1');
        $this->assertEquals(10, app(CommissionReportService::class)->forYear($company, 2026)['receivable']);
        $summary = app(CompanyAccountReportService::class)->summaries('2026-01-01', '2026-03-01', $company->id)->first();
        $this->assertEquals([100, 100, 10], [$summary['purchases'], $summary['due'], $summary['commission_due']]);
        $this->put(route('invoices.restore', $invoice->id))->assertNotFound();
        $this->delete(route('invoices.forceDelete', $invoice->id))->assertNotFound();
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect();
        $this->delete(route('invoices.forceDelete', $invoice->id))->assertRedirect(route('invoices.trashed'));
        $this->assertDatabaseMissing('purchase_invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('purchase_invoice_items', ['id' => $itemId]);
    }

    public function test_shared_payment_and_commission_are_excluded_restored_and_adjusted_on_permanent_deletion(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $first = $this->createInvoice($company, $product, 'FIRST');
        $second = $this->createInvoice($company, $product, 'SECOND');
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 150, 'payment_date' => '2026-01-02', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => 15, 'received_date' => '2026-01-02',
        ])->assertSessionHasNoErrors();
        $payment = $company->payments()->firstOrFail();
        $receipt = $company->commissionReceipts()->firstOrFail();
        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->withHeaders($headers)->delete(route('invoices.destroy', $first))
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSoftDeleted($first);
        $this->assertEquals([100, 50, 50, 10, 5, 5], array_values(array_intersect_key(
            app(CompanyAccountReportService::class)->summaries('2026-01-01', '2026-03-01', $company->id)->first(),
            array_flip(['purchases', 'paid', 'due', 'commission_earned', 'commission_received', 'commission_due'])
        )));
        $this->get(route('company-payments.index'))->assertOk()->assertSee('SECOND')->assertDontSee('FIRST')
            ->assertViewHas('totalPaid', fn ($amount) => (float) $amount === 50.0);
        $this->get(route('commission-receipts.index'))->assertOk()->assertSee('SECOND')->assertDontSee('FIRST')
            ->assertSee('5.00');
        $this->get(route('companies.show', $company))->assertOk()->assertDontSee('150.00');
        $this->get(route('dashboard'))->assertOk()->assertViewHas('totals', fn ($totals) => $totals['paid'] == 50 && $totals['commission_received'] == 5);
        $this->assertEquals(5, app(CommissionReportService::class)->forYear($company, 2026)['realized']);

        $this->withHeaders($headers)->put(route('invoices.restore', $first->id))->assertOk()->assertJson(['success' => true]);
        $this->get(route('company-payments.index'))->assertOk()->assertSee('FIRST')->assertSee('SECOND')
            ->assertViewHas('totalPaid', fn ($amount) => (float) $amount === 150.0);
        $this->get(route('commission-receipts.index'))->assertOk()->assertSee('FIRST')->assertSee('15.00');
        $this->withHeaders($headers)->delete(route('invoices.destroy', $first))->assertOk();
        $this->withHeaders($headers)->delete(route('invoices.forceDelete', $first->id))->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('purchase_invoices', ['id' => $first->id]);
        $this->assertSame('50.00', $payment->fresh()->amount);
        $this->assertSame('5.00', $receipt->fresh()->amount);
        $this->assertSame('50.00', $second->fresh()->paid_amount);
        $this->assertCount(1, $payment->fresh()->allocations);
        $this->assertCount(1, $receipt->fresh()->allocations);
        $this->get(route('company-payments.index'))->assertOk()->assertSee('SECOND')
            ->assertViewHas('totalPaid', fn ($amount) => (float) $amount === 50.0);
    }

    public function test_trashed_invoice_prevents_company_permanent_deletion(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $invoice = PurchaseInvoice::create([
            'company_id' => $company->id, 'invoice_number' => 'ORPHAN-TEST', 'invoice_date' => '2026-01-01',
            'commission_rate' => 0, 'commission_type' => 'deferred', 'gross_amount' => 100,
            'commission_amount' => 0, 'net_payable' => 100, 'paid_amount' => 0, 'due_amount' => 100, 'status' => 'unpaid',
        ]);
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect();
        $company->delete();

        $this->delete(route('companies.forceDelete', $company))->assertRedirect()->assertSessionHas('error');
        $this->assertSoftDeleted($company);
        $this->get(route('invoices.trashed'))->assertOk()->assertSee('ORPHAN-TEST')->assertSee('Company');
    }

    public function test_permanent_deletion_removes_transactions_only_linked_to_invoice(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $invoice = $this->createInvoice($company, $product, 'LINKED');
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 5, 'payment_date' => '2026-01-02', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => 5, 'received_date' => '2026-01-02',
        ])->assertSessionHasNoErrors();
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect();
        $this->get(route('company-payments.index'))->assertOk()->assertDontSee('LINKED')
            ->assertViewHas('totalPaid', fn ($amount) => (float) $amount === 0.0);
        $this->get(route('commission-receipts.index'))->assertOk()->assertDontSee('LINKED');
        $this->delete(route('invoices.forceDelete', $invoice->id))->assertRedirect();
        $this->assertDatabaseCount('invoice_payments', 0);
        $this->assertDatabaseCount('company_payments', 0);
        $this->assertDatabaseCount('commission_payouts', 0);
        $this->assertDatabaseCount('commission_receipts', 0);
    }

    public function test_instant_commission_is_excluded_and_restored(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $invoice = $this->createInvoice($company, $product, 'INSTANT', 'instant');

        $this->delete(route('invoices.destroy', $invoice))->assertRedirect();
        $summary = app(CompanyAccountReportService::class)->summaries('2026-01-01', '2026-03-01', $company->id)->first();
        $this->assertEquals([0, 0, 0], [$summary['purchases'], $summary['due'], $summary['commission_received']]);
        $this->put(route('invoices.restore', $invoice->id))->assertRedirect();
        $summary = app(CompanyAccountReportService::class)->summaries('2026-01-01', '2026-03-01', $company->id)->first();
        $this->assertEquals([100, 90, 10], [$summary['purchases'], $summary['due'], $summary['commission_received']]);
    }

    public function test_permanent_deletion_rolls_back_when_linked_amounts_are_inconsistent(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $invoice = $this->createInvoice($company, $product, 'INVALID');
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 5, 'payment_date' => '2026-01-02', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => 5, 'received_date' => '2026-01-02',
        ])->assertSessionHasNoErrors();
        $payment = $company->payments()->firstOrFail();
        $receipt = $company->commissionReceipts()->firstOrFail();
        $receipt->update(['amount' => 1]);
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect();
        $this->delete(route('invoices.forceDelete', $invoice->id))->assertStatus(500);
        $this->assertSoftDeleted($invoice);
        $this->assertDatabaseHas('company_payments', ['id' => $payment->id, 'amount' => 5]);
        $this->assertDatabaseCount('invoice_payments', 1);
        $this->assertDatabaseCount('commission_payouts', 1);
    }
}
