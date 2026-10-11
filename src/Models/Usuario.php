<?php

namespace App\Models;

class Usuario
{
    public ?int $usu_id = null;
    public string $usu_email;
    public string $usu_password;
    public int $usu_estado = 1;
    public int $usu_verificado = 0;
    public ?string $usu_metodo_verificacion = null;
    public ?string $usu_ultimo_login = null;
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
                $this->$campo = $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'usu_id' => $this->usu_id,
            'usu_email' => $this->usu_email,
            'usu_estado' => $this->usu_estado,
            'usu_verificado' => $this->usu_verificado,
            'usu_metodo_verificacion' => $this->usu_metodo_verificacion,
            'usu_ultimo_login' => $this->usu_ultimo_login,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }
}
