<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            && Schema::hasColumn('paymongo_payments', 'reference_number')) {
            DB::statement('ALTER TABLE paymongo_payments MODIFY reference_number VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            && Schema::hasColumn('paymongo_payments', 'reference_number')) {
            DB::statement('ALTER TABLE paymongo_payments MODIFY reference_number VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL');
        }
    }
};
