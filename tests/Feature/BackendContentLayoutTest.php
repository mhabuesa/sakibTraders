<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendContentLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_backend_pages_do_not_add_an_extra_content_wrapper(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            'dashboard',
            'guide',
            'companies.index',
            'companies.create',
            'companies.trashed',
            'groups.index',
            'groups.create',
            'groups.trashed',
            'products.index',
            'products.create',
            'products.trashed',
            'dealers.index',
            'dealers.create',
            'dealers.trashed',
            'invoices.index',
            'invoices.create',
            'company-payments.index',
            'company-reports.index',
            'commission-receipts.index',
            'commission-reports.index',
        ] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('<div class="content mt-4">', false)
                ->assertDontSee('<div class="content">', false);
        }
    }
}
