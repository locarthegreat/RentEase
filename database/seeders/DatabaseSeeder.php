<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::table('accounts')->updateOrInsert(
            ['username' => 'owner'],
            [
                'name' => 'Owner',
                'password' => Hash::make('owner123'),
                'role' => 'owner',
            ],
        );
    }
}
