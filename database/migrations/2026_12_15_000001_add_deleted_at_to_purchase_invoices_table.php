<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        if (DB::table('purchase_invoices')->whereNotNull('deleted_at')->exists()) {
            throw new RuntimeException('Cannot roll back invoice trash while deleted invoices exist.');
        }

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
