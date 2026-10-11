<?php

namespace App\Models;

class RecuperacionPassword
{
    public ?int $rec_id = null;
    public int $usu_id;
    public string $rec_token;
    public string $rec_expira;
    public int $rec_estado = 0;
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
    }

    public function isExpirado(): bool
    {
        return strtotime($this->rec_expira) <= time();
    }

    public function estaUsado(): bool
    {
        return (int)$this->rec_estado === 1;
    }

    public function marcarUsado(): void
    {
        $this->rec_estado = 1;
    }

    public function toArray(): array
    {
        return [
            'rec_id' => $this->rec_id,
            'usu_id' => $this->usu_id,
            'rec_token' => $this->rec_token,
            'rec_expira' => $this->rec_expira,
            'rec_estado' => $this->rec_estado,
            'creado_fecha' => $this->creado_fecha,
        ];
    }
}
