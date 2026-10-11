<?php

namespace App\Exceptions;

class PasswordResetException extends \Exception
{
    protected string $codigoError;
    protected array $detalles;

    public function __construct(
        string $message,
        int $code = 400,
        string $codigoError = 'PASSWORD_RESET_ERROR',
        array $detalles = []
    ) {
        parent::__construct($message, $code);
        $this->codigoError = $codigoError;
        $this->detalles = $detalles;
    }

    public function toArray(): array
    {
        return [
            'mensaje' => $this->getMessage(),
            'codigo_error' => $this->codigoError,
            'detalles' => $this->detalles,
            'codigo_http' => $this->getCode()
        ];
    }
}

class TokenInvalidoException extends PasswordResetException
{
    public function __construct()
    {
        parent::__construct(
            'El token de recuperación es inválido',
            404,
            'PASSWORD_TOKEN_INVALIDO'
        );
    }
}

class TokenExpiradoException extends PasswordResetException
{
    public function __construct(string $expira)
    {
        parent::__construct(
            'El token de recuperación ha expirado',
            410,
            'PASSWORD_TOKEN_EXPIRADO',
            ['expira' => $expira]
        );
    }
}

class UsuarioNoEncontradoException extends PasswordResetException
{
    public function __construct(string $email)
    {
        parent::__construct(
            'No existe un usuario con el email proporcionado',
            404,
            'PASSWORD_USUARIO_NO_ENCONTRADO',
            ['email' => $email]
        );
    }
}

class PasswordInvalidaException extends PasswordResetException
{
    public function __construct(string $motivo)
    {
        parent::__construct(
            'La contraseña proporcionada no cumple los requisitos',
            422,
            'PASSWORD_INVALIDA',
            ['motivo' => $motivo]
        );
    }
}
