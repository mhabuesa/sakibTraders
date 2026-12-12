<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('payment_date');
            $table->string('payment_method', 40);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'payment_date']);
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->foreignId('company_payment_id')->nullable()->constrained()->restrictOnDelete();
        });

        DB::table('invoice_payments')
            ->join('purchase_invoices', 'purchase_invoices.id', '=', 'invoice_payments.purchase_invoice_id')
            ->select('invoice_payments.*', 'purchase_invoices.company_id')
            ->orderBy('invoice_payments.id')
            ->chunk(500, function ($payments) {
                foreach ($payments as $payment) {
                    $id = DB::table('company_payments')->insertGetId([
                        'company_id' => $payment->company_id,
                        'amount' => $payment->amount,
                        'payment_date' => $payment->payment_date,
                        'payment_method' => $payment->payment_method,
                        'note' => $payment->note,
                        'created_at' => $payment->created_at,
                        'updated_at' => $payment->updated_at,
                    ]);
                    DB::table('invoice_payments')->where('id', $payment->id)->update(['company_payment_id' => $id]);
                }
            });
    }

    public function down(): void
    {
        if (DB::table('company_payments')->exists()) {
            throw new RuntimeException('Cannot roll back company payments while payment records exist.');
        }
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_payment_id');
        });
        Schema::dropIfExists('company_payments');
    }
};
