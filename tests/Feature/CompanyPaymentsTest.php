<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use App\Services\CompanyAccountReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompanyPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_payments_are_allocated_and_reports_use_transaction_dates(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Acme']);
        $other = Company::create(['name' => 'Other']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $base = [
            'company_id' => $company->id,
            'commission_basis' => 'percentage',
            'commission_rate' => 10,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100]],
        ];
        $this->post(route('invoices.store'), $base + [
            'invoice_number' => 'FIRST', 'invoice_date' => '2026-01-01', 'commission_type' => 'instant',
            'initial_paid_amount' => 20, 'initial_payment_date' => '2026-01-02', 'initial_payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $base['items'][0]['unit_price'] = 200;
        $this->post(route('invoices.store'), $base + [
            'invoice_number' => 'SECOND', 'invoice_date' => '2026-02-01', 'commission_type' => 'deferred',
        ])->assertSessionHasNoErrors();
        $first = PurchaseInvoice::where('invoice_number', 'FIRST')->firstOrFail();
        $second = PurchaseInvoice::where('invoice_number', 'SECOND')->firstOrFail();
        $this->assertDatabaseHas('company_payments', ['company_id' => $company->id, 'amount' => 20]);

        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 100, 'payment_date' => '2026-03-01', 'payment_method' => 'Bank',
        ])->assertSessionHasNoErrors()->assertRedirect(route('company-payments.index', ['company_id' => $company->id]));
        $this->assertSame('0.00', $first->fresh()->due_amount);
        $this->assertSame('paid', $first->fresh()->status);
        $this->assertSame('170.00', $second->fresh()->due_amount);
        $this->assertSame('partial', $second->fresh()->status);
        $payment = $company->payments()->where('amount', 100)->firstOrFail();
        $this->assertCount(2, $payment->allocations);
        $this->assertSame('70.00', $payment->allocations->first()->amount);
        $this->assertSame('30.00', $payment->allocations->last()->amount);
        $this->assertSame(0, $other->payments()->count());

        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => '170.01', 'payment_date' => '2026-03-02', 'payment_method' => 'Bank',
        ])->assertSessionHasErrors('amount');
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 1, 'payment_date' => '2025-12-31', 'payment_method' => 'Bank',
        ])->assertSessionHasErrors('amount');
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => '1.001', 'payment_date' => '2026-03-02', 'payment_method' => 'Bank',
        ])->assertSessionHasErrors('amount');
        $this->assertSame(2, $company->payments()->count());
        $this->assertSame('170.00', $second->fresh()->due_amount);

        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => 5, 'received_date' => '2026-03-01', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors()->assertRedirect(route('commission-receipts.index', ['company_id' => $company->id]));
        $reports = app(CompanyAccountReportService::class);
        $row = $reports->summaries('2026-02-01', '2026-03-01')->firstWhere('company.id', $company->id);
        $this->assertEquals([200, 100, 170, 20, 5, 15], [
            $row['purchases'], $row['paid'], $row['due'], $row['commission_earned'], $row['commission_received'], $row['commission_due'],
        ]);
        $row = $reports->summaries('2026-01-01', '2026-01-31')->firstWhere('company.id', $company->id);
        $this->assertEquals([100, 20, 70, 10, 10, 0], [
            $row['purchases'], $row['paid'], $row['due'], $row['commission_earned'], $row['commission_received'], $row['commission_due'],
        ]);

        $this->get(route('companies.show', $company))->assertOk()->assertSee('Commission receivable')->assertSee('170.00');
        $this->get(route('company-payments.index', ['company_id' => $company->id]))->assertOk()->assertSee('FIRST')->assertSee('SECOND');
        $this->get(route('company-reports.index', ['year' => 2026]))->assertOk()->assertSee('Acme')->assertSee('300.00');
        $this->get(route('company-reports.index', ['year' => 2026, 'company_id' => $company->id]))
            ->assertOk()->assertSee('Acme')->assertDontSee('<td>Other</td>', false);
        $this->get(route('company-reports.index', ['from' => '2026-02-01', 'to' => '2026-03-01']))->assertOk()->assertSee('170.00');
        $this->from(route('company-reports.index'))->get(route('company-reports.index', [
            'year' => 2026, 'from' => '2026-01-01',
        ]))->assertSessionHasErrors('year');
        $this->get(route('invoices.show', $second))->assertOk()->assertDontSee('Record company payment')->assertSee('Pay company balance');
        $this->assertDatabaseMissing('company_payments', ['company_id' => $other->id]);
    }

    public function test_migration_preserves_existing_invoice_payments(): void
    {
        $migration = require database_path('migrations/2026_12_11_000002_create_company_payments_table.php');
        $migration->down();
        $company = Company::create(['name' => 'Legacy']);
        $invoice = PurchaseInvoice::create([
            'company_id' => $company->id, 'invoice_number' => 'OLD', 'invoice_date' => '2026-01-01',
            'commission_rate' => 0, 'commission_type' => 'instant', 'gross_amount' => 100,
            'commission_amount' => 0, 'net_payable' => 100, 'paid_amount' => 40, 'due_amount' => 60, 'status' => 'partial',
        ]);
        $id = DB::table('invoice_payments')->insertGetId([
            'purchase_invoice_id' => $invoice->id, 'amount' => 40, 'payment_date' => '2026-01-02',
            'payment_method' => 'Cash', 'note' => 'Legacy note', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $migration->up();
        $record = DB::table('invoice_payments')->where('id', $id)->first();
        $this->assertNotNull($record->company_payment_id);
        $this->assertDatabaseHas('company_payments', [
            'id' => $record->company_payment_id, 'company_id' => $company->id, 'amount' => 40, 'note' => 'Legacy note',
        ]);
        $this->assertSame('60.00', $invoice->fresh()->due_amount);
        $this->expectException(\RuntimeException::class);
        $migration->down();
    }
}
