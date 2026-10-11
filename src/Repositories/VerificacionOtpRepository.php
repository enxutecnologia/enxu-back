<?php

namespace App\Repositories;

use App\Models\VerificacionOtp;
use App\Utils\Database;
use PDO;

class VerificacionOtpRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(int $usuarioId, string $codigo, string $tipo = 'REGISTRO', int $minutosExpiracion = 10): VerificacionOtp
    {
        $fechaExpira = date('Y-m-d H:i:s', time() + ($minutosExpiracion * 60));
        
        $sql = "INSERT INTO verificacion_otp (usu_id, vot_codigo, vot_tipo, vot_expira) 
                VALUES (:usu_id, :codigo, :tipo, :expira)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':usu_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindParam(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->bindParam(':expira', $fechaExpira, PDO::PARAM_STR);
        
        $stmt->execute();
        
        $id = $this->db->lastInsertId();
        return $this->obtenerPorId($id);
    }

    public function obtenerPorId(int $id): ?VerificacionOtp
    {
        $sql = "SELECT * FROM verificacion_otp WHERE vot_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $datos = $stmt->fetch(PDO::FETCH_ASSOC);
        return $datos ? new VerificacionOtp($datos) : null;
    }

    public function obtenerPorCodigoYUsuario(string $codigo, int $usuarioId, string $tipo = 'REGISTRO'): ?VerificacionOtp
    {
        $sql = "SELECT * FROM verificacion_otp 
                WHERE vot_codigo = :codigo 
                AND usu_id = :usuario_id 
                AND vot_tipo = :tipo 
                AND vot_usado = 0 
                ORDER BY creado_fecha DESC 
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->execute();
        
        $datos = $stmt->fetch(PDO::FETCH_ASSOC);
        return $datos ? new VerificacionOtp($datos) : null;
    }

    public function obtenerUltimoPorUsuario(int $usuarioId, string $tipo = 'REGISTRO'): ?VerificacionOtp
    {
        $sql = "SELECT * FROM verificacion_otp 
                WHERE usu_id = :usuario_id 
                AND vot_tipo = :tipo 
                ORDER BY creado_fecha DESC 
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->execute();
        
        $datos = $stmt->fetch(PDO::FETCH_ASSOC);
        return $datos ? new VerificacionOtp($datos) : null;
    }

    public function incrementarIntentos(int $id): bool
    {
        $sql = "UPDATE verificacion_otp 
                SET vot_intentos = vot_intentos + 1 
                WHERE vot_id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function marcarComoUsado(int $id): bool
    {
        $sql = "UPDATE verificacion_otp 
                SET vot_usado = 1 
                WHERE vot_id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function invalidarCodigosPrevios(int $usuarioId, string $tipo = 'REGISTRO'): bool
    {
        $sql = "UPDATE verificacion_otp 
                SET vot_usado = 1 
                WHERE usu_id = :usuario_id 
                AND vot_tipo = :tipo 
                AND vot_usado = 0";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        
        return $stmt->execute();
    }

    public function limpiarCodigosExpirados(): int
    {
        $sql = "DELETE FROM verificacion_otp 
                WHERE vot_expira < NOW() 
                OR vot_usado = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->rowCount();
    }
}
