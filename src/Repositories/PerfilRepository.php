<?php

namespace App\Repositories;

use App\Models\Perfil;
use App\Utils\Database;
use PDO;

class PerfilRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function obtenerPorUsuario(int $usuarioId): ?Perfil
    {
        $sql = "SELECT * FROM perfil WHERE usu_id = :usu_id LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);
        
        $datos = $stmt->fetch();
        
        if (!$datos) {
            return null;
        }
        
        return new Perfil($datos);
    }

    public function crear(Perfil $perfil): int
    {
        $sql = "INSERT INTO perfil (usu_id, per_nombres, per_ape_paterno, per_ape_materno, per_genero, 
                per_empresa, ppf_id, per_idioma, per_tema, per_titulo, per_descripcion, per_imagen, 
                per_remoto, per_disponibilidad, per_objetivo, per_sectores, per_horas_semana, per_linkedin, per_computrabajo, ciu_id, creado_fecha) 
                VALUES (:usu_id, :nombres, :ape_paterno, :ape_materno, :genero, :empresa, :ppf_id, 
                :idioma, :tema, :titulo, :descripcion, :imagen, :remoto, :disponibilidad, :objetivo, :sectores, :horas_semana, :linkedin, :computrabajo, :ciu_id, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $perfil->usu_id,
            'nombres' => $perfil->per_nombres,
            'ape_paterno' => $perfil->per_ape_paterno,
            'ape_materno' => $perfil->per_ape_materno,
            'genero' => $perfil->per_genero,
            'empresa' => $perfil->per_empresa,
            'ppf_id' => $perfil->ppf_id,
            'idioma' => $perfil->per_idioma,
            'tema' => $perfil->per_tema,
            'titulo' => $perfil->per_titulo,
            'descripcion' => $perfil->per_descripcion,
            'imagen' => $perfil->per_imagen,
            'remoto' => $perfil->per_remoto,
            'disponibilidad' => $perfil->per_disponibilidad,
            'objetivo' => $perfil->per_objetivo,
            'sectores' => $perfil->per_sectores,
            'horas_semana' => $perfil->per_horas_semana,
            'linkedin' => $perfil->per_linkedin,
            'computrabajo' => $perfil->per_computrabajo,
            'ciu_id' => $perfil->ciu_id
        ]);
        
        return (int)$this->db->lastInsertId();
    }

    public function actualizar(Perfil $perfil): bool
    {
        $sql = "UPDATE perfil SET 
                per_nombres = :nombres, per_ape_paterno = :ape_paterno, per_ape_materno = :ape_materno, 
                per_genero = :genero, per_empresa = :empresa, ppf_id = :ppf_id, per_idioma = :idioma, 
                per_tema = :tema, per_titulo = :titulo, per_descripcion = :descripcion, per_imagen = :imagen, 
                per_remoto = :remoto, per_disponibilidad = :disponibilidad, per_objetivo = :objetivo,
                per_sectores = :sectores, per_horas_semana = :horas_semana, per_linkedin = :linkedin, per_computrabajo = :computrabajo, ciu_id = :ciu_id, 
                actualizado_fecha = NOW() 
                WHERE per_id = :per_id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'per_id' => $perfil->per_id,
            'nombres' => $perfil->per_nombres,
            'ape_paterno' => $perfil->per_ape_paterno,
            'ape_materno' => $perfil->per_ape_materno,
            'genero' => $perfil->per_genero,
            'empresa' => $perfil->per_empresa,
            'ppf_id' => $perfil->ppf_id,
            'idioma' => $perfil->per_idioma,
            'tema' => $perfil->per_tema,
            'titulo' => $perfil->per_titulo,
            'descripcion' => $perfil->per_descripcion,
            'imagen' => $perfil->per_imagen,
            'remoto' => $perfil->per_remoto,
            'disponibilidad' => $perfil->per_disponibilidad,
            'objetivo' => $perfil->per_objetivo,
            'sectores' => $perfil->per_sectores,
            'horas_semana' => $perfil->per_horas_semana,
            'linkedin' => $perfil->per_linkedin,
            'computrabajo' => $perfil->per_computrabajo,
            'ciu_id' => $perfil->ciu_id
        ]);
    }
}
