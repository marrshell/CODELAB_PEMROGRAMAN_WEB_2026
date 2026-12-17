<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('books')->insert([
            [
                'title' => 'Pemrograman Web Lanjut',
                'author' => 'Tim Dosen UMM',
                'stock' => 5,
                'is_available' => true,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Belajar Laravel untuk Pemula',
                'author' => 'Rifaldin',
                'stock' => 3,
                'is_available' => true,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
