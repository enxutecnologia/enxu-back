<?php

namespace App\Models;

use App\Core\CatalogoCv;

/**
 * Idioma del CV (tabla perfil_cv_idioma).
 */
class CvIdioma
{
    public ?int $pci_id = null;
    public int $per_id;
    public string $pci_idioma = '';
    public string $pci_nivel = '';

    public function __construct(array $datos = [])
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
            'id' => $this->pci_id,
            'idioma' => $this->pci_idioma,
            'idioma_etiqueta' => CatalogoCv::IDIOMAS[$this->pci_idioma] ?? $this->pci_idioma,
            'nivel' => $this->pci_nivel,
            'nivel_etiqueta' => CatalogoCv::NIVELES[$this->pci_nivel] ?? $this->pci_nivel,
        ];
    }
}
