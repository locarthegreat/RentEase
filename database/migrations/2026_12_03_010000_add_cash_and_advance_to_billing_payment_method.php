<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE billings MODIFY payment_method ENUM('cash', 'advance payment', 'cash and advance payment', 'gcash', 'paymaya', 'grab_pay', 'qrph', 'paymongo') NULL DEFAULT NULL");
    }

    public function down(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::table('billings')
            ->where('payment_method', 'cash and advance payment')
            ->update(['payment_method' => 'cash']);

        DB::statement("ALTER TABLE billings MODIFY payment_method ENUM('cash', 'advance payment', 'gcash', 'paymaya', 'grab_pay', 'qrph', 'paymongo') NULL DEFAULT NULL");
    }
};
