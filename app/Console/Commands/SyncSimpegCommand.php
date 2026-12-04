<?php

namespace App\Console\Commands;

use App\Exceptions\SimpegException;
use App\Models\Kelurahan;
use App\Services\SimpegService;
use Illuminate\Console\Command;

class SyncSimpegCommand extends Command
{
    protected $signature = 'simpeg:sync {--kelurahan= : Slug kelurahan tertentu yang akan disinkronkan}';

    protected $description = 'Sinkronkan struktur pejabat ASN kelurahan dari API SIMPEG';

    public function handle(SimpegService $simpegService): int
    {
        $slug = trim((string) $this->option('kelurahan'));

        if ($slug !== '') {
            $kelurahan = Kelurahan::where('slug', $slug)->first();
            if (! $kelurahan) {
                $this->error("Kelurahan dengan slug '{$slug}' tidak ditemukan.");

                return self::FAILURE;
            }

            try {
                $summary = $simpegService->syncForKelurahan($kelurahan);
                $this->info("Kelurahan {$kelurahan->name}: {$summary['synced']} pegawai disinkronkan, {$summary['deactivated']} dinonaktifkan.");

                return self::SUCCESS;
            } catch (SimpegException $e) {
                $this->error("Gagal menyinkronkan Kelurahan {$kelurahan->name}: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        $results = $simpegService->syncAllKelurahans();
        $hasFailure = false;

        foreach ($results as $kelSlug => $summary) {
            if (isset($summary['error'])) {
                $hasFailure = true;
                $this->warn("{$kelSlug}: {$summary['error']}");
            } else {
                $this->info("{$kelSlug}: {$summary['synced']} disinkronkan, {$summary['deactivated']} dinonaktifkan.");
            }
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
