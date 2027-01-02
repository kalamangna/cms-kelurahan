<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lingkungan extends Model
{
    use BelongsToKelurahan;

    protected $table = 'lingkungans';

    protected $fillable = [
        'kelurahan_id',
        'name',
        'head_name',
        'head_phone',
        'geojson',
        'total_rt',
        'total_rw',
        'rt_rw_directory',
        'show_public_contacts',
    ];

    protected $casts = [
        'rt_rw_directory' => 'array',
        'show_public_contacts' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (Lingkungan $lingkungan): void {
            $lingkungan->syncHeadToOfficial();
        });

        static::deleted(function (Lingkungan $lingkungan): void {
            $lingkungan->removeSyncedHeadOfficial();
        });
    }

    /**
     * Menyinkronkan data Kepala Lingkungan ke tabel officials agar tidak perlu input ganda.
     */
    public function syncHeadToOfficial(): void
    {
        $headName = trim((string) ($this->head_name ?? ''));
        $currentPosition = $this->formatHeadPosition($this->name);
        $originalName = $this->getOriginal('name');
        $oldPosition = is_string($originalName) && $originalName !== '' && $originalName !== $this->name
            ? $this->formatHeadPosition($originalName)
            : null;

        if ($headName === '') {
            $this->removeSyncedHeadOfficial($oldPosition);

            return;
        }

        $lurahId = Official::withoutGlobalScope('kelurahan')
            ->where('kelurahan_id', $this->kelurahan_id)
            ->where('level', 1)
            ->orderBy('order')
            ->value('id');

        $official = Official::withoutGlobalScope('kelurahan')
            ->withTrashed()
            ->where('kelurahan_id', $this->kelurahan_id)
            ->where('level', 4)
            ->where(function ($query) use ($currentPosition, $oldPosition): void {
                $query->where('position', $currentPosition);

                if ($oldPosition !== null) {
                    $query->orWhere('position', $oldPosition);
                }
            })
            ->first();

        if ($official) {
            if ($official->trashed()) {
                $official->deleted_at = null;
            }
            $official->fill([
                'name' => $headName,
                'position' => $currentPosition,
                'level' => 4,
                'source' => 'lingkungan',
                'parent_id' => $official->parent_id ?? $lurahId,
            ]);
            $official->save();

            return;
        }

        Official::withoutGlobalScope('kelurahan')->create([
            'kelurahan_id' => $this->kelurahan_id,
            'parent_id' => $lurahId,
            'name' => $headName,
            'position' => $currentPosition,
            'level' => 4,
            'order' => 0,
            'source' => 'lingkungan',
        ]);
    }

    /**
     * Menghapus entri Kepala Lingkungan yang disinkronkan otomatis saat nama dikosongkan atau lingkungan dihapus.
     */
    public function removeSyncedHeadOfficial(?string $oldPosition = null): void
    {
        $positions = array_filter([
            $this->formatHeadPosition($this->name),
            $oldPosition,
        ]);

        Official::withoutGlobalScope('kelurahan')
            ->where('kelurahan_id', $this->kelurahan_id)
            ->where('level', 4)
            ->where('source', 'lingkungan')
            ->whereIn('position', $positions)
            ->delete();
    }

    private function formatHeadPosition(string $lingkunganName): string
    {
        $trimmed = trim($lingkunganName);

        return str_starts_with(strtolower($trimmed), 'lingkungan ')
            ? "Kepala {$trimmed}"
            : "Kepala Lingkungan {$trimmed}";
    }

    public function citizens(): HasMany
    {
        return $this->hasMany(Citizen::class);
    }

    public function families(): HasMany
    {
        return $this->hasMany(Family::class);
    }
}
