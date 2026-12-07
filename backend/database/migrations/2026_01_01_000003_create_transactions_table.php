<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->foreignId('coa_id')
                ->constrained('coas')
                ->restrictOnDelete();
            $table->string('description', 255);
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->timestamps();

            $table->index(['transaction_date', 'coa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
