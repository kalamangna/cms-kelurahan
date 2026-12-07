<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DefaultDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Roles & Permissions Setup
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $adminKelurahanRole = Role::firstOrCreate(['name' => 'admin_kelurahan']);

        // Ambil semua permission yang ada
        $permissions = Permission::all();

        // Berikan SEMUA izin ke super_admin
        $superAdminRole->syncPermissions($permissions);

        // Berikan izin ke admin_kelurahan KECUALI untuk pengguna, peran, cadangan, audit log
        $adminKelurahanPermissions = $permissions->filter(function ($permission) {
            $excluded = ['user', 'role', 'permission', 'backup', 'audit'];
            foreach ($excluded as $exc) {
                if (stripos($permission->name, $exc) !== false) {
                    return false;
                }
            }

            return true;
        });
        $adminKelurahanRole->syncPermissions($adminKelurahanPermissions);

        $adminUsername = trim((string) env('SEED_ADMIN_USERNAME', 'kalamangna')) ?: 'kalamangna';
        $envPassword = trim((string) env('SEED_ADMIN_PASSWORD', ''));

        $user = User::withTrashed()->where('username', $adminUsername)->first();
        if (! $user) {
            if ($envPassword === '' && app()->isProduction()) {
                throw new \RuntimeException('SEED_ADMIN_PASSWORD wajib diisi di .env sebelum menjalankan DefaultDataSeeder di lingkungan production.');
            }

            $generatedPassword = $envPassword !== '' ? $envPassword : Str::password(16);

            $user = User::create([
                'name' => 'Super Admin',
                'username' => $adminUsername,
                'password' => Hash::make($generatedPassword),
            ]);

            if ($envPassword === '' && $this->command) {
                $this->command->warn("Akun super_admin '{$adminUsername}' dibuat dengan kata sandi acak: {$generatedPassword}");
            }
        }

        $user->assignRole($superAdminRole);

        // 2. Default Theme Color Setup
        Setting::firstOrCreate(
            ['key' => 'primary_color'],
            ['value' => '#3b82f6']
        );
    }
}
