<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?int $navigationSort = 6;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->hasRole('super_admin');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public const EVENT_LABELS = [
        'created' => 'Tambah Data',
        'updated' => 'Ubah Data',
        'deleted' => 'Hapus Data',
        'login' => 'Masuk',
        'login_failed' => 'Gagal Masuk',
        'logout' => 'Keluar',
        'exported_recap' => 'Ekspor Rekap',
        'exported_audit_log' => 'Ekspor Audit',
        'tte_draft_generated' => 'Buat Draf',
        'tte_signed' => 'TTE Berhasil',
        'tte_sign_failed' => 'TTE Gagal',
    ];

    public static function eventLabel(string $state): string
    {
        return self::EVENT_LABELS[$state] ?? ucfirst($state);
    }

    public static function eventColor(string $state): string
    {
        return match ($state) {
            'created', 'tte_signed' => 'success',
            'updated', 'tte_draft_generated' => 'warning',
            'deleted', 'tte_sign_failed', 'login_failed' => 'danger',
            'login', 'exported_recap', 'exported_audit_log' => 'info',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        $tz = static::timezoneLabel();

        return $table
            ->description('Riwayat '.AuditLog::RETENTION_DAYS.' hari terakhir.')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label($tz !== '' ? "Waktu ({$tz})" : 'Waktu')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof \DateTimeInterface
                        ? Carbon::instance($state)->locale('id')->translatedFormat('d M Y, H:i:s')
                        : '-')
                    ->extraHeaderAttributes(['style' => 'white-space: nowrap;'])
                    ->extraCellAttributes(['class' => 'tabular-nums', 'style' => 'white-space: nowrap;'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('user_name')
                    ->label('Pengguna')
                    ->searchable()
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('event')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (string $state): string => static::eventColor($state))
                    ->formatStateUsing(fn (string $state): string => static::eventLabel($state)),

                Tables\Columns\TextColumn::make('description')
                    ->label('Deskripsi')
                    ->formatStateUsing(fn (?string $state, AuditLog $record): string => static::formatDescription($state, $record))
                    ->extraCellAttributes(['style' => 'min-width: 16rem;'])
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('changes')
                    ->label('Perubahan')
                    ->state(fn (AuditLog $record): array => static::formatChanges($record))
                    ->listWithLineBreaks()
                    ->limitList(4)
                    ->expandableLimitedList()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('Alamat IP')
                    ->fontFamily(FontFamily::Mono)
                    ->extraHeaderAttributes(['style' => 'white-space: nowrap;'])
                    ->extraCellAttributes(['class' => 'tabular-nums', 'style' => 'white-space: nowrap;'])
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('user_agent')
                    ->label('Perangkat')
                    ->formatStateUsing(fn (?string $state): string => static::parseUserAgent($state))
                    ->extraCellAttributes(['style' => 'white-space: nowrap;'])
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->placeholder('Semua pengguna')
                    ->searchable()
                    ->options(fn (): array => AuditLog::query()
                        ->whereNotNull('user_id')
                        ->whereNotNull('user_name')
                        ->distinct()
                        ->orderBy('user_name')
                        ->pluck('user_name', 'user_id')
                        ->all()),
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->placeholder('Semua aksi')
                    ->options(self::EVENT_LABELS),
                Filter::make('created_at')
                    ->label('Rentang Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['from'] ?? null) {
                            $indicators['from'] = 'Dari: '.Carbon::parse($data['from'])->locale('id')->translatedFormat('d M Y');
                        }

                        if ($data['until'] ?? null) {
                            $indicators['until'] = 'Sampai: '.Carbon::parse($data['until'])->locale('id')->translatedFormat('d M Y');
                        }

                        return $indicators;
                    }),
            ])
            ->searchPlaceholder('Cari pengguna, deskripsi, atau IP')
            ->emptyStateHeading('Tidak ada catatan aktivitas')
            ->emptyStateDescription('Ubah filter atau rentang tanggal jika sedang mencari aktivitas tertentu.')
            ->defaultSort('created_at', 'desc');
    }

    public static function timezoneLabel(): string
    {
        return match (config('app.timezone')) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => (string) config('app.timezone'),
        };
    }

    public static function formatDescription(?string $state, AuditLog $record): string
    {
        if (in_array($record->event, ['login', 'logout'], true)) {
            return '-';
        }

        if (! $state) {
            return '-';
        }

        $prefix = match ($record->event) {
            'created' => 'Tambah ',
            'updated' => 'Ubah ',
            'deleted' => 'Hapus ',
            default => null,
        };

        if ($prefix !== null && str_starts_with($state, $prefix)) {
            return substr($state, strlen($prefix));
        }

        return $state;
    }

    /**
     * Ringkas perubahan old_values/new_values menjadi daftar baris ringkas untuk kolom tabel.
     *
     * @return array<int, string>
     */
    public static function formatChanges(AuditLog $record): array
    {
        $old = is_array($record->old_values) ? $record->old_values : [];
        $new = is_array($record->new_values) ? $record->new_values : [];

        if ($old === [] && $new === []) {
            return [];
        }

        $lines = [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));

        foreach ($keys as $key) {
            $keyName = (string) $key;
            $label = AuditLog::fieldLabel($keyName);

            if ($old !== [] && $new !== []) {
                $lines[] = "{$label}: ".static::formatAuditValue($old[$key] ?? null, $keyName).' → '.static::formatAuditValue($new[$key] ?? null, $keyName);

                continue;
            }

            $value = $new !== [] ? ($new[$key] ?? null) : ($old[$key] ?? null);
            $lines[] = "{$label}: ".static::formatAuditValue($value, $keyName);
        }

        return $lines;
    }

    protected static function formatAuditValue(mixed $value, string $key = '', int $limit = 60): string
    {
        if ($value === null || $value === '') {
            return 'kosong';
        }

        if ($key === 'tte_status') {
            return match ((string) $value) {
                'none' => 'belum TTE',
                'draft' => 'draf',
                'signed' => 'sudah TTE',
                default => (string) $value,
            };
        }

        if (is_bool($value)) {
            return $value ? 'ya' : 'tidak';
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }

        return Str::limit((string) $value, $limit);
    }

    /**
     * Parsing user agent string menjadi format nama browser dan OS yang manusiawi.
     */
    public static function parseUserAgent(?string $userAgent): string
    {
        if (! $userAgent) {
            return '-';
        }

        $platform = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Lainnya',
        };

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Opera/') || str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'CriOS/') || str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'FxiOS/') || str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser Web',
        };

        return "{$platform} • {$browser}";
    }

    /**
     * Menentukan ikon perangkat berdasarkan user agent.
     */
    public static function deviceIcon(?string $userAgent): string
    {
        if (! $userAgent) {
            return '🖥';
        }

        if (str_contains($userAgent, 'Android') || str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) {
            return '📱';
        }

        return '🖥';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }
}
