<?php

namespace App\Models;

class ConexionSolicitud
{

    
    public const ESTADO_PENDIENTE  = 1;
    public const ESTADO_ACEPTADA   = 2;
    public const ESTADO_RECHAZADA  = 3;

    public ?int $sol_id = null;
    public int $remitente_id;
    public int $receptor_id;
    public int $sol_estado = self::ESTADO_PENDIENTE;
    public ?string $sol_mensaje = null;
    public ?string $creado_fecha = null;
    public ?string $actualizado_fecha = null;

    public function __construct(array $datos = [])
    {
        foreach ($datos as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $this->$campo = $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'sol_id'           => $this->sol_id,
            'remitente_id'     => $this->remitente_id,
            'receptor_id'      => $this->receptor_id,
            'sol_estado'       => $this->sol_estado,
            'sol_mensaje'      => $this->sol_mensaje,
            'creado_fecha'     => $this->creado_fecha,
            'actualizado_fecha'=> $this->actualizado_fecha,
        ];
    }
}


//Subir---------------