<?php

namespace App\Exceptions;

class ProyectoException extends \Exception
{
    protected $codigoError;
    protected $detalles;

    public function __construct(string $message = "", int $code = 0, ?\Throwable $previous = null, string $codigoError = "", array $detalles = [])
    {
        parent::__construct($message, $code, $previous);
        $this->codigoError = $codigoError;
        $this->detalles = $detalles;
    }

    public function getCodigoError(): string
    {
        return $this->codigoError;
    }

    public function getDetalles(): array
    {
        return $this->detalles;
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

class TituloDuplicadoException extends ProyectoException
{
    public function __construct(string $titulo, int $usuarioId)
    {
        $message = "Ya tienes un proyecto con el título '{$titulo}'";
        $codigoError = 'PROYECTO_TITULO_DUPLICADO';
        $detalles = [
            'titulo' => $titulo,
            'usuario_id' => $usuarioId
        ];
        
        parent::__construct($message, 400, null, $codigoError, $detalles);
    }
}

class DatosInvalidosException extends ProyectoException
{
    public function __construct(string $campo, string $valor = '', string $regla = '')
    {
        $message = "El campo '{$campo}' es inválido";
        if ($regla) {
            $message .= ". Regla: {$regla}";
        }
        
        $codigoError = 'PROYECTO_DATOS_INVALIDOS';
        $detalles = [
            'campo' => $campo,
            'valor' => $valor,
            'regla' => $regla
        ];
        
        parent::__construct($message, 400, null, $codigoError, $detalles);
    }
}

class UsuarioNoAutorizadoException extends ProyectoException
{
    public function __construct(int $usuarioId, string $accion = 'acceder')
    {
        $message = "No tienes permisos para {$accion} a este proyecto";
        $codigoError = 'PROYECTO_USUARIO_NO_AUTORIZADO';
        $detalles = [
            'usuario_id' => $usuarioId,
            'accion' => $accion
        ];
        
        parent::__construct($message, 403, null, $codigoError, $detalles);
    }
}

class ProyectoNoEncontradoException extends ProyectoException
{
    public function __construct(int $proyectoId)
    {
        $message = "El proyecto con ID {$proyectoId} no fue encontrado";
        $codigoError = 'PROYECTO_NO_ENCONTRADO';
        $detalles = [
            'proyecto_id' => $proyectoId
        ];
        
        parent::__construct($message, 404, null, $codigoError, $detalles);
    }
}

class CiudadNoEncontradaException extends ProyectoException
{
    public function __construct(int $ciudadId)
    {
        $message = "La ciudad con ID {$ciudadId} no existe";
        $codigoError = 'CIUDAD_NO_ENCONTRADA';
        $detalles = [
            'ciudad_id' => $ciudadId
        ];
        
        parent::__construct($message, 400, null, $codigoError, $detalles);
    }
}

class UsuarioInactivoException extends ProyectoException
{
    public function __construct(int $usuarioId)
    {
        $message = "El usuario está inactivo y no puede crear proyectos";
        $codigoError = 'USUARIO_INACTIVO';
        $detalles = [
            'usuario_id' => $usuarioId
        ];
        
        parent::__construct($message, 403, null, $codigoError, $detalles);
    }
}

class CupoInvalidoException extends ProyectoException
{
    public function __construct(string $motivo, array $detalles = [])
    {
        parent::__construct(
            "Configuración de cupos inválida: {$motivo}",
            400,
            null,
            'PROYECTO_CUPO_INVALIDO',
            $detalles
        );
    }
}

class PerfilProfesionalRequeridoException extends ProyectoException
{
    public function __construct(int $ppfId)
    {
        parent::__construct(
            "El perfil profesional {$ppfId} no existe o no está disponible",
            400,
            null,
            'PERFIL_PROFESIONAL_INVALIDO',
            ['ppf_id' => $ppfId]
        );
    }
}

class SocioInvalidoException extends ProyectoException
{
    public function __construct(int $usuarioId, string $motivo, array $detalles = [])
    {
        parent::__construct(
            "No se puede agregar al socio {$usuarioId}: {$motivo}",
            400,
            null,
            'SOCIO_INVALIDO',
            array_merge(['usuario_id' => $usuarioId], $detalles)
        );
    }
}

class PostulacionInvalidaException extends ProyectoException
{
    public function __construct(string $motivo, array $detalles = [])
    {
        parent::__construct(
            "No se puede completar la postulación: {$motivo}",
            400,
            null,
            'POSTULACION_INVALIDA',
            $detalles
        );
    }
}

class ChatException extends ProyectoException
{
    public function __construct(string $motivo, int $codigo = 400, array $detalles = [])
    {
        parent::__construct(
            "Error en el chat: {$motivo}",
            $codigo,
            null,
            'CHAT_ERROR',
            $detalles
        );
    }
}

class VerificacionRequeridaException extends ProyectoException
{
    public function __construct(string $motivo = 'Verificación de email requerida', array $detalles = [])
    {
        parent::__construct(
            "Verificación requerida: {$motivo}",
            403,
            null,
            'VERIFICACION_REQUERIDA',
            $detalles
        );
    }
}

class CodigoOtpInvalidoException extends ProyectoException
{
    public function __construct(string $motivo = 'Código OTP inválido', array $detalles = [])
    {
        parent::__construct(
            "Código OTP inválido: {$motivo}",
            400,
            null,
            'CODIGO_OTP_INVALIDO',
            $detalles
        );
    }
}

class CodigoOtpExpiradoException extends ProyectoException
{
    public function __construct(string $motivo = 'Código OTP expirado', array $detalles = [])
    {
        parent::__construct(
            "Código OTP expirado: {$motivo}",
            400,
            null,
            'CODIGO_OTP_EXPIRADO',
            $detalles
        );
    }
}
