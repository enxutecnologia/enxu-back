<?php

namespace App\Models;

class Dispositivo
{
    public ?int $dis_id = null;
    public int $usu_id;
    public string $dis_uuid;
    public ?string $dis_sistema = null;
    public ?string $dis_modelo = null;
    public ?string $dis_ultima_actividad = null;
    public int $dis_estado = 1;
    public ?string $creado_fecha = null;

    public function __construct(array $datos = [])
    {
        if (!empty($datos)) {
            foreach ($datos as $campo => $valor) {
                if (property_exists($this, $campo)) {
                    $this->$campo = $valor;
                }
            }
        }
    }
}
