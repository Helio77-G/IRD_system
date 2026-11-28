<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndStaffSeeder::class,
            LuxuryRoomSeeder::class,
            LuxuryMenuSeeder::class,
        ]);
    }
}
