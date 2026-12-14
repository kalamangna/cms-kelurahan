<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_info_widget_returns_weather_quake_and_prayer_data(): void
    {
        Cache::flush();
        Setting::updateOrCreate(['key' => 'village_name'], ['value' => 'Tompobulu']);
        Setting::updateOrCreate(['key' => 'district_name'], ['value' => 'Bulupoddo']);
        $today = Carbon::now('Asia/Makassar')->format('Y-m-d');

        Http::fake([
            'api.bmkg.go.id/*adm4=73.07.06.2005*' => Http::response([
                'lokasi' => [
                    'desa' => 'Tompobulu',
                    'kecamatan' => 'Bulupoddo',
                ],
                'data' => [
                    [
                        'cuaca' => [
                            [
                                [
                                    'weather_desc' => 'Berawan',
                                    't' => 24,
                                    'hu' => 86,
                                    'ws' => 4.2,
                                    'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/berawan-am.svg',
                                    'local_datetime' => Carbon::now('Asia/Makassar')->format('Y-m-d H:00:00'),
                                ],
                            ],
                        ],
                    ],
                ],
            ]),
            'data.bmkg.go.id/*' => Http::response([
                'Infogempa' => [
                    'gempa' => [
                        'Tanggal' => '14 Des 2026',
                        'Jam' => '10:00:00 WIB',
                        'Magnitude' => '4.8',
                        'Kedalaman' => '10 km',
                        'Wilayah' => '25 km TimurLaut SINJAI-SULSEL',
                        'Potensi' => 'Tidak berpotensi tsunami',
                    ],
                ],
            ]),
            "api.myquran.com/v2/sholat/jadwal/2616/{$today}" => Http::response([
                'status' => true,
                'data' => [
                    'lokasi' => 'KAB. SINJAI',
                    'jadwal' => [
                        'tanggal' => 'Senin, 14/12/2026',
                        'subuh' => '04:18',
                        'dzuhur' => '11:57',
                        'ashar' => '15:23',
                        'maghrib' => '18:09',
                        'isya' => '19:24',
                    ],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/widgets/public-info');

        $response->assertOk()
            ->assertJsonPath('weather.location', 'Tompobulu, Bulupoddo')
            ->assertJsonPath('weather.temp', 24)
            ->assertJsonPath('weather.wind_speed', '4,2')
            ->assertJsonPath('quake.magnitude', '4,8')
            ->assertJsonPath('prayer.location', 'Kabupaten Sinjai')
            ->assertJsonPath('prayer.subuh', '04:18')
            ->assertJsonPath('prayer.isya', '19:24');
    }

    public function test_public_info_widget_handles_external_api_failures_gracefully(): void
    {
        Cache::flush();

        Http::fake([
            '*' => Http::response(null, 503),
        ]);

        $response = $this->getJson('/api/widgets/public-info');

        $response->assertOk()
            ->assertJson([
                'weather' => null,
                'quake' => null,
                'prayer' => null,
            ]);
    }
}
