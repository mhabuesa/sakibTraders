<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseInvoiceProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_details_links_to_its_purchase_invoice(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);

        $this->post(route('invoices.store'), [
            'company_id' => $company->id,
            'invoice_number' => 'INV-PRODUCT-1',
            'invoice_date' => '2026-12-11',
            'commission_rate' => 0,
            'commission_type' => 'instant',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 75]],
        ])->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::where('invoice_number', 'INV-PRODUCT-1')->firstOrFail();
        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('INV-PRODUCT-1')
            ->assertSee('href="'.route('invoices.show', $invoice).'"', false)
            ->assertSee('150.00');
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('INV-PRODUCT-1');
    }

    public function test_flat_and_percentage_commissions_are_saved_with_correct_totals(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $base = [
            'company_id' => $company->id,
            'invoice_date' => '2026-12-11',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 75],
                ['product_id' => $product->id, 'quantity' => 0.5, 'unit_price' => 100],
            ],
        ];
        $cases = [
            ['percentage', 'instant', 12.5, '25.00', '175.00'],
            ['percentage', 'deferred', 12.5, '25.00', '200.00'],
            ['flat', 'instant', 120, '120.00', '80.00'],
            ['flat', 'deferred', 250, '250.00', '200.00'],
        ];
        foreach ($cases as $index => [$basis, $timing, $value, $commission, $net]) {
            $this->post(route('invoices.store'), $base + [
                'invoice_number' => 'COM-'.$index,
                'commission_basis' => $basis,
                'commission_type' => $timing,
                'commission_rate' => $value,
            ])->assertSessionHasNoErrors();
            $invoice = PurchaseInvoice::where('invoice_number', 'COM-'.$index)->firstOrFail();
            $this->assertSame($basis, $invoice->commission_basis);
            $this->assertSame('200.00', $invoice->gross_amount);
            $this->assertSame($commission, $invoice->commission_amount);
            $this->assertSame($net, $invoice->net_payable);
            $this->assertSame($basis === 'flat' ? '0.0000' : '12.5000', $invoice->commission_rate);
            $this->get(route('invoices.show', $invoice))->assertOk()
                ->assertSee($basis === 'flat' ? '(নির্দিষ্ট অঙ্ক)' : '12.5%');
        }

        $invalid = $base + ['invoice_number' => 'INVALID', 'commission_type' => 'instant'];
        $this->post(route('invoices.store'), $invalid + ['commission_basis' => 'flat', 'commission_rate' => '200.01'])
            ->assertSessionHasErrors('commission_rate');
        $this->post(route('invoices.store'), $invalid + ['commission_basis' => 'percentage', 'commission_rate' => '100.0001'])
            ->assertSessionHasErrors('commission_rate');
        $this->post(route('invoices.store'), $invalid + ['commission_basis' => 'flat', 'commission_rate' => '1.001'])
            ->assertSessionHasErrors('commission_rate');
        $this->assertDatabaseMissing('purchase_invoices', ['invoice_number' => 'INVALID']);
    }

    public function test_products_are_paginated_and_filters_are_combined(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Company A']);
        $otherCompany = Company::create(['name' => 'Company B']);
        $group = Group::create(['name' => 'Group A']);
        $otherGroup = Group::create(['name' => 'Group B']);
        for ($i = 1; $i <= 13; $i++) {
            Product::create(['name' => sprintf('Product %02d', $i), 'company_id' => $company->id, 'group_id' => $group->id]);
        }
        Product::create(['name' => 'Other group', 'company_id' => $company->id, 'group_id' => $otherGroup->id, 'image' => 'uploads/products/test.png']);
        Product::create(['name' => 'Product other company', 'company_id' => $otherCompany->id, 'group_id' => $group->id]);
        $deleted = Product::create(['name' => 'Deleted', 'company_id' => $company->id, 'group_id' => $group->id]);
        $deleted->delete();

        $this->getJson(route('invoices.products'))->assertUnprocessable()->assertJsonValidationErrors('company_id');
        $this->getJson(route('invoices.products', ['company_id' => $company->id]))
            ->assertOk()->assertJsonCount(12, 'data')->assertJsonPath('total', 14)
            ->assertJsonPath('data.0.name', 'Other group')
            ->assertJsonPath('data.0.image_url', asset('uploads/products/test.png'));
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'page' => 2]))
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.name', 'Product 13')
            ->assertJsonPath('data.1.image_url', null);
        $this->getJson(route('invoices.products', ['company_id' => $company->id]))
            ->assertJsonPath('total', 14);
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'group_id' => $otherGroup->id]))
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.name', 'Other group');
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'group_id' => $group->id, 'page' => 2]))
            ->assertJsonPath('total', 13)->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Product 13');
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'search' => 'Product']))
            ->assertJsonPath('total', 13)->assertJsonCount(12, 'data');
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'group_id' => $otherGroup->id, 'search' => 'Product']))
            ->assertJsonPath('total', 0);
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'group_id' => $group->id, 'search' => '0']))
            ->assertJsonPath('total', 10);
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'search' => '%']))
            ->assertJsonPath('total', 0);
        $otherCompany->delete();
        $this->getJson(route('invoices.products', ['company_id' => $otherCompany->id]))
            ->assertJsonPath('total', 0);
        $this->getJson(route('invoices.products', ['company_id' => $company->id, 'page' => 0]))->assertUnprocessable();
    }

    public function test_invoice_cart_can_be_restored_and_saved(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Cart product', 'company_id' => $company->id, 'group_id' => $group->id]);
        $item = ['product_id' => $product->id, 'quantity' => '2', 'unit_price' => '25'];

        $this->withSession(['_old_input' => [
            'company_id' => $company->id,
            'items' => [$item],
            'initial_paid_amount' => '15',
            'initial_payment_date' => '2026-12-10',
            'initial_payment_method' => 'Bank',
        ]])->get(route('invoices.create'))->assertOk()
            ->assertSee('Cart product')->assertSee('"quantity":"2"', false)
            ->assertSeeInOrder(['কোম্পানিকে মোট দিতে হবে', 'এখন টাকা দিলে লিখুন', 'এখন কত টাকা দিয়েছেন', 'টাকা দেওয়ার তারিখ', 'কীভাবে দিয়েছেন', 'বিল সংরক্ষণ করুন'])
            ->assertSee('value="15"', false)->assertSee('value="2026-12-10"', false)
            ->assertSee('<option value="Bank" selected>ব্যাংক</option>', false);

        $this->post(route('invoices.store'), [
            'company_id' => $company->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => '2026-12-11',
            'commission_rate' => 0,
            'commission_type' => 'instant',
            'initial_paid_amount' => 10,
            'initial_payment_date' => '2026-12-11',
            'initial_payment_method' => null,
            'items' => [$item],
        ])->assertSessionHasErrors('initial_payment_method');

        $this->post(route('invoices.store'), [
            'company_id' => $company->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => '2026-12-11',
            'commission_rate' => 0,
            'commission_type' => 'instant',
            'initial_paid_amount' => null,
            'initial_payment_date' => '2026-12-11',
            'initial_payment_method' => null,
            'items' => [$item],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('purchase_invoices', ['invoice_number' => 'INV-001', 'company_id' => $company->id]);
        $this->assertDatabaseHas('purchase_invoice_items', ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 25]);
    }
}
