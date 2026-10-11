<?php

namespace App\Models;

class ProyectoAccion
{
    public ?int $pro_acc_id = null;
    public int $pro_id;
    public string $pro_acc_descripcion;
    public int $pro_acc_estado = 0;
    public ?string $creado_fecha = null;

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
        if (isset($datos['pro_acc_estado'])) {
            $this->pro_acc_estado = (int) $datos['pro_acc_estado'];
        }
    }

    public function toArray(): array
    {
        return [
            'pro_acc_id' => $this->pro_acc_id,
            'pro_id' => $this->pro_id,
            'pro_acc_descripcion' => $this->pro_acc_descripcion,
            'pro_acc_estado' => $this->pro_acc_estado,
            'creado_fecha' => $this->creado_fecha,
        ];
    }
}
