<?php

namespace App\Models;

class TokenSesion
{
    public ?int $tok_id = null;
    public int $usu_id;
    public int $dis_id;
    public string $tok_valor;
    public ?string $tok_refresh = null;
    public ?string $tok_refresh_expira = null;
    public string $tok_expira;
    public int $tok_estado = 1;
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
