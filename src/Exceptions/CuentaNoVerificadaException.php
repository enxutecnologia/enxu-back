<?php

namespace App\Exceptions;

/**
 * Login con contraseña correcta, pero la cuenta aún no confirmó su correo.
 * La app usa codigo_error = CUENTA_NO_VERIFICADA para abrir la pantalla del código.
 */
class CuentaNoVerificadaException extends \Exception
{
    private string $email;
    private bool $otpEnviado;

    public function __construct(string $email, bool $otpEnviado)
    {
        parent::__construct(
            $otpEnviado
                ? 'Verifica tu correo. Te enviamos un código.'
                : 'Verifica tu correo. Pide un código nuevo.',
            403
        );
        $this->email = $email;
        $this->otpEnviado = $otpEnviado;
    }

    public function toArray(): array
    {
        return [
            'codigo_error' => 'CUENTA_NO_VERIFICADA',
            'email' => $this->email,
            'otp_enviado' => $this->otpEnviado,
        ];
    }
}
