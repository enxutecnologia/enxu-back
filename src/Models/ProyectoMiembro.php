<?php

namespace App\Models;

class ProyectoMiembro
{
    public ?int $pm_id = null;
    public int $pro_id;
    public int $usu_id;
    public ?int $hab_id = null;
    public string $pm_tipo = 'socio';
    public ?int $ppu_id = null;
    public int $pm_estado = 1;
    public ?string $pm_fecha_ingreso = null;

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
                $this->$campo = $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'pm_id' => $this->pm_id,
            'pro_id' => $this->pro_id,
            'usu_id' => $this->usu_id,
            'hab_id' => $this->hab_id,
            'pm_tipo' => $this->pm_tipo,
            'ppu_id' => $this->ppu_id,
            'pm_estado' => $this->pm_estado,
            'pm_fecha_ingreso' => $this->pm_fecha_ingreso,
        ];
    }
}
