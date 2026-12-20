<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_cannot_delete_or_permanently_delete_records(): void
    {
        $company = Company::create(['name' => 'Company']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id]);
        $invoice = PurchaseInvoice::create([
            'company_id' => $company->id, 'invoice_number' => 'INV-1', 'invoice_date' => '2026-01-01',
            'commission_rate' => 0, 'commission_type' => 'deferred', 'gross_amount' => 100,
            'commission_amount' => 0, 'net_payable' => 100, 'paid_amount' => 0, 'due_amount' => 100, 'status' => 'unpaid',
        ]);
        $this->actingAs(User::factory()->create());

        foreach ([
            route('companies.destroy', $company), route('products.destroy', $product), route('invoices.destroy', $invoice),
        ] as $url) {
            $this->delete($url)->assertForbidden();
        }
        $this->assertNotSoftDeleted($company);
        $this->assertNotSoftDeleted($product);
        $this->assertNotSoftDeleted($invoice);

        $this->get(route('companies.index'))->assertOk()->assertDontSee(route('companies.destroy', $company));
        $this->get(route('products.index'))->assertOk()->assertDontSee('btn btn-sm btn-alt-danger delete-product', false);
        $this->get(route('invoices.index'))->assertOk()->assertDontSee('action="'.route('invoices.destroy', $invoice).'"', false);

        $company->delete();
        $product->delete();
        $invoice->delete();
        foreach ([
            route('companies.forceDelete', $company->id), route('products.forceDelete', $product->id), route('invoices.forceDelete', $invoice->id),
        ] as $url) {
            $this->delete($url)->assertForbidden();
        }
        $this->get(route('companies.trashed'))->assertOk()->assertDontSee(route('companies.forceDelete', $company->id));
        $this->get(route('products.trashed'))->assertOk()->assertDontSee('btn btn-sm btn-alt-danger force-delete-product', false);
        $this->get(route('invoices.trashed'))->assertOk()->assertDontSee(route('invoices.forceDelete', $invoice->id));
        $this->assertSoftDeleted($company);
        $this->assertSoftDeleted($product);
        $this->assertSoftDeleted($invoice);
        $this->get('/groups')->assertNotFound();
    }

    public function test_admin_sees_users_sidebar_and_can_delete_products(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Company']);
        $product = Product::create(['name' => 'Product', 'company_id' => $company->id]);
        $this->withSession(['locale' => 'bn'])->get(route('dashboard'))->assertOk()
            ->assertSee('>ইউজার</span>', false)->assertSee(route('users.index'));
        $this->withSession(['locale' => 'en'])->get(route('dashboard'))->assertOk()
            ->assertSee('>Users</span>', false)->assertSee(route('users.index'));
        $this->get(route('products.index'))->assertSee('btn btn-sm btn-alt-danger delete-product', false);
        $this->delete(route('products.destroy', $product))->assertRedirect();
        $this->assertSoftDeleted($product);
        $this->delete(route('products.forceDelete', $product->id))->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->get('/groups')->assertNotFound();
    }

    public function test_regular_user_cannot_remove_saved_invoice_lines_but_can_edit_them(): void
    {
        $this->actingAs(User::factory()->create());
        $company = Company::create(['name' => 'Company']);
        $first = Product::create(['name' => 'First', 'company_id' => $company->id]);
        $second = Product::create(['name' => 'Second', 'company_id' => $company->id]);
        $data = [
            'company_id' => $company->id, 'invoice_number' => 'ITEMS-1',
            'invoice_date' => '2026-01-01', 'commission_basis' => 'percentage',
            'commission_rate' => 0, 'commission_type' => 'deferred',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 1, 'unit_price' => 100],
                ['product_id' => $second->id, 'quantity' => 1, 'unit_price' => 50],
            ],
        ];
        $this->post(route('invoices.store'), $data)->assertSessionHasNoErrors();
        $invoice = PurchaseInvoice::where('invoice_number', 'ITEMS-1')->firstOrFail();
        $this->get(route('invoices.edit', $invoice))->assertOk()->assertSee('const canRemoveSavedItems = false;', false);
        $this->from(route('invoices.edit', $invoice))
            ->put(route('invoices.update', $invoice), array_replace($data, ['items' => [$data['items'][0]]]))
            ->assertSessionHasErrors('items');
        $this->assertCount(2, $invoice->fresh()->items);
        $data['items'][0]['unit_price'] = 120;
        $this->put(route('invoices.update', $invoice), $data)->assertSessionHasNoErrors();
        $this->assertSame('170.00', $invoice->fresh()->gross_amount);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('invoices.update', $invoice), array_replace($data, ['items' => [$data['items'][0]]]))
            ->assertSessionHasNoErrors();
        $this->assertCount(1, $invoice->fresh()->items);
    }
}
