<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transaction_log_advance_payment_allocations')) {
            Schema::create('transaction_log_advance_payment_allocations', function (Blueprint $table): void {
                $table->integer('t_id');
                $table->integer('advance_payment_id');
                $table->decimal('amount', 10, 2);
                $table->primary(['t_id', 'advance_payment_id']);
            });
        } elseif (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE transaction_log_advance_payment_allocations MODIFY t_id INT NOT NULL');
            DB::statement('ALTER TABLE transaction_log_advance_payment_allocations MODIFY advance_payment_id INT NOT NULL');
        }

        $foreignKeys = collect(Schema::getForeignKeys('transaction_log_advance_payment_allocations'))
            ->pluck('name');

        if (! $foreignKeys->contains('transaction_log_advance_allocations_log_fk')) {
            Schema::table('transaction_log_advance_payment_allocations', function (Blueprint $table): void {
                $table->foreign('t_id', 'transaction_log_advance_allocations_log_fk')
                    ->references('t_id')
                    ->on('transaction_log')
                    ->cascadeOnDelete();
            });
        }

        if (! $foreignKeys->contains('transaction_log_advance_allocations_payment_fk')) {
            Schema::table('transaction_log_advance_payment_allocations', function (Blueprint $table): void {
                $table->foreign('advance_payment_id', 'transaction_log_advance_allocations_payment_fk')
                    ->references('advance_payment_id')
                    ->on('advance_payments')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_log_advance_payment_allocations');
    }
};
