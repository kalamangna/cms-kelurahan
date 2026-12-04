<?php

namespace App\Services;

use App\Models\Kelurahan;

class TenantContext
{
    private ?Kelurahan $kelurahan = null;

    /**
     * Menetapkan kelurahan aktif pada siklus request atau proses saat ini.
     */
    public function set(?Kelurahan $kelurahan): void
    {
        $this->kelurahan = $kelurahan;
    }

    /**
     * Mengambil instance kelurahan aktif.
     */
    public function get(): ?Kelurahan
    {
        return $this->kelurahan;
    }

    /**
     * Mengambil ID kelurahan aktif.
     */
    public function id(): ?int
    {
        return $this->kelurahan?->id;
    }

    /**
     * Mengambil slug kelurahan aktif.
     */
    public function slug(): string
    {
        return $this->kelurahan?->slug ?? 'default';
    }

    /**
     * Menghasilkan cache key yang terisolasi per kelurahan aktif.
     */
    public function cacheKey(string $key): string
    {
        $prefix = $this->kelurahan ? "kel_{$this->kelurahan->id}" : 'kel_global';

        return "{$prefix}_{$key}";
    }

    /**
     * Menghapus konteks kelurahan aktif.
     */
    public function reset(): void
    {
        $this->kelurahan = null;
    }
}
