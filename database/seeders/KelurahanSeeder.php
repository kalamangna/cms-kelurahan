<?php

namespace Database\Seeders;

use App\Models\Kelurahan;
use Illuminate\Database\Seeder;

class KelurahanSeeder extends Seeder
{
    /**
     * Seed 13 kelurahan resmi di Kabupaten Sinjai beserta unit_id SIMPEG kecamatan induknya.
     */
    public function run(): void
    {
        $kelurahans = [
            // Kecamatan Sinjai Utara (730733)
            ['name' => 'Alehanuae', 'slug' => 'alehanuae', 'district_name' => 'Sinjai Utara', 'domain' => 'alehanuae.sinjaikab.go.id', 'simpeg_unit_id' => '730733', 'simpeg_keyword' => 'Alehanuae'],
            ['name' => 'Balangnipa', 'slug' => 'balangnipa', 'district_name' => 'Sinjai Utara', 'domain' => 'balangnipa.sinjaikab.go.id', 'simpeg_unit_id' => '730733', 'simpeg_keyword' => 'Balangnipa'],
            ['name' => 'Biringere', 'slug' => 'biringere', 'district_name' => 'Sinjai Utara', 'domain' => 'biringere.sinjaikab.go.id', 'simpeg_unit_id' => '730733', 'simpeg_keyword' => 'Biringere'],
            ['name' => 'Bongki', 'slug' => 'bongki', 'district_name' => 'Sinjai Utara', 'domain' => 'bongki.sinjaikab.go.id', 'simpeg_unit_id' => '730733', 'simpeg_keyword' => 'Bongki'],
            ['name' => 'Lamatti Rilau', 'slug' => 'lamatti-rilau', 'district_name' => 'Sinjai Utara', 'domain' => 'lamattirilau.sinjaikab.go.id', 'simpeg_unit_id' => '730733', 'simpeg_keyword' => 'Lamatti Rilau'],
            ['name' => 'Lappa', 'slug' => 'lappa', 'district_name' => 'Sinjai Utara', 'domain' => 'lappa.sinjaikab.go.id', 'simpeg_unit_id' => '730733', 'simpeg_keyword' => 'Lappa'],

            // Kecamatan Sinjai Barat (730737)
            ['name' => 'Balakia', 'slug' => 'balakia', 'district_name' => 'Sinjai Barat', 'domain' => 'balakia.sinjaikab.go.id', 'simpeg_unit_id' => '730737', 'simpeg_keyword' => 'Balakia'],
            ['name' => 'Tassililu', 'slug' => 'tassililu', 'district_name' => 'Sinjai Barat', 'domain' => 'tassililu.sinjaikab.go.id', 'simpeg_unit_id' => '730737', 'simpeg_keyword' => 'Tassililu'],

            // Kecamatan Sinjai Selatan (730736)
            ['name' => 'Sangiasseri', 'slug' => 'sangiasseri', 'district_name' => 'Sinjai Selatan', 'domain' => 'sangiasseri.sinjaikab.go.id', 'simpeg_unit_id' => '730736', 'simpeg_keyword' => 'Sangiasseri'],

            // Kecamatan Sinjai Timur (730734)
            ['name' => 'Samataring', 'slug' => 'samataring', 'district_name' => 'Sinjai Timur', 'domain' => 'samataring.sinjaikab.go.id', 'simpeg_unit_id' => '730734', 'simpeg_keyword' => 'Samataring'],

            // Kecamatan Sinjai Tengah (730735)
            ['name' => 'Samaenre', 'slug' => 'samaenre', 'district_name' => 'Sinjai Tengah', 'domain' => 'samaenre.sinjaikab.go.id', 'simpeg_unit_id' => '730735', 'simpeg_keyword' => 'Samaenre'],

            // Kecamatan Sinjai Borong (730738)
            ['name' => 'Pasir Putih', 'slug' => 'pasir-putih', 'district_name' => 'Sinjai Borong', 'domain' => 'pasirputih.sinjaikab.go.id', 'simpeg_unit_id' => '730738', 'simpeg_keyword' => 'Pasir Putih'],

            // Kecamatan Tellu Limpoe (730739)
            ['name' => 'Mannanti', 'slug' => 'mannanti', 'district_name' => 'Tellu Limpoe', 'domain' => 'mannanti.sinjaikab.go.id', 'simpeg_unit_id' => '730739', 'simpeg_keyword' => 'Mannanti'],
        ];

        foreach ($kelurahans as $item) {
            Kelurahan::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'district_name' => $item['district_name'],
                    'domain' => $item['domain'],
                    'simpeg_unit_id' => $item['simpeg_unit_id'],
                    'simpeg_keyword' => $item['simpeg_keyword'],
                    'is_active' => true,
                    'deleted_at' => null,
                ]
            );
        }
    }
}
