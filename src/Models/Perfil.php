<?php

namespace App\Models;

class Perfil
{
    public ?int $per_id = null;
    public int $usu_id;
    public ?string $per_nombres = null;
    public ?string $per_ape_paterno = null;
    public ?string $per_ape_materno = null;
    public ?string $per_genero = null;
    public ?string $per_empresa = null;
    public ?int $ppf_id = null;
    public string $per_idioma = 'es';
    public string $per_tema = 'claro';
    public int $per_estado = 1;
    public ?string $per_titulo = null;
    public ?string $per_descripcion = null;
    public ?string $per_imagen = null;
    public ?int $per_remoto = null;
    public ?int $per_disponibilidad = null;
    public ?string $per_objetivo = null;
    public ?string $per_sectores = null;
    public ?int $per_horas_semana = null;
    public ?string $per_linkedin = null;
    public ?string $per_computrabajo = null;
    public ?int $ciu_id = null;
    public ?string $creado_fecha = null;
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

    public function sectoresComoLista(): array
    {
        if (!$this->per_sectores) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->per_sectores))));
    }

    public function toArray(): array
    {
        return [
            'per_id' => $this->per_id,
            'usu_id' => $this->usu_id,
            'per_nombres' => $this->per_nombres,
            'per_ape_paterno' => $this->per_ape_paterno,
            'per_ape_materno' => $this->per_ape_materno,
            'per_genero' => $this->per_genero,
            'per_empresa' => $this->per_empresa,
            'ppf_id' => $this->ppf_id,
            'per_idioma' => $this->per_idioma,
            'per_tema' => $this->per_tema,
            'per_titulo' => $this->per_titulo,
            'per_descripcion' => $this->per_descripcion,
            'per_imagen' => $this->per_imagen,
            'per_remoto' => $this->per_remoto,
            'per_disponibilidad' => $this->per_disponibilidad,
            'per_objetivo' => $this->per_objetivo,
            'per_sectores' => $this->sectoresComoLista(),
            'per_horas_semana' => $this->per_horas_semana,
            'per_linkedin' => $this->per_linkedin,
            'per_computrabajo' => $this->per_computrabajo,
            'ciu_id' => $this->ciu_id,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }
}
