<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductGroupingRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_removes_legacy_group_data_without_removing_products(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->constrained('groups');
        });

        $company = Company::create(['name' => 'Company']);
        $groupId = DB::table('groups')->insertGetId(['name' => 'Legacy']);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Product',
            'company_id' => $company->id,
            'group_id' => $groupId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_20_000001_remove_product_grouping.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('groups'));
        $this->assertFalse(Schema::hasColumn('products', 'group_id'));
        $this->assertSame('Product', Product::findOrFail($productId)->name);
    }
}
