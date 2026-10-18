<?php

namespace App\Services;

use App\Exceptions\PasswordInvalidaException;
use App\Exceptions\TokenExpiradoException;
use App\Exceptions\TokenInvalidoException;
use App\Exceptions\UsuarioNoEncontradoException;
use App\Models\RecuperacionPassword;
use App\Repositories\RecuperacionPasswordRepository;
use App\Repositories\UsuarioRepository;
use App\Utils\TokenGenerator;

class RecuperacionPasswordService
{
    private RecuperacionPasswordRepository $recuperacionRepo;
    private UsuarioRepository $usuarioRepo;
    private int $ttl;

    public function __construct()
    {
        $this->recuperacionRepo = new RecuperacionPasswordRepository();
        $this->usuarioRepo = new UsuarioRepository();
        $this->ttl = (int)($_ENV['PASSWORD_RESET_TTL'] ?? 3600);
    }

    public function solicitarRecuperacion(string $email): void
    {
        $usuario = $this->usuarioRepo->buscarPorEmail($email);

        if (!$usuario || $usuario->usu_estado != 1) {
            throw new UsuarioNoEncontradoException($email);
        }

        $this->recuperacionRepo->invalidarTokensActivos($usuario->usu_id);

        $token = TokenGenerator::generar();
        $expira = TokenGenerator::calcularExpiracion($this->ttl);

        $recuperacion = new RecuperacionPassword([
            'usu_id' => $usuario->usu_id,
            'rec_token' => $token,
            'rec_expira' => $expira,
            'rec_estado' => 0,
        ]);

        $this->recuperacionRepo->crear($recuperacion);

        // Enviar email de recuperación
        try {
            $emailService = new EmailService();
            $frontendUrl = $_ENV['FRONTEND_URL'] ?? 'https://enxu.app';
            $enlace = rtrim($frontendUrl, '/') . '/recuperar?token=' . urlencode($token);
            $minutos = (int)($this->ttl / 60);
            $emailService->enviarRecuperacionPassword($usuario->usu_email, $enlace, $minutos);
        } catch (\Throwable $e) {
            error_log('No se pudo enviar el email de recuperación: ' . $e->getMessage());
        }
    }

    public function validarToken(string $token): RecuperacionPassword
    {
        $recuperacion = $this->recuperacionRepo->buscarPorToken($token);

        if (!$recuperacion) {
            throw new TokenInvalidoException();
        }

        if ($recuperacion->estaUsado()) {
            throw new TokenInvalidoException();
        }

        if ($recuperacion->isExpirado()) {
            throw new TokenExpiradoException($recuperacion->rec_expira);
        }

        return $recuperacion;
    }

    public function restablecerPassword(string $token, string $password, string $confirmacion): void
    {
        if (empty($password) || strlen($password) < 8) {
            throw new PasswordInvalidaException('La contraseña debe tener al menos 8 caracteres');
        }

        if ($password !== $confirmacion) {
            throw new PasswordInvalidaException('Las contraseñas no coinciden');
        }

        $recuperacion = $this->validarToken($token);

        $hash = password_hash($password, PASSWORD_BCRYPT);

        $this->usuarioRepo->actualizarPassword($recuperacion->usu_id, $hash);
        $this->recuperacionRepo->marcarUsado($recuperacion->rec_id);

        // Abrir el enlace que llegó al correo demuestra que el correo es suyo
        $usuario = $this->usuarioRepo->buscarPorId($recuperacion->usu_id);
        if ($usuario && !$usuario->usu_verificado) {
            $this->usuarioRepo->marcarComoVerificado($usuario->usu_id);
        }
    }
}
