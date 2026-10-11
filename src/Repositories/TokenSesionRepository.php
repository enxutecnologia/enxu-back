<?php

namespace App\Repositories;

use App\Models\TokenSesion;
use App\Utils\Database;
use PDO;

class TokenSesionRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(
        int $usuarioId,
        int $dispositivoId,
        string $token,
        string $fechaExpira,
        string $refreshToken,
        string $refreshExpira
    ): int
    {
        $sql = "INSERT INTO token_sesion (usu_id, dis_id, tok_valor, tok_refresh, tok_expira, tok_refresh_expira, creado_fecha) 
                VALUES (:usu_id, :dis_id, :token, :refresh_token, :expira, :refresh_expira, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $usuarioId,
            'dis_id' => $dispositivoId,
            'token' => $token,
            'refresh_token' => $refreshToken,
            'expira' => $fechaExpira,
            'refresh_expira' => $refreshExpira
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function buscarPorToken(string $token): ?TokenSesion
    {
        $sql = "SELECT * FROM token_sesion 
                WHERE tok_valor = :token AND tok_estado = 1 AND tok_expira > NOW() 
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token' => $token]);
        $datos = $stmt->fetch();

        if (!$datos) {
            return null;
        }

        return new TokenSesion($datos);
    }

    public function buscarPorRefresh(string $refreshToken): ?TokenSesion
    {
        $sql = "SELECT * FROM token_sesion 
                WHERE tok_refresh = :token AND tok_estado = 1 AND tok_refresh_expira > NOW() 
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token' => $refreshToken]);
        $datos = $stmt->fetch();

        if (!$datos) {
            return null;
        }

        return new TokenSesion($datos);
    }

    public function actualizarTokens(
        int $tokenId,
        string $nuevoAccessToken,
        string $nuevaFechaExpira,
        string $nuevoRefreshToken,
        string $nuevaFechaRefresh
    ): bool {
        $sql = "UPDATE token_sesion
                SET tok_valor = :access,
                    tok_expira = :expira,
                    tok_refresh = :refresh,
                    tok_refresh_expira = :refresh_expira,
                    actualizado_fecha = NOW()
                WHERE tok_id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'access' => $nuevoAccessToken,
            'expira' => $nuevaFechaExpira,
            'refresh' => $nuevoRefreshToken,
            'refresh_expira' => $nuevaFechaRefresh,
            'id' => $tokenId
        ]);
    }

    public function invalidar(string $token): bool
    {
        $sql = "UPDATE token_sesion SET tok_estado = 0 WHERE tok_valor = :token";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['token' => $token]);
    }
}
