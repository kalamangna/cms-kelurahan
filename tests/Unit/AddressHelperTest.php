<?php

namespace Tests\Unit;

use App\Helpers\AddressHelper;
use PHPUnit\Framework\TestCase;

class AddressHelperTest extends TestCase
{
    public function test_format_short_joins_address_and_postal_code(): void
    {
        $result = AddressHelper::formatShort([
            'village_address' => ' Jalan Persatuan Raya No. 1 ',
            'village_postal_code' => ' 92611 ',
        ]);

        $this->assertSame('Jalan Persatuan Raya No. 1, Kode Pos 92611', $result);
    }

    public function test_format_short_handles_missing_address_or_postal_code(): void
    {
        $this->assertSame('Kode Pos 92611', AddressHelper::formatShort([
            'village_address' => '   ',
            'village_postal_code' => '92611',
        ]));

        $this->assertSame('', AddressHelper::formatShort([]));
    }

    public function test_format_region_normalizes_kelurahan_prefixes_and_appends_postal_code(): void
    {
        $result = AddressHelper::formatRegion([
            'village_name' => 'Biringere',
            'district_name' => 'Kecamatan Sinjai Utara',
            'regency_name' => 'Kabupaten Sinjai',
            'village_postal_code' => '92611',
        ]);

        $this->assertSame('Kelurahan Biringere, Kec. Sinjai Utara, Kab. Sinjai 92611', $result);
    }

    public function test_format_region_preserves_desa_and_kota_prefixes(): void
    {
        $result = AddressHelper::formatRegion([
            'village_name' => 'Desa Contoh',
            'district_name' => 'Sinjai Utara',
            'regency_name' => 'Kota Makassar',
            'village_postal_code' => '90111',
        ]);

        $this->assertSame('Desa Contoh, Kec. Sinjai Utara, Kota Makassar 90111', $result);
    }

    public function test_format_region_falls_back_to_postal_code_label_without_regency(): void
    {
        $result = AddressHelper::formatRegion([
            'village_name' => 'Biringere',
            'village_postal_code' => '92611',
        ]);

        $this->assertSame('Kelurahan Biringere, Kode Pos 92611', $result);
    }
}
