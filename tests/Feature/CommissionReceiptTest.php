<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PurchaseInvoice;
use App\Models\User;
use App\Services\CommissionReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommissionReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function invoice(Company $company, string $number, string $date, string $type, float $commission): PurchaseInvoice
    {
        return PurchaseInvoice::create([
            'company_id' => $company->id,
            'invoice_number' => $number,
            'invoice_date' => $date,
            'commission_basis' => 'flat',
            'commission_rate' => 0,
            'commission_type' => $type,
            'gross_amount' => 100,
            'commission_amount' => $commission,
            'net_payable' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
            'status' => 'unpaid',
        ]);
    }

    public function test_receipt_spans_oldest_deferred_invoices_and_preserves_reports(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'First company']);
        $other = Company::create(['name' => 'Other company']);
        $first = $this->invoice($company, 'OLD', '2025-01-01', 'deferred', 20);
        $second = $this->invoice($company, 'NEW', '2026-01-01', 'deferred', 30);
        $this->invoice($company, 'INSTANT', '2025-01-01', 'instant', 50);
        $this->invoice($other, 'OTHER', '2025-01-01', 'deferred', 100);
        $this->getJson(route('commission-receipts.available', ['company_id' => $company->id, 'received_date' => '2026-01-02']))
            ->assertOk()->assertJson(['amount' => '50.00', 'invoice_count' => 2]);
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => '35.25', 'received_date' => '2026-01-02',
            'payment_method' => 'Bank', 'note' => 'Half-year settlement',
        ])->assertSessionHasNoErrors()->assertRedirect(route('commission-receipts.index', ['company_id' => $company->id]));
        $receipt = $company->commissionReceipts()->firstOrFail();
        $this->assertSame('35.25', $receipt->amount);
        $this->assertCount(2, $receipt->allocations);
        $this->assertDatabaseHas('commission_payouts', ['purchase_invoice_id' => $first->id, 'amount' => 20, 'commission_receipt_id' => $receipt->id]);
        $this->assertDatabaseHas('commission_payouts', ['purchase_invoice_id' => $second->id, 'amount' => 15.25, 'commission_receipt_id' => $receipt->id]);
        $this->getJson(route('commission-receipts.available', ['company_id' => $company->id, 'received_date' => '2025-12-31']))
            ->assertOk()->assertJson(['amount' => '0.00', 'invoice_count' => 0]);
        $this->getJson(route('commission-receipts.available', ['company_id' => $company->id, 'received_date' => '2026-01-02']))
            ->assertJson(['amount' => '14.75', 'invoice_count' => 1]);
        $report = app(CommissionReportService::class)->forYear($company, 2026);
        $this->assertEquals(['earned' => 100, 'realized' => 85.25, 'receivable' => 14.75], array_intersect_key($report, array_flip(['earned', 'realized', 'receivable'])));
        $this->assertEquals(20, app(CommissionReportService::class)->forYear($company, 2025)['receivable']);
        $this->get(route('commission-receipts.index', ['company_id' => $company->id]))->assertOk()->assertSee('Half-year settlement')->assertSee('OLD')->assertSee('NEW');
        $this->get(route('invoices.show', $second))->assertOk()->assertSee('14.75')->assertSee('Receive company commission')->assertDontSee('Record deferred commission received');
        $this->get(route('companies.show', $company))->assertOk()->assertSee('Receive commission');

        foreach ([
            ['amount' => '14.76', 'received_date' => '2026-01-02'],
            ['amount' => '1', 'received_date' => '2024-12-31'],
            ['amount' => '1.001', 'received_date' => '2026-01-02'],
            ['amount' => '0', 'received_date' => '2026-01-02'],
        ] as $invalid) {
            $this->post(route('commission-receipts.store'), $invalid + ['company_id' => $company->id])->assertSessionHasErrors('amount');
        }
        $this->assertSame(1, $company->commissionReceipts()->count());
        $this->assertSame(0, $other->commissionReceipts()->count());
        $this->post(route('commission-receipts.store'), ['company_id' => $company->id, 'amount' => '14.75', 'received_date' => '2026-01-02'])
            ->assertSessionHasNoErrors();
        $this->getJson(route('commission-receipts.available', ['company_id' => $company->id, 'received_date' => '2026-01-02']))
            ->assertJson(['amount' => '0.00', 'invoice_count' => 0]);
        $other->delete();
        $this->post(route('commission-receipts.store'), ['company_id' => $other->id, 'amount' => '1', 'received_date' => '2026-01-02'])
            ->assertSessionHasErrors('company_id');
    }

    public function test_migration_preserves_historical_receipts_and_refuses_destructive_rollback(): void
    {
        $migration = require database_path('migrations/2026_12_11_000003_create_commission_receipts_table.php');
        $migration->down();
        $company = Company::create(['name' => 'Legacy']);
        $invoice = $this->invoice($company, 'LEGACY', '2026-01-01', 'deferred', 100);
        $id = DB::table('commission_payouts')->insertGetId([
            'company_id' => $company->id, 'purchase_invoice_id' => $invoice->id, 'amount' => 40,
            'received_date' => '2026-02-01', 'payment_method' => null, 'note' => 'Old receipt',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $migration->up();
        $payout = DB::table('commission_payouts')->where('id', $id)->first();
        $this->assertDatabaseHas('commission_receipts', [
            'id' => $payout->commission_receipt_id, 'company_id' => $company->id, 'amount' => 40, 'note' => 'Old receipt',
        ]);
        $this->assertEquals(60, app(CommissionReportService::class)->forYear($company, 2026)['receivable']);
        $this->expectException(\RuntimeException::class);
        $migration->down();
    }
}
