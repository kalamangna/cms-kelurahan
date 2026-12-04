<?php

namespace Database\Seeders;

use App\Models\Kelurahan;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data inti produksi yang bersih untuk instalasi multi-tenant kelurahan.
     */
    public function run(): void
    {
        // Cegah pengiriman notifikasi Telegram selama proses seeding database
        config(['services.telegram-bot-api.chat_id' => null]);

        $this->call([
            KelurahanSeeder::class,
        ]);

        $defaultKelurahan = Kelurahan::where('slug', 'samaenre')->first()
            ?? Kelurahan::orderBy('id')->first();

        if ($defaultKelurahan) {
            app(TenantContext::class)->set($defaultKelurahan);
        }

        $this->call([
            DefaultDataSeeder::class,
            SettingSeeder::class,
            MasterCategorySeeder::class,
            ServiceSeeder::class,
        ]);
    }
}
