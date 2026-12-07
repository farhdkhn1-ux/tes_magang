<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coa_categories', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->dropUnique(['name']);
            $table->unique(['user_id', 'name']);
        });

        Schema::table('coas', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->dropUnique(['code']);
            $table->unique(['user_id', 'code']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->index(['user_id', 'transaction_date', 'coa_id'], 'transactions_user_date_coa_idx');
        });

        // Assign existing seeded records to the seeded admin (or first user).
        $ownerId = DB::table('users')->where('email', 'admin@example.com')->value('id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($ownerId) {
            DB::table('coa_categories')->whereNull('user_id')->update(['user_id' => $ownerId]);
            DB::table('coas')->whereNull('user_id')->update(['user_id' => $ownerId]);
            DB::table('transactions')->whereNull('user_id')->update(['user_id' => $ownerId]);
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_user_date_coa_idx');
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('coas', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'code']);
            $table->dropConstrainedForeignId('user_id');
            $table->unique('code');
        });

        Schema::table('coa_categories', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'name']);
            $table->dropConstrainedForeignId('user_id');
            $table->unique('name');
        });
    }
};
