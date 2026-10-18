<?php

namespace App\Services;

use App\Exceptions\CuentaNoVerificadaException;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;
use App\Repositories\PerfilRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\TokenSesionRepository;
use App\Repositories\HistorialAccesoRepository;
use App\Services\VerificacionOtpService;
use App\Utils\JWT;
use Exception;

class AutenticacionService
{
    private UsuarioRepository $usuarioRepo;
    private PerfilRepository $perfilRepo;
    private DispositivoRepository $dispositivoRepo;
    private TokenSesionRepository $tokenRepo;
    private HistorialAccesoRepository $historialRepo;
    private RolPermisoService $rolPermisoService;
    private VerificacionOtpService $verificacionOtpService;

    public function __construct()
    {
        $this->usuarioRepo = new UsuarioRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->dispositivoRepo = new DispositivoRepository();
        $this->tokenRepo = new TokenSesionRepository();
        $this->historialRepo = new HistorialAccesoRepository();
        $this->rolPermisoService = new RolPermisoService();
        $this->verificacionOtpService = new VerificacionOtpService();
    }

    public function login(string $email, string $password, array $dispositivoInfo): array
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $usuario = $this->usuarioRepo->buscarPorEmail($email);

        if (!$usuario) {
            throw new Exception('Credenciales inválidas no existe el usuario');
        }

        if (!password_verify($password, $usuario->usu_password)) {
            throw new Exception('Credenciales inválidas contraseña incorrecta');
        }

        if ($usuario->usu_estado != 1) {
            throw new Exception('Usuario inactivo');
        }

        if (!$usuario->usu_verificado) {
            // La contraseña es correcta: se envía un código para que termine de verificar
            $otpEnviado = false;
            try {
                $resultadoOtp = $this->verificacionOtpService->enviarCodigoSiNoHayReciente($usuario->usu_id, 'REGISTRO');
                $otpEnviado = (bool)($resultadoOtp['email_enviado'] ?? false);
            } catch (\Throwable $e) {
                error_log('No se pudo enviar el código al iniciar sesión: ' . $e->getMessage());
            }
            throw new CuentaNoVerificadaException($usuario->usu_email, $otpEnviado);
        }

        $dispositivo = $this->dispositivoRepo->buscarOCrear(
            $usuario->usu_id,
            $dispositivoInfo['device_uuid'],
            $dispositivoInfo['device_sistema'] ?? null,
            $dispositivoInfo['device_modelo'] ?? null
        );

        $tokens = $this->emitirTokens($usuario, $dispositivo->dis_id);

        $this->historialRepo->registrar($usuario->usu_id, $dispositivo->dis_id, $ip, 'OK');

