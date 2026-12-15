<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('dealers');
    }

    public function down(): void
    {
        throw new RuntimeException('Dealer data was permanently deleted and cannot be restored by rollback.');
    }
};
