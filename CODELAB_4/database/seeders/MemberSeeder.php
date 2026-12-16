<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MemberSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('members')->insert([
            [
                'name' => 'Alip Presiden Zimbabwe',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
