<?php

namespace App\Exceptions;

class PerfilHabilidadException extends \Exception
{
    protected string $codigoError;
    protected array $detalles;

    public function __construct(
        string $message,
        int $code = 400,
        string $codigoError = 'PERFIL_HABILIDAD_ERROR',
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

class PerfilNoConfiguradoException extends PerfilHabilidadException
{
    public function __construct()
    {
        parent::__construct(
            'Debes completar tu perfil profesional antes de gestionar habilidades',
            400,
            'PERFIL_NO_CONFIGURADO'
        );
    }
}

class HabilidadInvalidaException extends PerfilHabilidadException
{
    public function __construct(string $detalle)
    {
        parent::__construct(
            'Las habilidades proporcionadas no son válidas',
            422,
            'HABILIDAD_INVALIDA',
            ['detalle' => $detalle]
        );
    }
}
