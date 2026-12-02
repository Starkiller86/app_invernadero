<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as LoginBase;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\IconPosition;

class Login extends LoginBase
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.auth.login';

    public function avisarContrasena(): void
    {
        Notification::make()
            ->title('Recupera tu acceso con tu administrador')
            ->body('La recuperación por correo todavía no está disponible.')
            ->info()
            ->send();
    }

    public function avisarInstalacion(): void
    {
        Notification::make()
            ->title('La instalación llegará pronto')
            ->body('Por ahora, abre el invernadero desde tu navegador.')
            ->info()
            ->send();
    }

    protected function getEmailFormComponent(): Component
    {
        /** @var TextInput $campo */
        $campo = parent::getEmailFormComponent();

        return $campo
            ->label('Correo electrónico')
            ->markAsRequired(false)
            ->prefixIcon('inv-mail', isInline: true)
            ->validationMessages([
                'required' => 'Escribe tu correo electrónico.',
                'email' => 'Escribe un correo electrónico válido.',
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $campo */
        $campo = parent::getPasswordFormComponent();

        return $campo
            ->label('Contraseña')
            ->markAsRequired(false)
            ->prefixIcon('inv-lock-keyhole', isInline: true)
            ->inlineSuffix()
            ->validationMessages(['required' => 'Escribe tu contraseña.']);
    }

    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()->label('Recordarme');
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()
            ->label('Iniciar sesión')
            ->icon('inv-arrow-right')
            ->iconPosition(IconPosition::After);
    }
}
