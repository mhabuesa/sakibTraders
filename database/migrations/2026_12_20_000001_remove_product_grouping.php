<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'group_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('group_id');
            });
        }

        Schema::dropIfExists('groups');
    }

    public function down(): void
    {
        throw new RuntimeException('Product grouping was removed irreversibly because its data was discarded.');
    }
};
