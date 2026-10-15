<?php

use App\Core\Router;
use App\Core\Response;
use App\Controllers\AutenticacionController;
use App\Controllers\PerfilController;
use App\Controllers\PerfilCvController;
use App\Controllers\PerfilPortafolioController;
use App\Controllers\PerfilProfesionalController;
use App\Controllers\PerfilHabilidadController;
use App\Controllers\PerfilInversionistaController;
use App\Controllers\ProyectoController;
use App\Controllers\ChatController;
use App\Controllers\RecuperacionPasswordController;
use App\Controllers\HabilidadController;
use App\Controllers\UbicacionController;
use App\Controllers\ConexionSolicitudController;
use App\Controllers\NotificacionController;
use App\Controllers\CuentaController;
use App\Controllers\ModeracionController;
use App\Core\CatalogoMatch;
use App\Middleware\AutenticacionMiddleware;
use App\Middleware\RateLimitMiddleware;

/**
 * Límite de escritura por cliente para endpoints que crean contenido (anti-spam).
 */
function limitarEscritura(string $endpoint, int $maximo = 30, int $ventanaSegundos = 60): void
{
    RateLimitMiddleware::verificar($endpoint, $maximo, $ventanaSegundos);
}

function registrarRutas(Router $router): void
{
    $prefijo = '/enxu_back/public';

    // Ruta principal
    $router->get($prefijo . '/', function() {
        Response::exito('API ENXU funcionando correctamente', [
            'version' => $_ENV['API_VERSION'] ?? 'v1',
        ]);
    });

    // AUTENTICACIÓN
    $router->post($prefijo . '/auth/login', function() {
        RateLimitMiddleware::verificar(
            'auth_login',
            (int)($_ENV['RATE_LIMIT_AUTH_MAX'] ?? 30),
            (int)($_ENV['RATE_LIMIT_AUTH_WINDOW'] ?? 60)
        );
        $controller = new AutenticacionController();
        $controller->login();
    });

    $router->post($prefijo . '/auth/registrar', function() {
        RateLimitMiddleware::verificar(
            'auth_register',
            (int)($_ENV['RATE_LIMIT_AUTH_MAX'] ?? 30),
            (int)($_ENV['RATE_LIMIT_AUTH_WINDOW'] ?? 60)
        );
        $controller = new AutenticacionController();
        $controller->registrar();
    });

    $router->post($prefijo . '/auth/login-google', function() {
        RateLimitMiddleware::verificar(
            'auth_login_google',
            (int)($_ENV['RATE_LIMIT_AUTH_MAX'] ?? 30),
            (int)($_ENV['RATE_LIMIT_AUTH_WINDOW'] ?? 60)
        );
        $controller = new AutenticacionController();
        $controller->loginConGoogle();
    });

    $router->post($prefijo . '/auth/verificar-otp', function() {
        RateLimitMiddleware::verificar(
            'auth_verificar_otp',
            (int)($_ENV['RATE_LIMIT_OTP_MAX'] ?? 10),
            (int)($_ENV['RATE_LIMIT_OTP_WINDOW'] ?? 300)
        );
        $controller = new AutenticacionController();
        $controller->verificarOtp();
    });

    $router->post($prefijo . '/auth/reenviar-otp', function() {
        RateLimitMiddleware::verificar(
            'auth_reenviar_otp',
            (int)($_ENV['RATE_LIMIT_OTP_MAX'] ?? 5),
            (int)($_ENV['RATE_LIMIT_OTP_WINDOW'] ?? 300)
        );
        $controller = new AutenticacionController();
        $controller->reenviarOtp();
    });

    // Recuperación de contraseña
    $router->post($prefijo . '/password/solicitar', function() {
        RateLimitMiddleware::verificar(
            'password_solicitar',
            (int)($_ENV['RATE_LIMIT_PASSWORD_MAX'] ?? 5),
            (int)($_ENV['RATE_LIMIT_PASSWORD_WINDOW'] ?? 900)
        );
        $controller = new RecuperacionPasswordController();
        $controller->solicitar();
    });

    $router->get($prefijo . '/password/validar', function() {
        $controller = new RecuperacionPasswordController();
        $controller->validar();
    });

    $router->post($prefijo . '/password/restablecer', function() {
        RateLimitMiddleware::verificar(
            'password_restablecer',
            (int)($_ENV['RATE_LIMIT_PASSWORD_MAX'] ?? 5),
            (int)($_ENV['RATE_LIMIT_PASSWORD_WINDOW'] ?? 900)
        );
        $controller = new RecuperacionPasswordController();
        $controller->restablecer();
    });

    // Verificar sesión
    $router->get($prefijo . '/auth/verificar-sesion', function() {
        $controller = new AutenticacionController();
        $controller->verificarSesion();
    });

    $router->post($prefijo . '/auth/logout', function() {
        $controller = new AutenticacionController();
        $controller->logout();
    });

    $router->post($prefijo . '/auth/refresh', function() {
        $controller = new AutenticacionController();
        $controller->renovarSesion();
    });

    // HABILIDADES
    $router->get($prefijo . '/habilidades', function() {
        $controller = new HabilidadController();
        $controller->listarTodas();
    });

    $router->post($prefijo . '/habilidades', function() {
        limitarEscritura('habilidades_crear', 10, 60);
        $controller = new HabilidadController();
        $controller->crear();
    });

    // PERFIL
    $router->get($prefijo . '/usuarios/{usu_id}/portafolio/{por_id}', function(string $usuId, string $porId) {
        $controller = new PerfilPortafolioController();
        $controller->detallePublico((int)$usuId, (int)$porId);
    });

    $router->get($prefijo . '/usuarios/{id}/perfil', function(string $id) {
        $controller = new PerfilController();
        $controller->perfilPublico((int)$id);
    });

    $router->post($prefijo . '/perfil', function() {
        $controller = new PerfilController();
        $controller->guardar();
    });

    // CV PROFESIONAL (seccion: experiencia | educacion | idiomas)
    $router->get($prefijo . '/usuarios/{id}/cv', function(string $id) {
        $controller = new PerfilCvController();
        $controller->obtenerDe((int)$id);
    });

    $router->get($prefijo . '/perfil/cv', function() {
        $controller = new PerfilCvController();
        $controller->obtenerMio();
    });

    $router->post($prefijo . '/perfil/cv/{seccion}', function(string $seccion) {
        limitarEscritura('perfil_cv', 60, 3600);
        $controller = new PerfilCvController();
        $controller->crear($seccion);
    });

    $router->put($prefijo . '/perfil/cv/{seccion}/{id}', function(string $seccion, string $id) {
        limitarEscritura('perfil_cv', 60, 3600);
        $controller = new PerfilCvController();
        $controller->actualizar($seccion, (int)$id);
    });

    $router->delete($prefijo . '/perfil/cv/{seccion}/{id}', function(string $seccion, string $id) {
        limitarEscritura('perfil_cv', 60, 3600);
        $controller = new PerfilCvController();
        $controller->eliminar($seccion, (int)$id);
    });

    $router->get($prefijo . '/perfil-profesional', function() {
        $controller = new PerfilProfesionalController();
        $controller->listar();
    });

    $router->get($prefijo . '/perfil/resumen', function() {
        $controller = new PerfilController();
        $controller->resumen();
    });

    $router->get($prefijo . '/perfil/habilidades', function() {
        $controller = new PerfilHabilidadController();
        $controller->listar();
    });

    $router->put($prefijo . '/perfil/habilidades', function() {
        $controller = new PerfilHabilidadController();
        $controller->actualizar();
    });

    $router->get($prefijo . '/perfil/inversionista', function() {
        $controller = new PerfilInversionistaController();
        $controller->obtener();
    });

    $router->put($prefijo . '/perfil/inversionista', function() {
        limitarEscritura('perfil_inversionista', 20, 3600);
        $controller = new PerfilInversionistaController();
        $controller->guardar();
    });

    $router->get($prefijo . '/perfil/portafolio', function() {
        $controller = new PerfilPortafolioController();
        $controller->listar();
    });

    $router->post($prefijo . '/perfil/portafolio', function() {
        $controller = new PerfilPortafolioController();
        $controller->crear();
    });

    $router->get($prefijo . '/perfil/portafolio/{por_id}', function($portafolioId) {
        $controller = new PerfilPortafolioController();
        $controller->detalle((int)$portafolioId);
    });

    $router->put($prefijo . '/perfil/portafolio/{por_id}', function($portafolioId) {
        $controller = new PerfilPortafolioController();
        $controller->actualizar((int)$portafolioId);
    });

    $router->delete($prefijo . '/perfil/portafolio/{por_id}', function($portafolioId) {
        $controller = new PerfilPortafolioController();
        $controller->eliminar((int)$portafolioId);
    });

    // UBICACIONES
    $router->get($prefijo . '/ubicaciones/paises', function() {
        $controller = new UbicacionController();
        $controller->paises();
    });

    $router->get($prefijo . '/ubicaciones/paises/{paisId}/departamentos', function($paisId) {
        $controller = new UbicacionController();
        $controller->departamentos($paisId);
    });

    $router->get($prefijo . '/ubicaciones/departamentos/{depId}/ciudades', function($depId) {
        $controller = new UbicacionController();
        $controller->ciudades($depId);
    });

    $router->post($prefijo . '/perfil-profesional', function() {
        $controller = new PerfilProfesionalController();
        $controller->crear();
    });

    $router->put($prefijo . '/perfil-profesional/{ppf_id}', function($ppfId) {
        $controller = new PerfilProfesionalController();
        $controller->actualizar($ppfId);
    });



    

    // PROYECTOS
    $router->post($prefijo . '/proyectos', function() {
        limitarEscritura('proyectos_crear', 10, 3600);
        $controller = new ProyectoController();
        $controller->crear();
    });

    $router->put($prefijo . '/postulaciones/{id}/estado', function(string $id) {
        $controller = new ProyectoController();
        $controller->cambiarEstadoPostulacion((int)$id);
    });

    $router->get($prefijo . '/postulaciones/proyecto/{id}', function(string $id) {
        $controller = new ProyectoController();
        $controller->postulantesDeProyecto((int)$id);
    });

    $router->get($prefijo . '/postulaciones/aceptadas', function() {
        $controller = new ProyectoController();
        $controller->constelacion();
    });

    $router->get($prefijo . '/postulaciones/mis-postulaciones', function() {
        $controller = new ProyectoController();
        $controller->misPostulaciones();
    });

    $router->post($prefijo . '/proyectos/postular', function() {
        limitarEscritura('proyectos_postular', 30, 3600);
        $controller = new ProyectoController();
        $controller->postularse();
    });

    $router->post($prefijo . '/proyectos/postular-colaborador', function() {
        limitarEscritura('proyectos_postular', 30, 3600);
        $controller = new ProyectoController();
        $controller->postularColaborador();
    });

    $router->post($prefijo . '/proyectos/ofrecer-inversion', function() {
        limitarEscritura('proyectos_postular', 30, 3600);
        $controller = new ProyectoController();
        $controller->ofrecerInversion();
    });

    $router->get($prefijo . '/proyectos/{id}/puestos-colaborador', function(string $id) {
        $controller = new ProyectoController();
        $controller->opcionesColaborador((int)$id);
    });

    $router->get($prefijo . '/proyectos/postulaciones', function() {
        $controller = new ProyectoController();
        $controller->listarPostulaciones();
    });

    $router->post($prefijo . '/proyectos/postulaciones/gestionar', function() {
        $controller = new ProyectoController();
        $controller->gestionarPostulacion();
    });

    $router->get($prefijo . '/proyectos/{id}/mis-habilidades-compatibles', function(string $id) {
        $controller = new ProyectoController();
        $controller->habilidadesCompatibles((int)$id);
    });

    $router->get($prefijo . '/proyectos/{id}/detalle-publico', function(string $id) {
        $controller = new ProyectoController();
        $controller->detallePublico((int)$id);
    });

    $router->get($prefijo . '/proyectos/todos', function() {
        $controller = new ProyectoController();
        $controller->listarTodos();
    });

    $router->get($prefijo . '/proyectos', function() {
        $controller = new ProyectoController();
        $controller->listarPorUsuario();
    });

    $router->get($prefijo . '/proyectos/obtener', function() {
        $controller = new ProyectoController();
        $controller->obtenerPorId();
    });

    $router->put($prefijo . '/proyectos/actualizar', function() {
        $controller = new ProyectoController();
        $controller->actualizar();
    });

    $router->delete($prefijo . '/proyectos/eliminar', function() {
        $controller = new ProyectoController();
        $controller->eliminar();
    });

    $router->get($prefijo . '/proyectos/compatibles', function() {
        $controller = new ProyectoController();
        $controller->listarCompatibles();
    });

    $router->put($prefijo . '/proyectos/{proyectoId}/acciones/{accionId}/estado', function(string $proyectoId, string $accionId) {
        $controller = new ProyectoController();
        $controller->actualizarEstadoAccion((int)$proyectoId, (int)$accionId);
    });

    // NOTIFICACIONES
    $router->post($prefijo . '/notificaciones/push', function() {
        limitarEscritura('notificaciones_push', 20, 60);
        $controller = new NotificacionController();
        $controller->push();
    });

    // DISPOSITIVOS
    $router->post($prefijo . '/dispositivos/token', function() {
        $controller = new ChatController();
        $controller->guardarFcmToken();
    });

    // CHAT
    $router->get($prefijo . '/chat/conversaciones', function() {
        $controller = new ChatController();
        $controller->listarConversaciones();
    });

    $router->get($prefijo . '/chat/mensajes', function() {
        $controller = new ChatController();
        $controller->obtenerMensajes();
    });

    $router->post($prefijo . '/chat/mensajes/texto', function() {
        limitarEscritura('chat_texto', 60, 60);
        $controller = new ChatController();
        $controller->enviarMensajeTexto();
    });

    $router->post($prefijo . '/chat/mensajes/imagen', function() {
        limitarEscritura('chat_imagen', 10, 60);
        $controller = new ChatController();
        $controller->enviarMensajeImagen();
    });

    $router->put($prefijo . '/chat/conversaciones/{id}/leida', function(string $id) {
        limitarEscritura('chat_leida', 120, 60);
        $controller = new ChatController();
        $controller->marcarLeida((int)$id);
    });

    $router->delete($prefijo . '/chat/conversaciones/{id}', function(string $id) {
        $controller = new ChatController();
        $controller->eliminarConexion((int)$id);
    });

    // SOLICITUDES DE CONEXIÓN
    $router->post($prefijo . '/conexiones/solicitar', function() {
        limitarEscritura('conexiones_solicitar', 30, 3600);
        $controller = new ConexionSolicitudController();
        $controller->solicitar();
    });

    $router->get($prefijo . '/conexiones/solicitudes', function() {
        $controller = new ConexionSolicitudController();
        $controller->listarPendientes();
    });

    $router->put($prefijo . '/conexiones/solicitudes/{id}/estado', function(string $id) {
        $controller = new ConexionSolicitudController();
        $controller->responder((int)$id);
    });

    // CHAT EN TIEMPO REAL: autorización de canales privados de Pusher
    $router->post($prefijo . '/pusher/auth', function() {
        $controller = new ChatController();
        $controller->autorizarPusher();
    });

    // CUENTA: eliminación definitiva (requisito de Google Play)
    $router->delete($prefijo . '/cuenta', function() {
        RateLimitMiddleware::verificar('cuenta_eliminar', 5, 3600);
        $controller = new CuentaController();
        $controller->eliminar();
    });

    // MODERACIÓN: bloquear y reportar usuarios (requisito de Google Play para contenido de usuarios)
    $router->get($prefijo . '/usuarios/bloqueados', function() {
        $controller = new ModeracionController();
        $controller->listarBloqueados();
    });

    $router->post($prefijo . '/usuarios/{id}/bloquear', function(string $id) {
        limitarEscritura('usuarios_bloquear', 30, 3600);
        $controller = new ModeracionController();
        $controller->bloquear((int)$id);
    });

    $router->delete($prefijo . '/usuarios/{id}/bloquear', function(string $id) {
        $controller = new ModeracionController();
        $controller->desbloquear((int)$id);
    });

    $router->post($prefijo . '/reportes', function() {
        limitarEscritura('reportes_crear', 10, 3600);
        $controller = new ModeracionController();
        $controller->reportar();
    });

    // CATÁLOGOS para los selectores de la app (objetivo, sector, etapa, etc.)
    $router->get($prefijo . '/catalogos/match', function() {
        Response::exito('Catálogos de match', CatalogoMatch::todo());
    });
}
