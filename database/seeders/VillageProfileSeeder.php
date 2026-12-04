<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\Lingkungan;
use App\Models\Official;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VillageProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Membersihkan dan membuat data Perangkat Kelurahan dan Kelembagaan...');

        // 1. Data Lingkungan (Dikosongkan agar wilayah diisi manual/riil oleh kelurahan)
        Lingkungan::query()->delete();

        // 2. Data Perangkat Kelurahan (Hanya Lurah)
        Official::withTrashed()->forceDelete();
        Official::create([
            'name' => 'Andi Syamsuddin, S.STP',
            'position' => 'Lurah',
            'level' => 1,
            'order' => 1,
        ]);

        // 3. Data Kelembagaan Kelurahan
        $institutions = [
            [
                'name' => 'Lembaga Pemberdayaan Masyarakat Kelurahan (LPMK)',
                'description' => '<p>LPMK adalah lembaga kemasyarakatan yang bertugas membantu Lurah dalam menyerap aspirasi masyarakat terkait perencanaan dan pelaksanaan pembangunan, serta menggerakkan swadaya gotong royong masyarakat.</p>',
                'management' => [
                    ['position' => 'Ketua', 'name' => 'Ambo Tang'],
                    ['position' => 'Wakil Ketua', 'name' => 'Sudirman'],
                    ['position' => 'Sekretaris', 'name' => 'Hasbullah'],
                ],
            ],
            [
                'name' => 'Pemberdayaan Kesejahteraan Keluarga (PKK)',
                'description' => '<p>PKK merupakan gerakan nasional dalam pembangunan masyarakat yang tumbuh dari bawah, yang pengelolaannya dari, oleh, dan untuk masyarakat menuju terwujudnya keluarga yang beriman, bertaqwa, berakhlak mulia dan berbudi luhur.</p>',
                'management' => [
                    ['position' => 'Ketua', 'name' => 'Hj. Rosdiana'],
                    ['position' => 'Wakil Ketua', 'name' => 'Hj. Murniati'],
                    ['position' => 'Sekretaris', 'name' => 'Nurmila'],
                ],
            ],
            [
                'name' => 'Karang Taruna',
                'description' => '<p>Karang Taruna adalah wadah pengembangan generasi muda non-partisan yang tumbuh atas dasar kesadaran dan rasa tanggung jawab sosial dari, oleh, dan untuk masyarakat khususnya generasi muda di wilayah desa.</p>',
                'management' => [
                    ['position' => 'Ketua', 'name' => 'Asriadi'],
                    ['position' => 'Wakil Ketua', 'name' => 'Firman'],
                    ['position' => 'Sekretaris', 'name' => 'Reza'],
                ],
            ],
        ];

        foreach ($institutions as $inst) {
            $inst['slug'] = Str::slug($inst['name']);
            Institution::updateOrCreate(['name' => $inst['name']], $inst);
        }

        $this->command->info('Berhasil membuat data Profil Desa (Kepala Desa dan Lembaga).');
    }
}
