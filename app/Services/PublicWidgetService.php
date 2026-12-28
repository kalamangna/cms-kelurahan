<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PublicWidgetService
{
    private const DEFAULT_ADM4_CODE = '73.07.05.1003';

    private const DEFAULT_PRAYER_CITY_ID = '2616';

    /**
     * Peta statis kode wilayah Kemendagri (adm4) seluruh desa dan kelurahan di Kabupaten Sinjai.
     *
     * @var array<string, string>
     */
    private const SINJAI_ADM4_BY_DISTRICT_VILLAGE = [
        'sinjai barat|tassililu' => '73.07.01.1001',
        'sinjai barat|balakia' => '73.07.01.1002',
        'sinjai barat|gunung perak' => '73.07.01.2003',
        'sinjai barat|arabika' => '73.07.01.2004',
        'sinjai barat|bonto salama' => '73.07.01.2005',
        'sinjai barat|turungan baji' => '73.07.01.2006',
        'sinjai barat|barania' => '73.07.01.2007',
        'sinjai barat|boto lempangan' => '73.07.01.2008',
        'sinjai barat|terasa' => '73.07.01.2009',
        'sinjai selatan|sangiasseri' => '73.07.02.1001',
        'sinjai selatan|sangianseri' => '73.07.02.1001',
        'sinjai selatan|puncak' => '73.07.02.2002',
        'sinjai selatan|songing' => '73.07.02.2003',
        'sinjai selatan|aska' => '73.07.02.2004',
        'sinjai selatan|talle' => '73.07.02.2005',
        'sinjai selatan|palae' => '73.07.02.2006',
        'sinjai selatan|bulu kamase' => '73.07.02.2007',
        'sinjai selatan|palangka' => '73.07.02.2008',
        'sinjai selatan|polewali' => '73.07.02.2009',
        'sinjai selatan|gareccing' => '73.07.02.2010',
        'sinjai selatan|alenangka' => '73.07.02.2011',
        'sinjai timur|samataring' => '73.07.03.1001',
        'sinjai timur|semataring' => '73.07.03.1001',
        'sinjai timur|sanjai' => '73.07.03.2002',
        'sinjai timur|pattalassang' => '73.07.03.2003',
        'sinjai timur|panaikang' => '73.07.03.2004',
        'sinjai timur|saukang' => '73.07.03.2005',
        'sinjai timur|kampala' => '73.07.03.2006',
        'sinjai timur|lasiai' => '73.07.03.2007',
        'sinjai timur|biroro' => '73.07.03.2008',
        'sinjai timur|kaloling' => '73.07.03.2009',
        'sinjai timur|pasimarannu' => '73.07.03.2010',
        'sinjai timur|tongke-tongke' => '73.07.03.2011',
        'sinjai timur|salohe' => '73.07.03.2012',
        'sinjai timur|bongki lengkese' => '73.07.03.2013',
        'sinjai tengah|samaenre' => '73.07.04.1001',
        'sinjai tengah|mattunreng tellue' => '73.07.04.2002',
        'sinjai tengah|kompang' => '73.07.04.2003',
        'sinjai tengah|baru' => '73.07.04.2004',
        'sinjai tengah|pattongko' => '73.07.04.2005',
        'sinjai tengah|saotengnga' => '73.07.04.2006',
        'sinjai tengah|saohiring' => '73.07.04.2007',
        'sinjai tengah|kanrung' => '73.07.04.2008',
        'sinjai tengah|saotanre' => '73.07.04.2009',
        'sinjai tengah|bonto' => '73.07.04.2010',
        'sinjai tengah|gantarang' => '73.07.04.2011',
        'sinjai utara|biringere' => '73.07.05.1001',
        'sinjai utara|lamatti rilau' => '73.07.05.1002',
        'sinjai utara|balangnipa' => '73.07.05.1003',
        'sinjai utara|lappa' => '73.07.05.1004',
        'sinjai utara|bongki' => '73.07.05.1005',
        'sinjai utara|alehanuae' => '73.07.05.1006',
        'bulupoddo|lamatti riattang' => '73.07.06.2001',
        'bulupoddo|lamatti riaja' => '73.07.06.2002',
        'bulupoddo|bulu tellue' => '73.07.06.2003',
        'bulupoddo|duampanuae' => '73.07.06.2004',
        'bulupoddo|tompobulu' => '73.07.06.2005',
        'bulupoddo|lamatti riawang' => '73.07.06.2006',
        'bulupoddo|lappacinrana' => '73.07.06.2007',
        'bulupoddo|lappa cinrana' => '73.07.06.2007',
        'sinjai borong|pasir putih' => '73.07.07.1001',
        'sinjai borong|batu belerang' => '73.07.07.2002',
        'sinjai borong|biji nangka' => '73.07.07.2003',
        'sinjai borong|barambang' => '73.07.07.2004',
        'sinjai borong|bonto sinala' => '73.07.07.2005',
        'sinjai borong|kassi buleng' => '73.07.07.2006',
        'sinjai borong|bonto katute' => '73.07.07.2007',
        'sinjai borong|bonto tengnga' => '73.07.07.2008',
        'tellu limpoe|mannanti' => '73.07.08.1001',
        'tellu limpoe|saotengah' => '73.07.08.2002',
        'tellu limpoe|kalobba' => '73.07.08.2003',
        'tellu limpoe|tellu limpoe' => '73.07.08.2004',
        'tellu limpoe|massaile' => '73.07.08.2005',
        'tellu limpoe|lembang lohe' => '73.07.08.2006',
        'tellu limpoe|pattongko' => '73.07.08.2007',
        'tellu limpoe|bua' => '73.07.08.2008',
        'tellu limpoe|suka maju' => '73.07.08.2009',
        'tellu limpoe|era baru' => '73.07.08.2010',
        'tellu limpoe|samaturue' => '73.07.08.2011',
        'pulau sembilan|pulau harapan' => '73.07.09.2001',
        'pulau sembilan|pulau buhung pitue' => '73.07.09.2002',
        'pulau sembilan|pulau padaelo' => '73.07.09.2003',
        'pulau sembilan|pulau persatuan' => '73.07.09.2004',
    ];

    /**
     * Peta statis kode wilayah ibu kota kecamatan di Kabupaten Sinjai.
     *
     * @var array<string, string>
     */
    private const SINJAI_ADM4_BY_DISTRICT_CAPITAL = [
        'sinjai barat' => '73.07.01.1001',
        'sinjai selatan' => '73.07.02.1001',
        'sinjai timur' => '73.07.03.1001',
        'sinjai tengah' => '73.07.04.1001',
        'sinjai utara' => '73.07.05.1003',
        'bulupoddo' => '73.07.06.2001',
        'sinjai borong' => '73.07.07.1001',
        'tellu limpoe' => '73.07.08.1001',
        'pulau sembilan' => '73.07.09.2001',
    ];

    /**
     * Tentukan kode wilayah BMKG (adm4) secara statis dari nama desa dan kecamatan.
     */
    public function resolveAdm4Code(?string $villageName = null, ?string $districtName = null): string
    {
        $village = mb_strtolower(trim((string) $villageName));
        $district = mb_strtolower(trim((string) $districtName));
        $village = preg_replace('/^(desa|kelurahan)\s+/i', '', $village) ?? $village;
        $district = preg_replace('/^kecamatan\s+/i', '', $district) ?? $district;
        $district = str_replace('tellulimpoe', 'tellu limpoe', $district);

        if ($village !== '' && $district !== '' && isset(self::SINJAI_ADM4_BY_DISTRICT_VILLAGE["{$district}|{$village}"])) {
            return self::SINJAI_ADM4_BY_DISTRICT_VILLAGE["{$district}|{$village}"];
        }

        if ($village !== '') {
            foreach (self::SINJAI_ADM4_BY_DISTRICT_VILLAGE as $key => $code) {
                if (str_ends_with($key, "|{$village}")) {
                    return $code;
                }
            }
        }

        if ($district !== '' && isset(self::SINJAI_ADM4_BY_DISTRICT_CAPITAL[$district])) {
            return self::SINJAI_ADM4_BY_DISTRICT_CAPITAL[$district];
        }

        return self::DEFAULT_ADM4_CODE;
    }

    /**
     * Ambil prakiraan cuaca terkini dari BMKG berdasarkan kode wilayah adm4.
     *
     * @return array<string, mixed>|null
     */
    public function getWeather(?string $adm4Code = null): ?array
    {
        $code = trim((string) ($adm4Code ?: self::DEFAULT_ADM4_CODE));
        if ($code === '') {
            $code = self::DEFAULT_ADM4_CODE;
        }

        $cacheKey = 'widget_bmkg_weather_'.$code;
        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) ? $cached : null;
        }

        try {
            $response = Http::timeout(2)->get('https://api.bmkg.go.id/publik/prakiraan-cuaca', [
                'adm4' => $code,
            ]);

            if (! $response->successful()) {
                Cache::put($cacheKey, false, now()->addMinutes(2));

                return null;
            }

            $json = $response->json();
            $location = data_get($json, 'lokasi');
            $chunks = data_get($json, 'data.0.cuaca', []);

            $slots = [];
            foreach ($chunks as $daySlots) {
                if (is_array($daySlots)) {
                    foreach ($daySlots as $slot) {
                        if (is_array($slot)) {
                            $slots[] = $slot;
                        }
                    }
                }
            }

            if ($slots === []) {
                Cache::put($cacheKey, false, now()->addMinutes(2));

                return null;
            }

            $nowTs = Carbon::now('Asia/Makassar')->timestamp;
            usort($slots, function (array $a, array $b) use ($nowTs): int {
                $diffA = abs(Carbon::parse($a['local_datetime'] ?? 'now', 'Asia/Makassar')->timestamp - $nowTs);
                $diffB = abs(Carbon::parse($b['local_datetime'] ?? 'now', 'Asia/Makassar')->timestamp - $nowTs);

                return $diffA <=> $diffB;
            });

            $current = $slots[0];
            $areaName = collect([
                data_get($location, 'desa'),
                data_get($location, 'kecamatan'),
            ])->filter()->implode(', ');

            $result = [
                'location' => $areaName !== '' ? $areaName : 'Kabupaten Sinjai',
                'weather_desc' => (string) ($current['weather_desc'] ?? 'Cerah Berawan'),
                'temp' => (int) ($current['t'] ?? 0),
                'humidity' => (int) ($current['hu'] ?? 0),
                'wind_speed' => str_replace('.', ',', (string) ($current['ws'] ?? 0)),
                'image' => (string) ($current['image'] ?? ''),
                'local_datetime' => ! empty($current['local_datetime'])
                    ? Carbon::parse($current['local_datetime'], 'Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA'
                    : '',
            ];

            Cache::put($cacheKey, $result, now()->addMinutes(30));

            return $result;
        } catch (\Throwable) {
            Cache::put($cacheKey, false, now()->addMinutes(2));

            return null;
        }
    }

    /**
     * Ambil data gempa bumi terbaru dari BMKG.
     *
     * @return array<string, string>|null
     */
    public function getLatestQuake(): ?array
    {
        $cacheKey = 'widget_bmkg_quake';
        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) ? $cached : null;
        }

        try {
            $response = Http::timeout(2)->get('https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json');

            if (! $response->successful()) {
                Cache::put($cacheKey, false, now()->addMinutes(2));

                return null;
            }

            $quake = data_get($response->json(), 'Infogempa.gempa');
            if (! is_array($quake) || empty($quake['Magnitude'])) {
                Cache::put($cacheKey, false, now()->addMinutes(2));

                return null;
            }

            $formattedTime = ! empty($quake['DateTime'])
                ? Carbon::parse($quake['DateTime'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA'
                : trim(($quake['Tanggal'] ?? '').' '.($quake['Jam'] ?? ''));

            $result = [
                'date' => ! empty($quake['DateTime'])
                    ? Carbon::parse($quake['DateTime'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y')
                    : (string) ($quake['Tanggal'] ?? ''),
                'time' => ! empty($quake['DateTime'])
                    ? Carbon::parse($quake['DateTime'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('H:i').' WITA'
                    : (string) ($quake['Jam'] ?? ''),
                'datetime' => $formattedTime,
                'magnitude' => str_replace('.', ',', (string) ($quake['Magnitude'] ?? '')),
                'depth' => (string) ($quake['Kedalaman'] ?? ''),
                'region' => (string) ($quake['Wilayah'] ?? ''),
                'potential' => (string) ($quake['Potensi'] ?? ''),
            ];

            Cache::put($cacheKey, $result, now()->addMinutes(15));

            return $result;
        } catch (\Throwable) {
            Cache::put($cacheKey, false, now()->addMinutes(2));

            return null;
        }
    }

    /**
     * Ambil jadwal shalat harian dari API MyQuran (data Kemenag RI).
     *
     * @return array<string, string>|null
     */
    public function getPrayerTimes(?string $cityId = null): ?array
    {
        $id = trim((string) ($cityId ?: self::DEFAULT_PRAYER_CITY_ID));
        if ($id === '') {
            $id = self::DEFAULT_PRAYER_CITY_ID;
        }

        $today = Carbon::now('Asia/Makassar')->format('Y-m-d');
        $cacheKey = "widget_prayer_times_{$id}_{$today}";
        $fallbackKey = "widget_prayer_times_fallback_{$id}";

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) ? $cached : null;
        }

        $resolveFallback = function () use ($cacheKey, $fallbackKey): ?array {
            $fallback = Cache::get($fallbackKey);
            $value = is_array($fallback) ? $fallback : false;
            Cache::put($cacheKey, $value, now()->addMinutes(2));

            return is_array($fallback) ? $fallback : null;
        };

        try {
            $response = Http::timeout(5)->get("https://api.myquran.com/v2/sholat/jadwal/{$id}/{$today}");

            if (! $response->successful() || ! data_get($response->json(), 'status')) {
                return $resolveFallback();
            }

            $data = data_get($response->json(), 'data');
            $jadwal = data_get($data, 'jadwal');
            if (! is_array($jadwal) || empty($jadwal['subuh'])) {
                return $resolveFallback();
            }

            $rawLocation = (string) ($data['lokasi'] ?? 'KAB. SINJAI');
            $formattedLocation = ucwords(strtolower(preg_replace('/^KAB\.\s*/i', 'Kabupaten ', $rawLocation) ?? $rawLocation));

            $result = [
                'location' => $formattedLocation,
                'date' => Carbon::now('Asia/Makassar')->locale('id')->translatedFormat('l, d F Y'),
                'subuh' => (string) ($jadwal['subuh'] ?? ''),
                'dzuhur' => (string) ($jadwal['dzuhur'] ?? ''),
                'ashar' => (string) ($jadwal['ashar'] ?? ''),
                'maghrib' => (string) ($jadwal['maghrib'] ?? ''),
                'isya' => (string) ($jadwal['isya'] ?? ''),
            ];

            Cache::put($cacheKey, $result, Carbon::now('Asia/Makassar')->endOfDay());
            // Simpan cadangan 7 hari agar kartu tidak hilang saat API MyQuran sempat timeout.
            Cache::put($fallbackKey, $result, now()->addDays(7));

            return $result;
        } catch (\Throwable) {
            return $resolveFallback();
        }
    }
}
