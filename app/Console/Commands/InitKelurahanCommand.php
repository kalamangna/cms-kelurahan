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

    protected $description = 'Menyiapkan pengaturan dasar, kategori berita, dan 18 layanan standar untuk kelurahan';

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

        $spatialBySlug = $this->loadSpatialBySlug();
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
                    'primary_color' => '#3b82f6',
                    'tte_village_code' => $defaultCode,
                    'tte_letter_number_format' => LetterNumberService::DEFAULT_FORMAT,
                ];

                if ($spatial = $spatialBySlug[$kelurahan->slug] ?? null) {
                    $spatialDefaults = [
                        'village_area' => $spatial['area_km2'] ?? null,
                        'village_postal_code' => $spatial['postal_code'] ?? null,
                        'village_latitude' => ($spatial['latitude'] ?? null) !== null ? (string) $spatial['latitude'] : null,
                        'village_longitude' => ($spatial['longitude'] ?? null) !== null ? (string) $spatial['longitude'] : null,
                        'village_geojson' => is_array($spatial['geojson'] ?? null)
                            ? json_encode($spatial['geojson'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                            : null,
                    ];

                    foreach ($spatialDefaults as $key => $value) {
                        if ($value !== null && $value !== '') {
                            $settings[$key] = $value;
                        }
                    }
                }

                foreach ($settings as $key => $value) {
                    $existing = Setting::where('kelurahan_id', $kelurahan->id)
                        ->where('key', $key)
                        ->first();

                    if ($existing === null) {
                        Setting::create([
                            'kelurahan_id' => $kelurahan->id,
                            'key' => $key,
                            'value' => $value,
                        ]);

                        continue;
                    }

                    if (trim((string) $existing->value) === '') {
                        $existing->update(['value' => $value]);
                    }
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

    /**
     * @return array<string, array{latitude?: float|int|null, longitude?: float|int|null, area_km2?: ?string, postal_code?: ?string, geojson?: mixed}>
     */
    private function loadSpatialBySlug(): array
    {
        $path = database_path('data/spatial.json');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $bySlug = [];

        foreach ($decoded['kelurahan'] ?? [] as $item) {
            if (is_string($item['slug'] ?? null)) {
                $bySlug[$item['slug']] = $item;
            }
        }

        return $bySlug;
    }
}
