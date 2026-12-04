<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Kelurahan;
use App\Models\Setting;
use App\Services\LetterNumberService;
use App\Services\ServiceStandardizationService;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class InitKelurahanCommand extends Command
{
    protected $signature = 'kelurahan:init
        {slug? : Slug kelurahan tertentu yang akan diinisialisasi}
        {--all : Inisialisasi seluruh kelurahan aktif}';

    protected $description = 'Menyiapkan pengaturan dasar, kategori berita, dan 16 layanan standar untuk kelurahan';

    public function handle(
        TenantContext $tenantContext,
        ServiceStandardizationService $serviceStandardizer,
    ): int {
        $slug = trim((string) $this->argument('slug'));
        $initAll = (bool) $this->option('all');

        if ($slug === '' && ! $initAll) {
            $this->error('Tentukan slug kelurahan atau gunakan opsi --all.');

            return self::FAILURE;
        }

        $targets = $initAll
            ? Kelurahan::query()->where('is_active', true)->orderBy('name')->get()
            : Kelurahan::query()->where('slug', $slug)->get();

        if ($targets->isEmpty()) {
            $this->error($slug !== ''
                ? "Kelurahan dengan slug '{$slug}' tidak ditemukan."
                : 'Tidak ada kelurahan aktif yang ditemukan.');

            return self::FAILURE;
        }

        $previousTenant = $tenantContext->get();

        try {
            foreach ($targets as $kelurahan) {
                $tenantContext->set($kelurahan);

                $defaultCode = $kelurahan->code
                    ?: strtoupper(substr((string) preg_replace('/[^a-zA-Z]/', '', $kelurahan->slug), 0, 3));

                $settings = [
                    'village_name' => $kelurahan->name,
                    'district_name' => $kelurahan->district_name,
                    'regency_name' => 'Kabupaten Sinjai',
                    'province_name' => 'Sulawesi Selatan',
                    'village_area_unit' => 'Hektar',
                    'primary_color' => '#10b981',
                    'enable_a11y_widget' => '1',
                    'a11y_widget_position' => 'bottom-left',
                    'tte_village_code' => $defaultCode,
                    'tte_letter_number_format' => LetterNumberService::DEFAULT_FORMAT,
                ];

                foreach ($settings as $key => $value) {
                    Setting::firstOrCreate(
                        ['kelurahan_id' => $kelurahan->id, 'key' => $key],
                        ['value' => $value]
                    );
                }

                foreach (['Berita Utama', 'Program Kelurahan'] as $catName) {
                    Category::withTrashed()->firstOrCreate(
                        ['kelurahan_id' => $kelurahan->id, 'slug' => Str::slug($catName)],
                        ['name' => $catName]
                    );
                }

                $serviceSummary = $serviceStandardizer->standardize();

                $this->info(sprintf(
                    '[%s] Siap — Layanan ditambahkan: %d, diperbarui: %d.',
                    $kelurahan->slug,
                    $serviceSummary['created'],
                    $serviceSummary['updated'],
                ));
            }
        } finally {
            $tenantContext->set($previousTenant);
        }

        return self::SUCCESS;
    }
}
