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
        $this->getJson(route('company-payments.available', ['company_id' => $company->id, 'payment_date' => '2026-01-31']))
            ->assertOk()->assertExactJson(['amount' => '70.00']);
        $this->getJson(route('company-payments.available', ['company_id' => $company->id, 'payment_date' => '2026-02-01']))
            ->assertOk()->assertExactJson(['amount' => '270.00']);

        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 100, 'payment_date' => '2026-03-01', 'payment_method' => 'Bank',
        ])->assertSessionHasNoErrors()->assertRedirect(route('company-payments.index', ['company_id' => $company->id]));
        $this->assertSame('0.00', $first->fresh()->due_amount);
        $this->assertSame('paid', $first->fresh()->status);
        $this->assertSame('170.00', $second->fresh()->due_amount);
        $this->assertSame('partial', $second->fresh()->status);
        $this->getJson(route('company-payments.available', ['company_id' => $company->id, 'payment_date' => '2026-01-31']))
            ->assertOk()->assertExactJson(['amount' => '0.00']);
        $this->getJson(route('company-payments.available', ['company_id' => $company->id, 'payment_date' => '2026-03-01']))
            ->assertOk()->assertExactJson(['amount' => '170.00']);
        $this->getJson(route('company-payments.available', ['company_id' => $company->id, 'payment_date' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('payment_date');
        $this->getJson(route('company-payments.available', ['company_id' => $other->id, 'payment_date' => '2026-03-01']))
            ->assertOk()->assertExactJson(['amount' => '0.00']);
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

        $this->get(route('companies.show', $company))->assertOk()->assertSee('কোম্পানির কাছে কমিশন পাওনা')->assertSee('170.00');
        $this->get(route('company-payments.index', ['company_id' => $company->id]))->assertOk()->assertSee('FIRST')->assertSee('SECOND');
        $this->get(route('company-reports.index', ['year' => 2026]))->assertOk()->assertSee('Acme')->assertSee('300.00');
        $this->get(route('company-reports.index', ['year' => 2026, 'company_id' => $company->id]))
            ->assertOk()->assertSee('Acme')->assertSee('কোম্পানিকে প্রদেয় বকেয়া (শেষ তারিখ পর্যন্ত)')
            ->assertSee('কোম্পানির কাছে কমিশন পাওনা (শেষ তারিখ পর্যন্ত)')->assertDontSee('<td>Other</td>', false);
        $this->get(route('company-reports.index', ['from' => '2026-02-01', 'to' => '2026-03-01']))->assertOk()->assertSee('170.00');
        $this->from(route('company-reports.index'))->get(route('company-reports.index', [
            'year' => 2026, 'from' => '2026-01-01',
        ]))->assertSessionHasErrors('year');
        $this->get(route('invoices.show', $second))->assertOk()->assertSee('কোম্পানির পেমেন্ট নিবন্ধন');
        $this->assertDatabaseMissing('company_payments', ['company_id' => $other->id]);
    }

    public function test_payment_report_filters_company_and_inclusive_dates_and_totals_all_results(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Acme']);
        $other = Company::create(['name' => 'Other']);
        foreach ([
            [$company, '2026-01-01', '10.00'],
            [$company, '2026-02-01', '20.00'],
            [$company, '2026-02-28', '30.00'],
            [$company, '2026-03-01', '40.00'],
            [$other, '2026-02-15', '100.00'],
        ] as [$owner, $date, $amount]) {
            $owner->payments()->create(['amount' => $amount, 'payment_date' => $date, 'payment_method' => 'Cash']);
        }
        for ($i = 0; $i < 16; $i++) {
            $company->payments()->create(['amount' => '1.00', 'payment_date' => '2026-02-10', 'payment_method' => 'Cash']);
        }

        $this->get(route('company-payments.index', [
            'company_id' => $company->id, 'from' => '2026-02-01', 'to' => '2026-02-28',
        ]))->assertOk()->assertSee('66.00')->assertSee('30.00')->assertDontSee('100.00');
        $this->get(route('company-payments.index', [
            'company_id' => $company->id, 'from' => '2026-02-01', 'to' => '2026-02-28', 'page' => 2,
        ]))->assertOk()->assertSee('66.00')->assertSee('20.00');
        $this->get(route('company-payments.index', [
            'company_id' => $company->id, 'from' => '2027-01-01',
        ]))->assertOk()->assertSee('0.00')->assertSee('নির্বাচিত শর্তে কোনো পেমেন্ট পাওয়া যায়নি।');
        $this->from(route('company-payments.index'))->get(route('company-payments.index', [
            'from' => '2026-03-01', 'to' => '2026-02-01',
        ]))->assertSessionHasErrors('to');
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
