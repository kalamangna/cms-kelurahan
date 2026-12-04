<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Menyeragamkan dan mempersingkat deskripsi log audit eksisting.
     */
    public function up(): void
    {
        $staticMappings = [
            'tte_draft_generated' => 'Buat draf PDF surat',
            'tte_sign_failed' => 'Gagal tanda tangan elektronik BSrE',
            'tte_signed' => 'Tanda tangan elektronik surat BSrE',
            'tte_revoked' => 'Cabut surat TTE',
        ];

        DB::table('audit_logs')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($staticMappings): void {
                foreach ($rows as $row) {
                    $updated = $this->normalizeDescription(
                        (string) $row->event,
                        (string) $row->description,
                        $staticMappings
                    );

                    if ($updated !== $row->description) {
                        DB::table('audit_logs')
                            ->where('id', $row->id)
                            ->update(['description' => $updated]);
                    }
                }
            });
    }

    /**
     * Tidak perlu mengembalikan teks panjang pada rollback.
     */
    public function down(): void
    {
        //
    }

    private function normalizeDescription(string $event, string $description, array $staticMappings): string
    {
        if (isset($staticMappings[$event])) {
            return $staticMappings[$event];
        }

        if ($event === 'login' && str_contains($description, 'berhasil masuk')) {
            return 'Login ke sistem';
        }

        if ($event === 'logout' && str_contains($description, 'keluar')) {
            return 'Logout dari sistem';
        }

        if (preg_match('/^Menambahkan\s+(\S+)\s+baru(?::\s*(.+))?$/u', $description, $matches)) {
            return $this->formatCrudDescription('Tambah', $matches[1], $matches[2] ?? null);
        }

        if (preg_match('/^Mengubah data\s+(\S+)(?::\s*(.+))?$/u', $description, $matches)) {
            return $this->formatCrudDescription('Ubah', $matches[1], $matches[2] ?? null);
        }

        if (preg_match('/^Menghapus\s+(\S+)(?::\s*(.+))?$/u', $description, $matches)) {
            return $this->formatCrudDescription('Hapus', $matches[1], $matches[2] ?? null);
        }

        return $description;
    }

    private function formatCrudDescription(string $action, string $model, ?string $label): string
    {
        $base = "{$action} {$model}";

        if ($label !== null && trim($label) !== '') {
            return $base.': '.Str::limit(trim($label), 40);
        }

        return $base;
    }
};
