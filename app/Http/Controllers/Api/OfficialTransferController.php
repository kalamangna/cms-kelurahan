<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Official;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OfficialTransferController extends Controller
{
    /**
     * Menerima pegawai yang dipindahkan dari CMS Kecamatan ke kelurahan aktif.
     */
    public function transfer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'digits_between:8,30'],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'rank' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $nip = (string) $validated['nip'];
        $level = max(2, min(5, (int) ($validated['level'] ?? 5)));

        $lurahId = Official::where('level', 1)->orderBy('order')->value('id');

        $official = Official::withTrashed()->where('nip', $nip)->first();

        if (! $official) {
            // Hindari duplikasi jika admin kelurahan sebelumnya sudah menginput pegawai secara manual tanpa NIP
            $normalizedIncoming = mb_strtolower(trim((string) preg_replace('/[.,].*$/', '', $validated['name'])));
            $official = Official::where(function ($q): void {
                $q->whereNull('nip')->orWhere('nip', '');
            })->get()->first(function (Official $candidate) use ($normalizedIncoming): bool {
                $candidateBase = mb_strtolower(trim((string) preg_replace('/[.,].*$/', '', (string) $candidate->name)));

                return $candidateBase !== '' && $candidateBase === $normalizedIncoming;
            });
        }

        if ($official) {
            if ($official->trashed()) {
                $official->deleted_at = null;
            }

            $official->nip = $nip;
            if ($official->source === 'kecamatan' || blank($official->name)) {
                $official->name = $validated['name'];
            }
            if ($official->source === 'kecamatan' || blank($official->position)) {
                $official->position = $validated['position'];
            }
            if (blank($official->rank) && filled($validated['rank'] ?? null)) {
                $official->rank = $validated['rank'];
            }
            $official->parent_id ??= $lurahId;
            $official->source = 'kecamatan';
            $official->save();
        } else {
            $official = Official::create([
                'parent_id' => $lurahId,
                'nip' => $nip,
                'name' => $validated['name'],
                'position' => $validated['position'],
                'rank' => $validated['rank'] ?? null,
                'level' => $level,
                'order' => 0,
                'source' => 'kecamatan',
            ]);
        }

        Cache::forget(app(TenantContext::class)->cacheKey('officials_tree_and_list'));

        return response()->json([
            'status' => 'success',
            'official_id' => $official->id,
        ]);
    }

    /**
     * Melepas pegawai hasil pemindahan kecamatan saat dikembalikan atau dipindah ke kelurahan lain.
     */
    public function revoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:30'],
        ]);

        $official = Official::where('nip', (string) $validated['nip'])->first();

        if ($official) {
            $official->delete();
            Cache::forget(app(TenantContext::class)->cacheKey('officials_tree_and_list'));
        }

        return response()->json([
            'status' => 'success',
            'revoked' => $official !== null,
        ]);
    }
}
