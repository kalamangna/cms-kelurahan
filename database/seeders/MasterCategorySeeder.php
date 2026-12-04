<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterCategorySeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Menyiapkan kategori berita dasar...');

        $newsCategories = [
            'Berita Utama',
            'Program Kelurahan',
        ];

        foreach ($newsCategories as $name) {
            Category::withTrashed()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }

        $this->command->info('Berhasil menyiapkan kategori berita dasar.');
    }
}
