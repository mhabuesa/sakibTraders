<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Company;
use App\Models\PurchaseInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_choice_is_saved_and_applied_to_navigation_and_invoices(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('invoices.index'))->assertOk()
            ->assertSee('lang="bn"', false)->assertSee('কোম্পানি থেকে পণ্য কেনার বিল');

        $this->from(route('invoices.index'))->post(route('language.update'), ['locale' => 'en'])
            ->assertRedirect(route('invoices.index'))->assertSessionHas('locale', 'en');
        $this->get(route('invoices.index'))->assertOk()
            ->assertSee('lang="en"', false)->assertSee('Purchase invoices from companies')
            ->assertSee('Product management')->assertSee('No purchase invoices found.');

        $this->from(route('invoices.index'))->post(route('language.update'), ['locale' => 'bn'])
            ->assertRedirect(route('invoices.index'))->assertSessionHas('locale', 'bn');
        $this->get(route('invoices.index'))->assertOk()->assertSee('পণ্যের ব্যবস্থাপনা');
    }

    public function test_unsupported_language_does_not_replace_the_saved_preference(): void
    {
        $this->withSession(['locale' => 'en'])->from(route('login'))
            ->post(route('language.update'), ['locale' => 'fr'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('locale')
            ->assertSessionHas('locale', 'en');
    }

    public function test_storefront_and_backend_language_choices_are_independent(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->withSession(['locale' => 'en'])->get(route('home'))
            ->assertOk()->assertSee('lang="bn"', false)
            ->assertSee('action="'.route('store.language.update').'"', false);
        $this->get(route('dashboard'))->assertOk()->assertSee('lang="en"', false)
            ->assertSee('action="'.route('language.update').'"', false);

        $this->from(route('home'))->post(route('store.language.update'), ['locale' => 'en'])
            ->assertRedirect(route('home'))->assertSessionHas('store_locale', 'en')->assertSessionHas('locale', 'en');
        $this->from(route('dashboard'))->post(route('language.update'), ['locale' => 'bn'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('locale', 'bn')->assertSessionHas('store_locale', 'en');

        $this->get(route('store.index'))->assertOk()->assertSee('lang="en"', false);
        $this->get(route('store.inquiry'))->assertOk()->assertSee('lang="en"', false);
        $this->get(route('dashboard'))->assertOk()->assertSee('lang="bn"', false);

        $this->from(route('home'))->post(route('store.language.update'), ['locale' => 'bn'])
            ->assertSessionHas('store_locale', 'bn')->assertSessionHas('locale', 'bn');
        $this->from(route('dashboard'))->post(route('language.update'), ['locale' => 'en'])
            ->assertSessionHas('locale', 'en')->assertSessionHas('store_locale', 'bn');
        $this->get(route('home'))->assertOk()->assertSee('lang="bn"', false);
        $this->get(route('dashboard'))->assertOk()->assertSee('lang="en"', false);
    }

    public function test_invalid_storefront_language_preserves_both_preferences(): void
    {
        $this->withSession(['locale' => 'en', 'store_locale' => 'bn'])->from(route('home'))
            ->post(route('store.language.update'), ['locale' => 'fr'])
            ->assertRedirect(route('home'))->assertSessionHasErrors('locale')
            ->assertSessionHas('locale', 'en')->assertSessionHas('store_locale', 'bn');
    }

    public function test_invoice_status_and_commission_type_use_the_selected_language(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Acme']);
        PurchaseInvoice::create([
            'company_id' => $company->id,
            'invoice_number' => 'INV-1',
            'invoice_date' => '2026-01-01',
            'commission_basis' => 'percentage',
            'commission_rate' => 10,
            'commission_type' => 'deferred',
            'gross_amount' => 100,
            'commission_amount' => 10,
            'net_payable' => 100,
            'paid_amount' => 20,
            'due_amount' => 80,
            'status' => 'partial',
        ]);

        $this->withSession(['locale' => 'en'])->get(route('invoices.index'))->assertOk()
            ->assertSee('Receivable later')->assertSee('Partially paid')->assertSee('Acme');
        $this->withSession(['locale' => 'bn'])->get(route('invoices.index'))->assertOk()
            ->assertSee('পরে পাব')->assertSee('আংশিক পরিশোধিত')->assertSee('Acme');
    }

    public function test_financial_forms_reports_and_validation_follow_the_selected_language(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Acme']);

        $this->withSession(['locale' => 'en'])->get(route('company-payments.index'))
            ->assertOk()->assertSee('Record payment')->assertSee('Payment method')
            ->assertSee('Loading balance...');
        $this->withSession(['locale' => 'en'])->get(route('commission-receipts.index'))
            ->assertOk()->assertSee('Record commission received')->assertSee('Commission receipt history');
        $this->withSession(['locale' => 'en'])->get(route('company-reports.index', ['company_id' => $company->id]))
            ->assertOk()->assertSee('Purchases (selected period)')->assertSee('Amount due to company (through end date)');
        $this->withSession(['locale' => 'en'])->get(route('invoices.create'))
            ->assertOk()->assertSee('New purchase invoice')->assertSee('Commission calculation')
            ->assertSee('Select the invoice company first.');
        $this->withSession(['locale' => 'en'])->post(route('company-payments.store'), [])
            ->assertSessionHasErrors(['company_id' => 'Select a company.']);
        $this->withSession(['locale' => 'bn'])->post(route('company-payments.store'), [])
            ->assertSessionHasErrors(['company_id' => 'কোম্পানি নির্বাচন করুন।']);
        $this->withSession(['locale' => 'bn'])->get(route('groups.create'))
            ->assertOk()->assertSee('নতুন গ্রুপ যোগ করুন')->assertSee('গ্রুপ সংরক্ষণ করুন');
    }

    public function test_ajax_messages_follow_the_selected_language(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Acme']);
        $this->withSession(['locale' => 'bn'])->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->delete(route('companies.destroy', $company))
            ->assertOk()->assertJson(['message' => 'কোম্পানি মুছে ফেলা তালিকায় পাঠানো হয়েছে।']);
        $this->withSession(['locale' => 'en'])->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->put(route('companies.restore', $company))
            ->assertOk()->assertJson(['message' => 'Company restored successfully.']);
    }

    public function test_dashboard_labels_follow_the_selected_language(): void
    {
        $this->actingAs(User::factory()->create());

        $this->withSession(['locale' => 'bn'])->get(route('dashboard'))
            ->assertOk()->assertSee('ড্যাশবোর্ড')->assertSee('কোম্পানিকে প্রদেয় বকেয়া');
        $this->withSession(['locale' => 'en'])->get(route('dashboard'))
            ->assertOk()->assertSee('Dashboard')->assertSee('Amount owed to companies');
    }
}
