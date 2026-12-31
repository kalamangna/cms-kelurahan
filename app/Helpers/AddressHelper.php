<?php

namespace App\Helpers;

class AddressHelper
{
    /**
     * Format alamat singkat satu baris untuk footer dan kop surat PDF.
     *
     * @param  array<string, mixed>  $settings
     */
    public static function formatShort(array $settings): string
    {
        $address = trim((string) ($settings['village_address'] ?? ''));
        $postalCode = trim((string) ($settings['village_postal_code'] ?? ''));

        return implode(', ', array_filter([
            $address,
            $postalCode !== '' ? "Kode Pos {$postalCode}" : '',
        ], fn (string $part): bool => $part !== ''));
    }

    /**
     * Format baris wilayah administratif dan kode pos untuk halaman kontak dan footer.
     *
     * @param  array<string, mixed>  $settings
     */
    public static function formatRegion(array $settings): string
    {
        $village = trim((string) ($settings['village_name'] ?? ''));
        $district = trim((string) ($settings['district_name'] ?? ''));
        $regency = trim((string) ($settings['regency_name'] ?? ''));
        $postalCode = trim((string) ($settings['village_postal_code'] ?? ''));

        $parts = [];

        if ($village !== '') {
            $isDesa = preg_match('/^Desa\s+/iu', $village) === 1;
            $cleanVillage = trim((string) preg_replace('/^(?:Desa|Kelurahan)\s+/iu', '', $village));
            $parts[] = ($isDesa ? 'Desa ' : 'Kelurahan ').$cleanVillage;
        }

        if ($district !== '') {
            $cleanDistrict = trim((string) preg_replace('/^(?:Kecamatan|Kec\.)\s+/iu', '', $district));
            $parts[] = "Kec. {$cleanDistrict}";
        }

        if ($regency !== '') {
            $isKota = preg_match('/^Kota\s+/iu', $regency) === 1;
            $cleanRegency = trim((string) preg_replace('/^(?:Kabupaten|Kab\.|Kota)\s+/iu', '', $regency));
            $regencyLabel = ($isKota ? 'Kota ' : 'Kab. ').$cleanRegency;
            $parts[] = $postalCode !== '' ? "{$regencyLabel} {$postalCode}" : $regencyLabel;
        } elseif ($postalCode !== '') {
            $parts[] = "Kode Pos {$postalCode}";
        }

        return implode(', ', $parts);
    }
}
