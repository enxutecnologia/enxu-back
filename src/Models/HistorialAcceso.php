<?php

namespace App\Models;

class HistorialAcceso
{
    public ?int $his_id = null;
    public int $usu_id;
    public ?int $dis_id = null;
    public string $his_login;
    public ?string $his_logout = null;
    public ?string $his_ip = null;
    public ?string $his_resultado = null;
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
