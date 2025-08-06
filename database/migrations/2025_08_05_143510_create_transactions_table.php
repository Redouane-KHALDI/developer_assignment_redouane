<?php

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('last4', 4);
            $table->enum('currency', Currency::values());
            $table->decimal('amount', 10, 2);
            $table->enum('type', TransactionType::values());
            $table->enum('status', TransactionStatus::values());
            $table->timestamp('transaction_date');
            $table->timestamps();

            $table->index(['customer_id', 'transaction_date']);
            $table->index(['type', 'status']);
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
