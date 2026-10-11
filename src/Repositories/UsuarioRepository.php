<?php

namespace App\Repositories;

use App\Models\Usuario;
use App\Utils\Database;
use PDO;

class UsuarioRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function buscarPorEmail(string $email): ?Usuario
    {
        $sql = "SELECT * FROM usuario WHERE usu_email = :email LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        
        $datos = $stmt->fetch();
        
        if (!$datos) {
            return null;
        }
        
        return new Usuario($datos);
    }

    public function buscarPorId(int $usuarioId): ?Usuario
    {
        $sql = "SELECT * FROM usuario WHERE usu_id = :usu_id LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);
        
        $datos = $stmt->fetch();
        
        if (!$datos) {
            return null;
        }
        
        return new Usuario($datos);
    }

    public function crear(Usuario $usuario): int
    {
        $sql = "INSERT INTO usuario (usu_email, usu_password, usu_estado, usu_verificado, usu_metodo_verificacion, creado_fecha) 
                VALUES (:email, :password, :estado, :verificado, :metodo, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'email' => $usuario->usu_email,
            'password' => $usuario->usu_password,
            'estado' => $usuario->usu_estado,
            'verificado' => $usuario->usu_verificado,
            'metodo' => $usuario->usu_metodo_verificacion
        ]);
        
        return (int)$this->db->lastInsertId();
    }

    public function buscarOCrearPorGoogle(string $email, string $googleId): Usuario
    {
        return $this->buscarOCrearPorSocial('google', $email, $googleId);
    }

    public function buscarOCrearPorFacebook(string $email, string $facebookId): Usuario
    {
        return $this->buscarOCrearPorSocial('facebook', $email, $facebookId);
    }

    private function buscarOCrearPorSocial(string $proveedor, string $email, string $idExterno): Usuario
    {
        $sql = "SELECT u.* FROM usuario u 
                INNER JOIN login_social ls ON u.usu_id = ls.usu_id 
                WHERE ls.soc_proveedor = :proveedor AND ls.soc_id_externo = :id_externo LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'proveedor' => $proveedor,
            'id_externo' => $idExterno
        ]);
        $datos = $stmt->fetch();
        
        if ($datos) {
            return new Usuario($datos);
        }
        
        // Si no existe, crear usuario
        $usuario = new Usuario();
        $usuario->usu_email = $email;
        $usuario->usu_password = password_hash(uniqid(), PASSWORD_BCRYPT);
        $usuario->usu_estado = 1;
        $usuario->usu_verificado = 1;
        $usuario->usu_metodo_verificacion = $proveedor;
        
        $usuarioId = $this->crear($usuario);
        $usuario->usu_id = $usuarioId;
        
        $sqlSocial = "INSERT INTO login_social (usu_id, soc_proveedor, soc_id_externo, soc_email, creado_fecha) 
                      VALUES (:usu_id, :proveedor, :id_externo, :email, NOW())";
        
        $stmtSocial = $this->db->prepare($sqlSocial);
        $stmtSocial->execute([
            'usu_id' => $usuarioId,
            'proveedor' => $proveedor,
            'id_externo' => $idExterno,
            'email' => $email
        ]);
        
        return $usuario;
    }

    public function actualizarPassword(int $usuarioId, string $passwordHash): bool
    {
        $sql = "UPDATE usuario SET usu_password = :password, actualizado_fecha = NOW() WHERE usu_id = :usu_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'password' => $passwordHash,
            'usu_id' => $usuarioId
        ]);
    }

    public function obtenerPorId(int $usuarioId): ?Usuario
    {
        return $this->buscarPorId($usuarioId);
    }

    public function marcarComoVerificado(int $usuarioId): bool
    {
        $sql = "UPDATE usuario SET usu_verificado = 1, usu_metodo_verificacion = 'EMAIL', actualizado_fecha = NOW() WHERE usu_id = :usu_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['usu_id' => $usuarioId]);
    }
}
