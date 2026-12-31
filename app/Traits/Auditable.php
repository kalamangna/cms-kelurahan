<?php

namespace App\Traits;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait Auditable
{
    /**
     * Atribut internal/sensitif yang diabaikan dari pencatatan Audit Log.
     */
    protected static array $auditIgnoredAttributes = [
        'remember_token',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'email_verified_at',
        'created_at',
        'updated_at',
        'deleted_at',
        'nik',
        'nip',
        'kk_number',
        'head_nik',
        'phone',
        'applicant_phone',
        'applicant_email',
        'applicant_address',
        'email',
        'address',
        'electricity_id',
        'photo_kk',
        'form_data',
        'letter_payload',
        'verification_token',
        'signed_pdf_hash',
        'signer_nik_masked',
    ];

    /**
     * Awalan atribut sensitif (kesehatan, disabilitas, pendapatan) yang disensor dari Audit Log.
     */
    protected static array $auditIgnoredPrefixes = [
        'illness_',
        'disability_',
        'income_',
    ];

    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $attrs = static::filterAuditAttributes($model->getAttributes(), $model);
            if (! empty($attrs)) {
                static::logAudit('created', $model, null, $attrs);
            }
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            $original = $model->getOriginal();

            $old = array_intersect_key($original, $changes);
            $new = $changes;

            $old = static::filterAuditAttributes($old, $model);
            $new = static::filterAuditAttributes($new, $model);

            // Jangan catat jika hanya atribut internal (misal remember_token) yang berubah
            if (! empty($new)) {
                static::logAudit('updated', $model, $old, $new);
            }
        });

        static::deleted(function ($model) {
            $attrs = static::filterAuditAttributes($model->getAttributes(), $model);
            static::logAudit('deleted', $model, $attrs, null);
        });
    }

    /**
     * Filter atribut sensitif/internal dan ringkas konten teks panjang.
     */
    protected static function filterAuditAttributes(array $attributes, $model = null): array
    {
        $filtered = [];
        $maskSettingValue = $model instanceof Setting
            && preg_match('/nik|token|secret|password|passphrase|api_?key|credential/i', (string) $model->key) === 1;

        foreach ($attributes as $key => $value) {
            if (in_array($key, static::$auditIgnoredAttributes, true)) {
                continue;
            }

            foreach (static::$auditIgnoredPrefixes as $prefix) {
                if (str_starts_with($key, $prefix)) {
                    continue 2;
                }
            }

            if ($maskSettingValue && $key === 'value' && filled($value)) {
                $filtered[$key] = '[disembunyikan]';

                continue;
            }

            // Jika nilai berupa teks panjang atau HTML, bersihkan dan ringkas
            if (is_string($value) && strlen($value) > 120) {
                $clean = trim(preg_replace('/\s+/', ' ', strip_tags($value)));
                $value = Str::limit($clean, 120);
            }

            $filtered[$key] = $value;
        }

        return $filtered;
    }

    protected static function logAudit(string $event, $model, ?array $old, ?array $new): void
    {
        try {
            $user = Auth::user();
            $modelName = class_basename($model);
            $modelLabel = AuditLog::modelLabel($modelName);

            $desc = match ($event) {
                'created' => "Tambah {$modelLabel}",
                'updated' => "Ubah {$modelLabel}",
                'deleted' => "Hapus {$modelLabel}",
                default => "{$event} {$modelLabel}",
            };

            // Minimasi data pribadi: gunakan nomor tiket/ID, bukan nama warga pada deskripsi log
            $isCitizenModel = in_array($modelName, ['Citizen', 'Complaint', 'Family', 'InformationRequest', 'ServiceRequest'], true);
            $label = $isCitizenModel
                ? ($model->ticket_number ?: '#'.$model->getKey())
                : ($model->name ?: ($model->title ?: ($model instanceof Setting ? $model->key : null)));

            if ($label) {
                $desc .= ': '.Str::limit(trim((string) $label), 40);
            }

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'Sistem',
                'event' => $event,
                'auditable_type' => get_class($model),
                'auditable_id' => (string) $model->getKey(),
                'description' => $desc,
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal menulis audit log model.', [
                'event' => $event,
                'model' => get_class($model),
                'message' => $e->getMessage(),
            ]);
        }
    }
}
