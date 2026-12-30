<?php

namespace App\Helpers;

class ImportMergeHelper
{
    /**
     * Saring atribut pembaruan impor agar kolom yang tidak ada atau sel kosong
     * di berkas Excel tidak menimpa data lama yang sudah terisi di basis data.
     *
     * @param  array<string, mixed>  $incoming
     * @param  array<string, int|false>  $columnMap
     * @param  array<int, mixed>  $row
     * @param  array<int, string>  $skipWhenUpdating
     * @return array<string, mixed>
     */
    public static function filterUpdateAttributes(
        array $incoming,
        array $columnMap,
        array $row,
        array $skipWhenUpdating = []
    ): array {
        $filtered = [];

        foreach ($incoming as $key => $value) {
            if (in_array($key, $skipWhenUpdating, true)) {
                continue;
            }

            if (array_key_exists($key, $columnMap)) {
                $colIndex = $columnMap[$key];
                if ($colIndex === false) {
                    continue;
                }

                $raw = $row[$colIndex] ?? null;
                if ($raw === null || trim((string) $raw) === '') {
                    continue;
                }
            }

            if ($value === null || $value === '') {
                continue;
            }

            $filtered[$key] = $value;
        }

        return $filtered;
    }
}
