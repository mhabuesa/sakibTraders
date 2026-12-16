<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyTrashTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajax_actions_return_success_and_update_the_company(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Ajax Company']);
        $headers = ['X-Requested-With' => 'XMLHttpRequest'];

        $this->withSession(['locale' => 'en'])->withHeaders($headers)->delete(route('companies.destroy', $company->id))
            ->assertOk()->assertJson(['success' => true, 'message' => 'Company moved to trash.']);
        $this->assertSoftDeleted($company);

        $this->withHeaders($headers)->put(route('companies.restore', $company->id))
            ->assertOk()->assertJson(['success' => true, 'message' => 'Company restored successfully.']);
        $this->assertNotSoftDeleted($company);

        $company->delete();
        $this->withHeaders($headers)->delete(route('companies.forceDelete', $company->id))
            ->assertOk()->assertJson(['success' => true, 'message' => 'Company permanently deleted.']);
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_ajax_permanent_deletion_reports_linked_records_without_deleting(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Linked Company']);
        $group = Group::create(['name' => 'Group']);
        Product::create(['name' => 'Product', 'group_id' => $group->id, 'company_id' => $company->id]);
        $company->delete();

        $this->withSession(['locale' => 'en'])->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->delete(route('companies.forceDelete', $company->id))
            ->assertStatus(409)->assertJson([
                'success' => false,
                'message' => 'Cannot permanently delete a company with associated products, invoices, or commission payouts.',
            ]);
        $this->assertSoftDeleted($company);
    }

    public function test_company_can_be_trashed_restored_and_permanently_deleted(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Example Company']);

        $this->get(route('companies.index'))->assertOk()->assertSee(route('companies.destroy', $company->id));
        $this->delete(route('companies.destroy', $company->id))->assertRedirect(route('companies.index'));
        $this->assertSoftDeleted($company);
        $this->get(route('companies.index'))->assertDontSee('Example Company');
        $this->get(route('companies.trashed'))->assertOk()->assertSee('Example Company')
            ->assertSee(route('companies.restore', $company->id))
            ->assertSee(route('companies.forceDelete', $company->id));

        $this->put(route('companies.restore', $company->id))->assertRedirect(route('companies.trashed'));
        $this->assertNotSoftDeleted($company);
        $this->put(route('companies.restore', $company->id))->assertNotFound();
        $this->delete(route('companies.forceDelete', $company->id))->assertNotFound();

        $this->delete(route('companies.destroy', $company->id));
        $this->delete(route('companies.forceDelete', $company->id))->assertRedirect(route('companies.trashed'));
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_linked_records_are_preserved_and_prevent_permanent_deletion(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Historical Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'group_id' => $group->id, 'company_id' => $company->id]);
        $invoice = PurchaseInvoice::create([
            'company_id' => $company->id,
            'invoice_number' => 'INV-1',
            'invoice_date' => '2026-01-01',
            'commission_rate' => 10,
            'commission_type' => 'deferred',
            'gross_amount' => 100,
            'commission_amount' => 10,
            'net_payable' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
            'status' => 'unpaid',
        ]);
        $company->delete();
        $product->delete();

        $this->assertSame($company->id, Product::withTrashed()->findOrFail($product->id)->company->id);
        $this->assertSame($company->id, $invoice->fresh()->company->id);
        $this->get(route('commission-reports.index', ['company_id' => $company->id, 'year' => 2026]))
            ->assertOk()->assertSee('Historical Company');
        $this->get(route('purchase-invoices.show', $invoice))->assertOk()->assertSee('Historical Company');
        $this->delete(route('companies.forceDelete', $company->id))
            ->assertRedirect(route('companies.trashed'))->assertSessionHas('error');
        $this->assertSoftDeleted($company);
        $this->assertDatabaseHas('purchase_invoices', ['id' => $invoice->id]);
        $product->forceDelete();
        $this->delete(route('companies.forceDelete', $company->id))->assertSessionHas('error');
        $this->assertSoftDeleted($company);
    }

    public function test_a_trashed_product_alone_prevents_permanent_deletion(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Product Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'group_id' => $group->id, 'company_id' => $company->id]);
        $product->delete();
        $company->delete();

        $this->delete(route('companies.forceDelete', $company->id))->assertSessionHas('error');
        $this->assertSoftDeleted($company);
    }

    public function test_deleted_company_cannot_be_used_for_new_products_or_invoices(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $company = Company::create(['name' => 'Deleted Company']);
        $group = Group::create(['name' => 'Group']);
        $product = Product::create(['name' => 'Product', 'group_id' => $group->id, 'company_id' => $company->id]);
        $company->delete();

        $this->post(route('products.store'), [
            'name' => 'New Product', 'group_id' => $group->id, 'company_id' => $company->id,
        ])->assertSessionHasErrors('company_id');
        $this->post(route('purchase-invoices.store'), [
            'company_id' => $company->id,
            'invoice_number' => 'INV-2',
            'invoice_date' => '2026-01-01',
            'commission_rate' => 10,
            'commission_type' => 'deferred',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100]],
        ])->assertSessionHasErrors('company_id');
        $this->put(route('products.update', $product->id), [
            'name' => 'Updated Product', 'group_id' => $group->id, 'company_id' => $company->id,
        ])->assertOk();

        $otherCompany = Company::create(['name' => 'Other Deleted Company']);
        $otherCompany->delete();
        $this->put(route('products.update', $product->id), [
            'name' => 'Updated Product', 'group_id' => $group->id, 'company_id' => $otherCompany->id,
        ])->assertSessionHasErrors('company_id');
    }
}
