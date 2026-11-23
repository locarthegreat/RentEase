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
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE accounts MODIFY profile_image LONGBLOB NULL');
        DB::statement('ALTER TABLE admins MODIFY image LONGBLOB NULL');
        DB::statement('ALTER TABLE tenants MODIFY image LONGBLOB NULL');
        DB::statement('ALTER TABLE complaints MODIFY image LONGBLOB NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE accounts MODIFY profile_image VARCHAR(255) NULL');
        DB::statement('ALTER TABLE admins MODIFY image VARCHAR(255) NULL');
        DB::statement('ALTER TABLE tenants MODIFY image VARCHAR(255) NULL');
        DB::statement('ALTER TABLE complaints MODIFY image VARCHAR(255) NULL');
    }
};
