<?php

namespace App\Exceptions;

class PerfilProfesionalException extends \Exception
{
    protected string $codigoError;
    protected array $detalles;

    public function __construct(
        string $message,
        int $code = 400,
        string $codigoError = 'PERFIL_PROFESIONAL_ERROR',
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

class PerfilProfesionalNoEncontradoException extends PerfilProfesionalException
{
    public function __construct(int $perfilProfesionalId)
    {
        parent::__construct(
            'El perfil profesional no existe',
            404,
            'PERFIL_PROFESIONAL_NO_ENCONTRADO',
            ['ppf_id' => $perfilProfesionalId]
        );
    }
}

class PerfilProfesionalDuplicadoException extends PerfilProfesionalException
{
    public function __construct(string $nombre)
    {
        parent::__construct(
            'Ya existe un perfil profesional con ese nombre',
            400,
            'PERFIL_PROFESIONAL_DUPLICADO',
            ['ppf_nombre' => $nombre]
        );
    }
}

class PerfilProfesionalDatosInvalidosException extends PerfilProfesionalException
{
    public function __construct(string $campo, string $regla)
    {
        parent::__construct(
            "El campo {$campo} es inválido",
            400,
            'PERFIL_PROFESIONAL_DATOS_INVALIDOS',
            ['campo' => $campo, 'regla' => $regla]
        );
    }
}
