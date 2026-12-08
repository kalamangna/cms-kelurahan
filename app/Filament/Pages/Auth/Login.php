<?php

namespace App\Filament\Pages\Auth;

use App\Models\Kelurahan;
use App\Models\Setting;
use App\Services\TenantContext;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function getHeading(): string
    {
        return 'Login Sistem';
    }

    public function getSubheading(): ?string
    {
        try {
            $tenant = app(TenantContext::class)->get();
            if ($tenant instanceof Kelurahan) {
                return 'Pemerintah Kelurahan '.Str::title($tenant->name);
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $name = Setting::where('key', 'village_name')->value('value');
                if (! empty($name)) {
                    return 'Pemerintah Kelurahan '.Str::title($name);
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
            ->placeholder('admin')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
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
