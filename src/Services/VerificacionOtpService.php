<?php

namespace App\Services;

use App\Models\VerificacionOtp;
use App\Repositories\VerificacionOtpRepository;
use App\Repositories\UsuarioRepository;
use App\Services\EmailService;
use Exception;

class VerificacionOtpService
{
    private VerificacionOtpRepository $otpRepo;
    private UsuarioRepository $usuarioRepo;
    private EmailService $emailService;

    public function __construct()
    {
        $this->otpRepo = new VerificacionOtpRepository();
        $this->usuarioRepo = new UsuarioRepository();
        $this->emailService = new EmailService();
    }

    /**
     * Como generarYEnviarCodigo, pero si ya se envió un código vigente hace menos
     * de 60 segundos no manda otro (evita correos repetidos si el usuario insiste).
     */
    public function enviarCodigoSiNoHayReciente(int $usuarioId, string $tipo = 'REGISTRO'): array
    {
        $ultimo = $this->otpRepo->obtenerUltimoPorUsuario($usuarioId, $tipo);

        $esReciente = $ultimo
            && !$ultimo->estaUsado()
            && !$ultimo->estaExpirado()
            && time() - strtotime($ultimo->creado_fecha) < 60;

        if (!$esReciente) {
            return $this->generarYEnviarCodigo($usuarioId, $tipo);
        }

        $usuario = $this->usuarioRepo->obtenerPorId($usuarioId);

        return [
            'codigo_generado' => false,
            'email_enviado' => true,
            'expira_en_minutos' => max(1, (int)ceil((strtotime($ultimo->vot_expira) - time()) / 60)),
            'email_destino' => $usuario ? $this->enmascararEmail($usuario->usu_email) : null
        ];
    }

    public function generarYEnviarCodigo(int $usuarioId, string $tipo = 'REGISTRO'): array
    {
        $usuario = $this->usuarioRepo->obtenerPorId($usuarioId);
        if (!$usuario) {
            throw new Exception('Usuario no encontrado');
        }

        // Invalidar códigos previos
        $this->otpRepo->invalidarCodigosPrevios($usuarioId, $tipo);

        // Generar nuevo código
        $codigo = $this->generarCodigoOtp();
        $minutosExpiracion = (int)($_ENV['OTP_EXPIRATION_MINUTES'] ?? 10);

        // Crear registro en BD
        $otp = $this->otpRepo->crear($usuarioId, $codigo, $tipo, $minutosExpiracion);

        // Enviar por email
        $emailEnviado = $this->emailService->enviarCodigoVerificacion($usuario->usu_email, $codigo);

        if (!$emailEnviado) {
            throw new Exception('Error enviando el código por email');
        }

        return [
            'codigo_generado' => true,
            'email_enviado' => $emailEnviado,
            'expira_en_minutos' => $minutosExpiracion,
            'email_destino' => $this->enmascararEmail($usuario->usu_email)
        ];
    }

    public function verificarCodigo(string $email, string $codigo, string $tipo = 'REGISTRO'): array
    {
        $usuario = $this->usuarioRepo->buscarPorEmail($email);
        if (!$usuario) {
            throw new Exception('Usuario no encontrado');
        }

        $otp = $this->otpRepo->obtenerPorCodigoYUsuario($codigo, $usuario->usu_id, $tipo);
        if (!$otp) {
            throw new Exception('Código inválido o no encontrado');
        }

        // Verificar si está expirado
        if ($otp->estaExpirado()) {
            throw new Exception('El código ha expirado. Solicita uno nuevo');
        }

        // Verificar si ya fue usado
        if ($otp->estaUsado()) {
            throw new Exception('Este código ya fue utilizado');
        }

        // Verificar intentos
        if (!$otp->puedeIntentar()) {
            throw new Exception('Máximo número de intentos alcanzado. Solicita un nuevo código');
        }

        // Verificar el código
        if ($otp->vot_codigo !== $codigo) {
            $this->otpRepo->incrementarIntentos($otp->vot_id);
            throw new Exception('Código incorrecto');
        }

        // Marcar como usado
        $this->otpRepo->marcarComoUsado($otp->vot_id);

        // Si es verificación de registro, marcar usuario como verificado
        if ($tipo === 'REGISTRO') {
            $this->usuarioRepo->marcarComoVerificado($usuario->usu_id);
        }

        return [
            'verificacion_exitosa' => true,
            'usuario_id' => $usuario->usu_id,
            'tipo_verificacion' => $tipo,
            'fecha_verificacion' => date('Y-m-d H:i:s')
        ];
    }

    public function reenviarCodigo(string $email, string $tipo = 'REGISTRO'): array
    {
        $usuario = $this->usuarioRepo->buscarPorEmail($email);
        if (!$usuario) {
            throw new Exception('Usuario no encontrado');
        }

        // Verificar rate limiting (1 reenvío por minuto)
        $ultimoOtp = $this->otpRepo->obtenerUltimoPorUsuario($usuario->usu_id, $tipo);
        if ($ultimoOtp) {
            $tiempoTranscurrido = time() - strtotime($ultimoOtp->creado_fecha);
            if ($tiempoTranscurrido < 60) {
                $segundosRestantes = 60 - $tiempoTranscurrido;
                throw new Exception("Debes esperar {$segundosRestantes} segundos antes de solicitar otro código");
            }
        }

        return $this->generarYEnviarCodigo($usuario->usu_id, $tipo);
    }

    public function validarUsuarioVerificado(int $usuarioId): bool
    {
        $usuario = $this->usuarioRepo->obtenerPorId($usuarioId);
        return $usuario && $usuario->usu_verificado;
    }

    private function generarCodigoOtp(): string
    {
        return str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function enmascararEmail(string $email): string
    {
        $partes = explode('@', $email);
        if (count($partes) !== 2) {
            return $email;
        }

        $usuario = $partes[0];
        $dominio = $partes[1];

        if (strlen($usuario) <= 2) {
            return $email;
        }

        $usuarioEnmascarado = substr($usuario, 0, 2) . str_repeat('*', strlen($usuario) - 2);
        return $usuarioEnmascarado . '@' . $dominio;
    }

    public function limpiarCodigosExpirados(): int
    {
        return $this->otpRepo->limpiarCodigosExpirados();
    }

    public function obtenerEstadisticas(): array
    {
        // Esta función podría expandirse para obtener estadísticas de uso
        return [
            'codigos_limpiados' => $this->limpiarCodigosExpirados(),
            'configuracion_email' => $this->emailService->verificarConfiguracion()
        ];
    }
}
