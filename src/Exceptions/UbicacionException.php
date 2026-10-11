<?php

namespace App\Exceptions;

class UbicacionException extends \Exception
{
    protected string $codigoError;
    protected array $detalles;

    public function __construct(
        string $message,
        int $code = 400,
        string $codigoError = 'UBICACION_ERROR',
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

class PaisNoEncontradoException extends UbicacionException
{
    public function __construct(int $paisId)
    {
        parent::__construct(
            'El país no existe',
            404,
            'PAIS_NO_ENCONTRADO',
            ['pai_id' => $paisId]
        );
    }
}

class DepartamentoNoEncontradoException extends UbicacionException
{
    public function __construct(int $departamentoId)
    {
        parent::__construct(
            'El departamento no existe',
            404,
            'DEPARTAMENTO_NO_ENCONTRADO',
            ['dep_id' => $departamentoId]
        );
    }
}
