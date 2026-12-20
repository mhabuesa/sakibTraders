<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_public_pages_show_real_products_and_follow_the_selected_language(): void
    {
        $company = Company::create(['name' => 'Green Company']);
        $product = Product::create(['name' => 'Plant Care', 'company_id' => $company->id]);

        $this->get(route('home'))->assertOk()
            ->assertSee('সাকিব ট্রেডার্স')->assertSee('Plant Care')
            ->assertSee(route('store.show', $product))->assertSee('8801728689080');
        $this->withSession(['store_locale' => 'en'])->get(route('home'))
            ->assertOk()->assertSee('Sakib Traders')->assertSee('Plant Care');
        $this->get(route('store.show', $product))->assertOk()
            ->assertSee('Plant Care')->assertSee('Green Company')
            ->assertSee('Contact us for pack size, active ingredient, price and stock.');
        $this->get(route('store.inquiry'))->assertOk()->assertSee('WhatsApp');
    }

    public function test_search_and_company_filter_exclude_deleted_records(): void
    {
        $company = Company::create(['name' => 'Green Company']);
        $otherCompany = Company::create(['name' => 'Other Company']);
        $product = Product::create(['name' => 'Plant Care', 'company_id' => $company->id]);
        $otherProduct = Product::create(['name' => 'Other Product', 'company_id' => $otherCompany->id]);
        $trashed = Product::create(['name' => 'Deleted Product', 'company_id' => $company->id]);
        $trashed->delete();

        foreach (['Plant Care', 'Green Company'] as $term) {
            $this->get(route('store.index', ['q' => $term]))->assertOk()
                ->assertSee('Plant Care')->assertDontSee('Other Product')->assertDontSee('Deleted Product');
        }
        $this->get(route('store.index', ['company' => $company->id]))
            ->assertOk()->assertSee('Plant Care')->assertDontSee('Other Product');
        $this->get(route('store.index'))->assertOk()
            ->assertDontSee('name="group"', false)->assertSee('Plant Care')->assertSee('Other Product');
        $this->get(route('store.show', $trashed->id))->assertNotFound();

        $company->delete();
        $this->get(route('store.index'))->assertOk()->assertDontSee('Plant Care');
        $this->get(route('store.show', $product))->assertNotFound();

        $this->get(route('store.index'))->assertOk()->assertSee('Other Product');
        $this->get(route('store.show', $otherProduct))->assertOk();
    }

    public function test_footer_hides_login_for_guests_but_keeps_dashboard_for_signed_in_users(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('href="'.route('login').'"', false);

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()->assertSee('href="'.route('dashboard').'"', false);
    }
}
