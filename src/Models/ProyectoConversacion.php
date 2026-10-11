<?php

namespace App\Models;

class ProyectoConversacion
{
    public const ESTADO_ACTIVO = 1;
    public const ESTADO_CERRADO = 0;

    public ?int $pc_id = null;
    public ?int $pro_id = null;
    public int $creador_id;
    public int $socio_id;
    public int $pc_estado = self::ESTADO_ACTIVO;
    public ?string $pc_ultimo_mensaje = null;
    public ?int $pc_ultimo_mensaje_tipo = null;
    public ?string $pc_ultimo_mensaje_fecha = null;
    public ?int $creado_por = null;
    public ?string $creado_fecha = null;
    public ?int $actualizado_por = null;
    public ?string $actualizado_fecha = null;

    public function __construct(array $datos = [])
    {
        if (!empty($datos)) {
            $this->cargarDatos($datos);
        }
    }

    private function cargarDatos(array $datos): void
    {
        foreach ($datos as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $this->$campo = is_numeric($valor) ? (int)$valor : $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'pc_id' => $this->pc_id,
            'pro_id' => $this->pro_id,
            'creador_id' => $this->creador_id,
            'socio_id' => $this->socio_id,
            'pc_estado' => $this->pc_estado,
            'pc_ultimo_mensaje' => $this->pc_ultimo_mensaje,
            'pc_ultimo_mensaje_tipo' => $this->pc_ultimo_mensaje_tipo,
            'pc_ultimo_mensaje_fecha' => $this->pc_ultimo_mensaje_fecha,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha,
        ];
    }
}

//Subir Gerson Validacion de campo null en el prod_id para evitar error al crear una conversacion sin proyecto asociado