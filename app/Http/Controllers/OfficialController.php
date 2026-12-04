<?php

namespace App\Http\Controllers;

use App\Models\Official;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class OfficialController extends Controller
{
    public function index()
    {
        $cacheKey = app(TenantContext::class)->cacheKey('officials_tree_and_list');

        $data = Cache::remember($cacheKey, 3600, function () {
            $officials = Official::query()
                ->select(['id', 'kelurahan_id', 'parent_id', 'name', 'nip', 'position', 'rank', 'eselon', 'is_plt', 'photo', 'level', 'order'])
                ->with('subordinates:id,parent_id,name,nip,position,rank,photo,level,order')
                ->orderBy('level', 'asc')
                ->orderBy('order', 'asc')
                ->get();

            return [
                'officials' => $officials,
                'tree' => $this->buildTree($officials),
            ];
        });

        return view('officials.index', [
            'officials' => $data['officials'],
            'tree' => $data['tree'],
        ]);
    }

    private function buildTree(Collection $officials, ?int $parentId = null): array
    {
        return $officials
            ->filter(fn (Official $o) => $o->parent_id === $parentId)
            ->map(fn (Official $o) => [
                'id' => $o->id,
                'name' => $o->name,
                'nip' => $o->nip,
                'position' => $o->position,
                'rank' => $o->rank,
                'photo' => $o->photo,
                'level' => $o->level,
                'children' => $this->buildTree($officials, $o->id),
            ])
            ->values()
            ->all();
    }
}
