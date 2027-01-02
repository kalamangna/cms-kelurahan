<?php

namespace Database\Seeders;

use App\Models\Kelurahan;
use Illuminate\Database\Seeder;

class KelurahanSeeder extends Seeder
{
    /**
     * Seed 13 kelurahan resmi di Kabupaten Sinjai beserta domain dan unit SIMPEG dari database/data/spatial.json.
     */
    public function run(): void
    {
        $path = database_path('data/spatial.json');
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];

        foreach ($decoded['kelurahan'] ?? [] as $name => $item) {
            if (! is_string($item['slug'] ?? null)) {
                continue;
            }

            Kelurahan::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $name,
                    'district_name' => $item['district'] ?? null,
                    'domain' => $item['domain'] ?? null,
                    'simpeg_unit_id' => $item['simpeg_unit_id'] ?? null,
                    'simpeg_keyword' => $item['simpeg_keyword'] ?? null,
                    'is_active' => true,
                    'deleted_at' => null,
                ]
            );
        }
    }
}
