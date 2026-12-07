<?php

namespace Tests\Feature;

use App\Models\Lingkungan;
use App\Models\Official;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_official(): void
    {
        $official = Official::create([
            'name' => 'Budi Santoso',
            'position' => 'Kepala Desa',
        ]);

        $this->assertDatabaseHas('officials', [
            'name' => 'Budi Santoso',
            'position' => 'Kepala Desa',
        ]);
    }

    public function test_can_soft_delete_official(): void
    {
        $official = Official::create([
            'name' => 'Budi Santoso',
            'position' => 'Kepala Desa',
        ]);

        $official->delete();

        $this->assertSoftDeleted($official);
    }

    public function test_lingkungan_head_automatically_syncs_to_official_without_duplication(): void
    {
        $lurah = Official::create([
            'name' => 'Andi Lurah',
            'position' => 'Lurah',
            'level' => 1,
            'order' => 1,
            'source' => 'simpeg',
        ]);

        // Jika sudah ada entri manual Kepala Lingkungan, sinkronisasi tidak membuat duplikat
        Official::create([
            'name' => 'Kamriah S',
            'position' => 'Kepala Lingkungan Lonra 1',
            'level' => 4,
            'order' => 0,
            'source' => 'manual',
        ]);

        $lonra1 = Lingkungan::create([
            'name' => 'Lonra 1',
            'head_name' => 'Kamriah S',
            'total_rw' => 3,
            'total_rt' => 6,
        ]);

        $lonra2 = Lingkungan::create([
            'name' => 'Lonra 2',
            'head_name' => 'Abd Rasyid',
            'total_rw' => 1,
            'total_rt' => 3,
        ]);

        $this->assertSame(1, Official::where('position', 'Kepala Lingkungan Lonra 1')->count());
        $this->assertDatabaseHas('officials', [
            'name' => 'Abd Rasyid',
            'position' => 'Kepala Lingkungan Lonra 2',
            'level' => 4,
            'source' => 'lingkungan',
            'parent_id' => $lurah->id,
        ]);

        $lonra2->update(['head_name' => 'Abd Rasyid Baru']);
        $this->assertDatabaseHas('officials', [
            'name' => 'Abd Rasyid Baru',
            'position' => 'Kepala Lingkungan Lonra 2',
            'source' => 'lingkungan',
        ]);

        $lonra1->delete();
        $this->assertSoftDeleted('officials', [
            'position' => 'Kepala Lingkungan Lonra 1',
            'source' => 'lingkungan',
        ]);
    }
}