        return array_merge($this->construirRespuestaLogin($usuario), $tokens);
    }

    public function registrar(string $email, string $password, array $dispositivoInfo): array
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $usuarioExistente = $this->usuarioRepo->buscarPorEmail($email);
        $registroRetomado = false;

        if ($usuarioExistente) {
            if ($usuarioExistente->usu_verificado || $usuarioExistente->usu_estado != 1) {
                throw new Exception('El email ya está registrado');
            }

            // Registro a medias (nunca puso el código): se retoma con la contraseña
            // nueva. El código llega al correo, así que solo el dueño puede terminar.
            $usuario = $usuarioExistente;
            $usuario->usu_password = password_hash($password, PASSWORD_BCRYPT);
            $this->usuarioRepo->actualizarPassword($usuario->usu_id, $usuario->usu_password);
            $registroRetomado = true;
        } else {
            $usuario = new Usuario();
            $usuario->usu_email = $email;
            $usuario->usu_password = password_hash($password, PASSWORD_BCRYPT);
            $usuario->usu_estado = 1;
            $usuario->usu_verificado = 0;

            $usuarioId = $this->usuarioRepo->crear($usuario);
            $usuario->usu_id = $usuarioId;
        }

        $dispositivo = $this->dispositivoRepo->buscarOCrear(
            $usuario->usu_id,
            $dispositivoInfo['device_uuid'],
            $dispositivoInfo['device_sistema'] ?? null,
            $dispositivoInfo['device_modelo'] ?? null
        );

        $this->historialRepo->registrar($usuario->usu_id, $dispositivo->dis_id, $ip, 'OK');

        try {
            $resultadoOtp = $registroRetomado
                ? $this->verificacionOtpService->enviarCodigoSiNoHayReciente($usuario->usu_id, 'REGISTRO')
                : $this->verificacionOtpService->generarYEnviarCodigo($usuario->usu_id, 'REGISTRO');

            return [
                'usuario_registrado' => true,
                'usuario_id' => $usuario->usu_id,
                'email' => $usuario->usu_email,
                'verificacion_requerida' => true,
                'registro_retomado' => $registroRetomado,
                'otp_enviado' => $resultadoOtp['email_enviado'],
                'email_destino' => $resultadoOtp['email_destino'],
                'expira_en_minutos' => $resultadoOtp['expira_en_minutos'],
                'mensaje' => $registroRetomado
                    ? 'Este correo ya había empezado su registro. Te enviamos un código nuevo.'
                    : 'Usuario registrado exitosamente. Se ha enviado un código de verificación a tu email.'
            ];
        } catch (Exception $e) {
            return [
                'usuario_registrado' => true,
                'usuario_id' => $usuario->usu_id,
                'email' => $usuario->usu_email,
                'verificacion_requerida' => true,
                'registro_retomado' => $registroRetomado,
                'otp_enviado' => false,
                'error_otp' => $e->getMessage(),
                'mensaje' => 'Usuario registrado pero hubo un error enviando el código de verificación. Intenta solicitar un nuevo código.'
            ];
        }
    }

    public function verificarSesion(int $usuarioId, string $token): array
    {
        $tokenSesion = $this->tokenRepo->buscarPorToken($token);

        if (!$tokenSesion) {
            throw new Exception('Sesión inválida o expirada');
        }

        $usuario = $this->usuarioRepo->buscarPorId($usuarioId);

        if (!$usuario) {
            throw new Exception('Usuario no encontrado');
        }

        if ($usuario->usu_estado != 1) {
            throw new Exception('Usuario inactivo');
        }

        return $this->construirRespuestaLogin($usuario);
    }

    public function logout(string $token): bool
    {
        return $this->tokenRepo->invalidar($token);
    }

    public function loginConGoogle(string $idToken, string $email, array $dispositivoInfo): array
    {
        $googleData = $this->validarTokenGoogle($idToken);

        if (!$googleData) {
            throw new Exception('Token de Google inválido');
        }

        if ($googleData['email'] !== $email) {
            throw new Exception('El email no coincide con el token de Google');
        }

        return $this->procesarLoginSocial($googleData['email'], $googleData['sub'], 'google', $dispositivoInfo);
    }

    public function loginConFacebook(string $accessToken, string $email, array $dispositivoInfo): array
    {
        $facebookData = $this->validarTokenFacebook($accessToken);

        if (!$facebookData) {
            throw new Exception('Token de Facebook inválido');
        }

        if (isset($facebookData['email']) && $facebookData['email'] !== $email) {
            throw new Exception('El email no coincide con el token de Facebook');
        }

        return $this->procesarLoginSocial($email, $facebookData['id'], 'facebook', $dispositivoInfo);
    }

    public function renovarSesion(string $refreshToken): array
    {
        $tokenSesion = $this->tokenRepo->buscarPorRefresh($refreshToken);

        if (!$tokenSesion) {
            throw new Exception('Refresh token inválido o expirado');
        }

        $usuario = $this->usuarioRepo->buscarPorId($tokenSesion->usu_id);

        if (!$usuario) {
            throw new Exception('Usuario no encontrado');
        }

        if ($usuario->usu_estado != 1) {
            throw new Exception('Usuario inactivo');
        }

        $tokens = $this->emitirTokens($usuario, $tokenSesion->dis_id, $tokenSesion->tok_id);

        return array_merge($this->construirRespuestaLogin($usuario), $tokens);
    }

    private function emitirTokens(Usuario $usuario, int $dispositivoId, ?int $tokenSesionId = null): array
    {
        $accessToken = JWT::generar([
            'usu_id' => $usuario->usu_id,
            'usu_email' => $usuario->usu_email
        ]);

        $accessExpira = date('Y-m-d H:i:s', time() + (int)$_ENV['JWT_EXPIRE']);

        $refreshTtl = isset($_ENV['JWT_REFRESH_EXPIRE'])
            ? (int)$_ENV['JWT_REFRESH_EXPIRE']
            : (int)$_ENV['JWT_EXPIRE'] * 7;

        $refreshToken = bin2hex(random_bytes(40));
        $refreshExpira = date('Y-m-d H:i:s', time() + $refreshTtl);

        if ($tokenSesionId) {
            $this->tokenRepo->actualizarTokens(
                $tokenSesionId,
                $accessToken,
                $accessExpira,
                $refreshToken,
                $refreshExpira
            );
        } else {
            $this->tokenRepo->crear(
                $usuario->usu_id,
                $dispositivoId,
                $accessToken,
                $accessExpira,
                $refreshToken,
                $refreshExpira
            );
        }

        return [
            'token' => $accessToken,
            'token_expira' => $accessExpira,
            'refresh_token' => $refreshToken,
            'refresh_expira' => $refreshExpira
        ];
    }

    private function construirRespuestaLogin(Usuario $usuario): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuario->usu_id);
        $rolesPermisos = $this->rolPermisoService->obtenerRolesYPermisos($usuario->usu_id);

        return [
            'usuario' => $usuario->toArray(),
            'perfil' => $perfil ? $perfil->toArray() : null,
            'tiene_perfil' => $perfil !== null,
            'roles' => $rolesPermisos['roles'],
            'permisos' => $rolesPermisos['permisos']
        ];
    }

    private function procesarLoginSocial(string $email, string $idExterno, string $proveedor, array $dispositivoInfo): array
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if ($proveedor === 'google') {
            $usuario = $this->usuarioRepo->buscarOCrearPorGoogle($email, $idExterno);
        } else {
            $usuario = $this->usuarioRepo->buscarOCrearPorFacebook($email, $idExterno);
        }

        if ($usuario->usu_estado != 1) {
            throw new Exception('Usuario inactivo');
        }

        if (!$usuario->usu_verificado) {
            throw new Exception('Verifica tu correo antes de iniciar sesión.');
        }

        $dispositivo = $this->dispositivoRepo->buscarOCrear(
            $usuario->usu_id,
            $dispositivoInfo['device_uuid'],
            $dispositivoInfo['device_sistema'] ?? null,
            $dispositivoInfo['device_modelo'] ?? null
        );

        $tokens = $this->emitirTokens($usuario, $dispositivo->dis_id);

        $this->historialRepo->registrar($usuario->usu_id, $dispositivo->dis_id, $ip, 'OK');

        return array_merge($this->construirRespuestaLogin($usuario), $tokens);
    }

    private function validarTokenGoogle(string $idToken): ?array
    {
        $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($idToken);

        $response = @file_get_contents($url);

        if ($response === false) {
            return null;
        }

        $data = json_decode($response, true);

        if (!isset($data['email']) || !isset($data['sub'])) {
            return null;
        }

        // El token debe haber sido emitido para ENXU (si no, cualquier app con
        // login de Google podría reutilizar sus tokens para entrar como ese usuario)
        $clientesPermitidos = array_filter(array_map(
            'trim',
            explode(',', $_ENV['GOOGLE_CLIENT_ID'] ?? '')
        ));

        if (empty($clientesPermitidos)) {
            error_log('[Auth] GOOGLE_CLIENT_ID no está configurado en .env; se rechaza el login con Google');
            return null;
        }

        if (!in_array($data['aud'] ?? '', $clientesPermitidos, true)) {
            return null;
        }

        if (!in_array($data['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) {
            return null;
        }

        if (($data['email_verified'] ?? 'false') !== 'true' && ($data['email_verified'] ?? false) !== true) {
            return null;
        }

        return $data;
    }

    private function validarTokenFacebook(string $accessToken): ?array
    {
        $url = "https://graph.facebook.com/me?fields=id,email&access_token=" . $accessToken;

        $response = @file_get_contents($url);

        if ($response === false) {
            return null;
        }

        $data = json_decode($response, true);

        if (!isset($data['id'])) {
            return null;
        }

        return $data;
    }
}
