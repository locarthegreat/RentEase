<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transaction_log')
            || ! Schema::hasTable('advance_payments')
            || Schema::hasColumn('transaction_log', 'advance_payment_id')) {
            return;
        }

        Schema::table('transaction_log', function (Blueprint $table): void {
            $table->integer('advance_payment_id')->nullable()->after('billing_id');
            $table->foreign('advance_payment_id', 'transaction_log_advance_payment_id_fk')
                ->references('advance_payment_id')
                ->on('advance_payments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transaction_log') || ! Schema::hasColumn('transaction_log', 'advance_payment_id')) {
            return;
        }

        $foreignKeyExists = collect(Schema::getForeignKeys('transaction_log'))
            ->contains(fn (array $foreignKey): bool => $foreignKey['name'] === 'transaction_log_advance_payment_id_fk');
        if (! $foreignKeyExists) {
            return;
        }

        Schema::table('transaction_log', function (Blueprint $table): void {
            $table->dropForeign('transaction_log_advance_payment_id_fk');
            $table->dropColumn('advance_payment_id');
        });
    }
};
