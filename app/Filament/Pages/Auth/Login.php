<?php

namespace App\Filament\Pages\Auth;

use App\Rules\Turnstile;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public string $turnstileToken = '';

    public function form(Schema $schema): Schema
    {
        $components = [
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getRememberFormComponent(),
        ];

        if (Turnstile::isEnabled()) {
            $components[] = SchemaView::make('filament.components.login-turnstile');
        }

        return $schema->components($components);
    }

    public function authenticate(): ?LoginResponse
    {
        if (Turnstile::isEnabled()) {
            $error = null;
            (new Turnstile())->validate('turnstileToken', $this->turnstileToken, function (string $msg) use (&$error): void {
                $error = $msg;
            });

            if ($error !== null) {
                $this->turnstileToken = '';
                $this->dispatch('turnstile-reset');

                throw ValidationException::withMessages([
                    'data.email' => $error,
                ]);
            }
        }

        return parent::authenticate();
    }
}
