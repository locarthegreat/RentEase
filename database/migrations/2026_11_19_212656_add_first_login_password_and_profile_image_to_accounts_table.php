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
        if (! Schema::hasTable('accounts')) {
            return;
        }

        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
            $table->string('profile_image')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('accounts', 'must_change_password')) {
            Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn('must_change_password'));
        }

        if (Schema::hasColumn('accounts', 'profile_image')) {
            Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn('profile_image'));
        }
    }
};
