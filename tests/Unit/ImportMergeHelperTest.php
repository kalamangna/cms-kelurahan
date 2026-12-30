<?php

namespace Tests\Unit;

use App\Helpers\ImportMergeHelper;
use PHPUnit\Framework\TestCase;

class ImportMergeHelperTest extends TestCase
{
    public function test_skips_missing_columns_and_blank_cells_while_keeping_explicit_values(): void
    {
        $row = [
            0 => '7307040101010001',
            1 => '  ',
            2 => '0',
            3 => 'BPJS PBI Pemda',
            4 => '-',
        ];

        $incoming = [
            'name' => 'BUDI',
            'bpjs_status' => 'BPJS PBI Pemda',
            'marital_status' => null,
            'income_salary' => 0,
            'gas_3kg_count' => 0,
            'job' => null,
            'address' => '',
            'status' => 'Aktif',
        ];

        $columnMap = [
            'name' => false,
            'bpjs_status' => 3,
            'marital_status' => 1,
            'income_salary' => 1,
            'gas_3kg_count' => 2,
            'job' => 4,
        ];

        $result = ImportMergeHelper::filterUpdateAttributes($incoming, $columnMap, $row, ['status']);

        $this->assertSame([
            'bpjs_status' => 'BPJS PBI Pemda',
            'gas_3kg_count' => 0,
        ], $result);
    }

    public function test_keeps_non_empty_derived_attributes_not_in_column_map(): void
    {
        $result = ImportMergeHelper::filterUpdateAttributes(
            [
                'family_id' => 12,
                'rt' => '001',
                'rw' => null,
                'address' => '',
            ],
            [],
            []
        );

        $this->assertSame([
            'family_id' => 12,
            'rt' => '001',
        ], $result);
    }
}
