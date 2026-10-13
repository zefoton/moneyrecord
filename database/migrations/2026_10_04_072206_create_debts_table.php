<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        /*
         * debts = piutang (orang utang ke kita, money OUT) & hutang (kita utang
         * ke orang, money IN). Both always move an asset balance:
         *   piutang  -> asset balance -= amount   (uangMUDAHARA di tangan orang)
         *   hutang   -> asset balance += amount   (uang kita pinjam)
         * Payments reverse it: repayment -> asset balance += amount.
         */
        Schema::create('debts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['piutang', 'hutang']);   // piutang = receivable, hutang = payable
            $table->string('name', 100);                    // party name (free text)
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->date('date');                            // date created
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            // Asset used to park/settle this debt
            $table->foreignUuid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->enum('status', ['unpaid', 'partial', 'paid', 'cancelled'])->default('unpaid');
            $table->boolean('reminder_sent')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'type', 'due_date']);
            $table->index(['due_date', 'reminder_sent']);
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('debt_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->string('method', 50)->nullable();   // cash / transfer / etc
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['debt_id', 'payment_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debts');
    }
};
