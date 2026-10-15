<?php

namespace App\Models;

class ProyectoPostulacion
{
    public const ESTADO_PENDIENTE     = 1;
    public const ESTADO_ACEPTADO      = 2;
    public const ESTADO_RECHAZADO     = 3;
    public const ESTADO_DESCONECTADO  = 4;

    public ?int $ppo_id = null;
    public int $pro_id;
    public int $usu_id;
    public ?int $hab_id = null;
    public string $ppo_tipo = 'socio';
    public ?int $ppu_id = null;
    public ?string $ppo_mensaje = null;
    public ?string $ppo_monto = null;
    public int $ppo_estado = self::ESTADO_PENDIENTE;
    public ?string $ppo_fecha = null;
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
                $esTexto = in_array($campo, ['ppo_tipo', 'ppo_mensaje', 'ppo_monto'], true);
                $this->$campo = !$esTexto && is_numeric($valor) ? (int)$valor : $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'ppo_id' => $this->ppo_id,
            'pro_id' => $this->pro_id,
            'usu_id' => $this->usu_id,
            'hab_id' => $this->hab_id,
            'ppo_tipo' => $this->ppo_tipo,
            'ppu_id' => $this->ppu_id,
            'ppo_mensaje' => $this->ppo_mensaje,
            'ppo_monto' => $this->ppo_monto,
            'ppo_estado' => $this->ppo_estado,
            'ppo_fecha' => $this->ppo_fecha,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha,
        ];
    }
}
