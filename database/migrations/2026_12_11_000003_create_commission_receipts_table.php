<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('received_date');
            $table->string('payment_method', 40)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'received_date']);
        });

        Schema::table('commission_payouts', function (Blueprint $table) {
            $table->foreignId('commission_receipt_id')->nullable()->constrained()->restrictOnDelete();
        });

        DB::table('commission_payouts')->orderBy('id')->chunkById(500, function ($payouts) {
            foreach ($payouts as $payout) {
                $id = DB::table('commission_receipts')->insertGetId([
                    'company_id' => $payout->company_id,
                    'amount' => $payout->amount,
                    'received_date' => $payout->received_date,
                    'payment_method' => $payout->payment_method,
                    'note' => $payout->note,
                    'created_at' => $payout->created_at,
                    'updated_at' => $payout->updated_at,
                ]);
                DB::table('commission_payouts')->where('id', $payout->id)->update(['commission_receipt_id' => $id]);
            }
        });
    }

    public function down(): void
    {
        if (DB::table('commission_receipts')->exists()) {
            throw new RuntimeException('Cannot roll back commission receipts while receipt records exist.');
        }

        Schema::table('commission_payouts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('commission_receipt_id');
        });
        Schema::dropIfExists('commission_receipts');
    }
};
