<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Kelurahan;
use App\Models\Post;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\KelurahanSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
        Role::firstOrCreate(['name' => 'super_admin']);
        Role::firstOrCreate(['name' => 'admin_kelurahan']);
    }

    public function test_resolves_kelurahan_from_subdomain_and_isolates_posts_and_settings(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();

        $tenantContext = app(TenantContext::class);

        $tenantContext->set($samaenre);
        $catSamaenre = Category::create(['name' => 'Berita Utama', 'slug' => 'berita-utama']);
        Post::create([
            'category_id' => $catSamaenre->id,
            'title' => 'Berita Khusus Samaenre',
            'slug' => 'berita-khusus-samaenre',
            'content' => 'Konten Samaenre',
            'published_at' => now()->subMinute(),
        ]);
        Setting::create(['key' => 'village_name', 'value' => 'Samaenre']);

        $tenantContext->set($balangnipa);
        $catBalangnipa = Category::create(['name' => 'Berita Utama', 'slug' => 'berita-utama']);
        Post::create([
            'category_id' => $catBalangnipa->id,
            'title' => 'Berita Khusus Balangnipa',
            'slug' => 'berita-khusus-balangnipa',
            'content' => 'Konten Balangnipa',
            'published_at' => now()->subMinute(),
        ]);
        Setting::create(['key' => 'village_name', 'value' => 'Balangnipa']);

        $tenantContext->reset();

        $this->get('http://samaenre.sinjaikab.go.id/berita')
            ->assertOk()
            ->assertSee('Berita Khusus Samaenre')
            ->assertDontSee('Berita Khusus Balangnipa');

        $this->get('http://balangnipa.sinjaikab.go.id/berita')
            ->assertOk()
            ->assertSee('Berita Khusus Balangnipa')
            ->assertDontSee('Berita Khusus Samaenre');
    }

    public function test_user_tenant_access_boundaries(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin_test',
            'password' => Hash::make('password'),
        ]);
        $superAdmin->assignRole('super_admin');

        $adminSamaenre = User::create([
            'kelurahan_id' => $samaenre->id,
            'name' => 'Admin Samaenre',
            'username' => 'admin_samaenre',
            'password' => Hash::make('password'),
        ]);
        $adminSamaenre->assignRole('admin_kelurahan');

        $panel = Filament::getPanel('admin');

        $this->assertCount(13, $superAdmin->getTenants($panel));
        $this->assertTrue($superAdmin->canAccessTenant($samaenre));
        $this->assertTrue($superAdmin->canAccessTenant($balangnipa));

        $this->assertCount(1, $adminSamaenre->getTenants($panel));
        $this->assertTrue($adminSamaenre->canAccessTenant($samaenre));
        $this->assertFalse($adminSamaenre->canAccessTenant($balangnipa));
    }

    public function test_admin_kelurahan_cannot_download_letter_belonging_to_another_kelurahan(): void
    {
        Storage::fake('local');

        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();

        $permission = Permission::firstOrCreate(['name' => 'View:ServiceRequest', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'admin_kelurahan', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $adminBalangnipa = User::create([
            'name' => 'Admin Balangnipa',
            'username' => 'admin_balangnipa_idor',
            'password' => Hash::make('password123'),
            'kelurahan_id' => $balangnipa->id,
        ]);
        $adminBalangnipa->assignRole('admin_kelurahan');

        $tenantContext = app(TenantContext::class);
        $tenantContext->set($samaenre);

        $service = Service::create([
            'title' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili-idor',
            'is_active' => true,
        ]);

        Storage::disk('local')->put('service-requests/samaenre/1/draft.pdf', '%PDF-1.4 test');

        $serviceRequest = ServiceRequest::create([
            'service_id' => $service->id,
            'ticket_number' => 'LAY-IDOR-001',
            'name' => 'Warga Samaenre',
            'nik' => '7307050101900001',
            'phone' => '081234567890',
            'status' => 'Diproses',
            'draft_pdf_path' => 'service-requests/samaenre/1/draft.pdf',
        ]);

        $tenantContext->reset();

        $this->actingAs($adminBalangnipa)
            ->get("http://samaenre.sinjaikab.go.id/admin/service-request-letters/{$serviceRequest->id}/draft/download")
            ->assertForbidden();
    }
}
