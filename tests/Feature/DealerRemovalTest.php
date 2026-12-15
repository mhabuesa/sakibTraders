<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DealerRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_removes_existing_dealer_data_without_affecting_companies(): void
    {
        $this->assertFalse(Schema::hasTable('dealers'));
        $legacy = require database_path('migrations/2026_10_20_054446_create_dealers_table.php');
        $legacy->up();
        DB::table('dealers')->insert(['name' => 'Test dealer', 'phone' => '123']);
        $company = Company::create(['name' => 'Company']);

        $migration = require database_path('migrations/2026_12_16_000001_remove_dealers_table.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('dealers'));
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Company']);
        $this->expectException(\RuntimeException::class);
        $migration->down();
    }
}
