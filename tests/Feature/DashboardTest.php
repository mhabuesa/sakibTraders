<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_as_of_today_balances_including_deleted_companies(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1)->startOfDay());
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Historical company']);
        Company::create(['name' => 'Active company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $base = [
            'company_id' => $company->id,
            'commission_basis' => 'percentage',
            'commission_rate' => 10,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100]],
        ];
        $this->post(route('invoices.store'), $base + [
            'invoice_number' => 'INSTANT', 'invoice_date' => '2026-01-01', 'commission_type' => 'instant',
            'initial_paid_amount' => 20, 'initial_payment_date' => '2026-01-02', 'initial_payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $base['items'][0]['unit_price'] = 200;
        $this->post(route('invoices.store'), $base + [
            'invoice_number' => 'DEFERRED', 'invoice_date' => '2026-02-01', 'commission_type' => 'deferred',
        ])->assertSessionHasNoErrors();
        $this->post(route('invoices.store'), $base + [
            'invoice_number' => 'FUTURE', 'invoice_date' => '2026-04-01', 'commission_type' => 'deferred',
        ])->assertSessionHasNoErrors();
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 100, 'payment_date' => '2026-02-10', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $this->post(route('company-payments.store'), [
            'company_id' => $company->id, 'amount' => 30, 'payment_date' => '2026-04-02', 'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => 5, 'received_date' => '2026-02-10',
        ])->assertSessionHasNoErrors();
        $this->post(route('commission-receipts.store'), [
            'company_id' => $company->id, 'amount' => 7, 'received_date' => '2026-04-02',
        ])->assertSessionHasNoErrors();
        $company->delete();

        $this->withSession(['locale' => 'en'])->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals == [
                'purchases' => 300, 'paid' => 120, 'due' => 170,
                'commission_earned' => 30, 'commission_received' => 15, 'commission_due' => 15,
            ])
            ->assertViewHas('counts', fn ($counts) => $counts['companies'] === 1 && $counts['products'] === 1)
            ->assertViewHas('recentInvoices', fn ($invoices) => $invoices->pluck('invoice_number')->all() === ['DEFERRED', 'INSTANT'])
            ->assertSee('Historical company')->assertSee('170.00')
            ->assertSee(route('company-reports.index', ['company_id' => $company->id, 'from' => '1000-01-01', 'to' => '2026-03-01']))
            ->assertDontSee('FUTURE');
        $this->get(route('company-reports.index', [
            'company_id' => $company->id, 'from' => '1000-01-01', 'to' => '2026-03-01',
        ]))->assertOk()->assertSee('300.00')->assertSee('170.00')->assertSee('15.00');
    }

    public function test_empty_dashboard_has_clear_next_steps(): void
    {
        $this->actingAs(User::factory()->create());

        $this->withSession(['locale' => 'en'])->get(route('dashboard'))->assertOk()
            ->assertSee('No amounts are owed to companies.')
            ->assertSee('No purchase invoices found.')
            ->assertDontSee('Dealers')
            ->assertViewHas('counts', fn ($counts) => ! array_key_exists('dealers', $counts))
            ->assertSee(route('invoices.create'), false)
            ->assertSee(route('company-payments.index'), false)
            ->assertSee(route('commission-receipts.index'), false);
    }

    public function test_dealer_routes_are_no_longer_available(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dealers')->assertNotFound();
        $this->post('/dealers/store', [])->assertNotFound();
    }

    public function test_due_companies_are_ranked_and_limited_to_five(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1)->startOfDay());
        $this->actingAs(User::factory()->create());

        foreach ([10, 30, 20, 60, 50, 40, 0] as $amount) {
            $company = Company::create(['name' => 'Company '.$amount]);
            PurchaseInvoice::create([
                'company_id' => $company->id, 'invoice_number' => 'INV-'.$amount,
                'invoice_date' => '2026-01-01', 'commission_rate' => 0,
                'commission_type' => 'instant', 'gross_amount' => $amount,
                'commission_amount' => 0, 'net_payable' => $amount,
                'paid_amount' => 0, 'due_amount' => $amount,
                'status' => $amount ? 'unpaid' : 'paid',
            ]);
        }

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('dueCompanies', fn ($rows) => $rows->pluck('due')->values()->all() === [60.0, 50.0, 40.0, 30.0, 20.0]);
    }

    public function test_welcome_dashboard_link_remains_available_in_both_languages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->withSession(['store_locale' => 'bn'])->get('/')->assertOk()->assertSee('ড্যাশবোর্ড');
        $this->withSession(['store_locale' => 'en'])->get('/')->assertOk()->assertSee('Dashboard');
    }
}
