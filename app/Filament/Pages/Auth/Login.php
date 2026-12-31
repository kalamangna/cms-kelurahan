<?php

namespace App\Filament\Pages\Auth;

use App\Models\Kelurahan;
use App\Models\Setting;
use App\Services\TenantContext;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function mount(): void
    {
        parent::mount();

        if (request()->boolean('timeout')) {
            $timeoutMinutes = (int) config('session.admin_idle_timeout', 30);

            Notification::make()
                ->warning()
                ->title('Sesi admin berakhir')
                ->body('Tidak ada aktivitas selama '.$timeoutMinutes.' menit. Masuk kembali.')
                ->send();
        }
    }

    public function getHeading(): string
    {
        return 'Login Sistem';
    }

    public function getSubheading(): ?string
    {
        try {
            $tenant = app(TenantContext::class)->get();
            if ($tenant instanceof Kelurahan) {
                return 'Pemerintah Kelurahan '.Str::title(preg_replace('/^kelurahan\s+/i', '', trim((string) $tenant->name)));
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $name = Setting::where('key', 'village_name')->value('value');
                if (! empty($name)) {
                    return 'Pemerintah Kelurahan '.Str::title(preg_replace('/^kelurahan\s+/i', '', trim((string) $name)));
                }
            }
        } catch (\Throwable $e) {
        }

        return 'Pemerintah Kelurahan';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getLoginFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ]);
    }

    protected function getLoginFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('Username')
            ->placeholder('Masukkan username')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'username' => $data['login'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => 'Username atau kata sandi salah.',
        ]);
    }
}
