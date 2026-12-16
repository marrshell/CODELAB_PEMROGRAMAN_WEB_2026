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
                'is_available' => true,
                'member_id' => null,
            ],
            [
                'title' => 'Belajar Laravel untuk Pemula',
                'author' => 'Rifaldin',
                'is_available' => true,
                'member_id' => null,
            ],
        ]);
    }
}
