<?php

namespace App\Services;

use App\Exceptions\ChatException;
use App\Exceptions\ProyectoNoEncontradoException;
use App\Models\ProyectoConversacion;
use App\Models\ProyectoMensaje;
use App\Models\ProyectoMensajeAdjunto;
use App\Models\ProyectoPostulacion;
use App\Repositories\PerfilRepository;
use App\Repositories\ProyectoConversacionLecturaRepository;
use App\Repositories\ProyectoConversacionRepository;
use App\Repositories\ProyectoMensajeAdjuntoRepository;
use App\Repositories\ProyectoMensajeRepository;
use App\Repositories\ProyectoMiembroRepository;
use App\Repositories\ProyectoPostulacionRepository;
use App\Repositories\ProyectoRepository;
use App\Repositories\ModeracionRepository;
use App\Repositories\UsuarioRepository;
use App\Services\Soporte\ArchivoService;
use App\Utils\Database;

class ChatService
{
    private ProyectoConversacionRepository $conversacionRepo;
    private ProyectoMensajeRepository $mensajeRepo;
    private ProyectoMensajeAdjuntoRepository $adjuntoRepo;
    private ProyectoRepository $proyectoRepo;
    private ProyectoMiembroRepository $miembroRepo;
    private ProyectoPostulacionRepository $postulacionRepo;
    private UsuarioRepository $usuarioRepo;
    private PerfilRepository $perfilRepo;
    private PusherService $pusherService;
    private FcmService $fcmService;
    private ModeracionRepository $moderacionRepo;
    private ArchivoService $archivoService;
    private ProyectoConversacionLecturaRepository $lecturaRepo;
    private \PDO $db;

    public function __construct()
    {
        $this->conversacionRepo = new ProyectoConversacionRepository();
        $this->mensajeRepo = new ProyectoMensajeRepository();
        $this->adjuntoRepo = new ProyectoMensajeAdjuntoRepository();
        $this->proyectoRepo = new ProyectoRepository();
        $this->miembroRepo = new ProyectoMiembroRepository();
        $this->postulacionRepo = new ProyectoPostulacionRepository();
        $this->usuarioRepo = new UsuarioRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->pusherService = new PusherService();
        $this->fcmService = new FcmService();
        $this->moderacionRepo = new ModeracionRepository();
        $this->archivoService = new ArchivoService();
        $this->lecturaRepo = new ProyectoConversacionLecturaRepository();
        $this->db = Database::obtenerConexion();
    }

    public function obtenerConversaciones(int $usuarioId): array
    {
        // Las conversaciones con usuarios bloqueados (en cualquier dirección) se ocultan
        $registros = array_filter(
            $this->conversacionRepo->listarEnriquecidoPorUsuario($usuarioId),
            fn(array $r) => !$this->moderacionRepo->existeBloqueoEntre($usuarioId, (int)$r['contacto_id'])
        );
        $noLeidos = $this->lecturaRepo->contarNoLeidosPorUsuario($usuarioId);

        return array_map(function (array $registro) use ($noLeidos) {
            return [
                'pc_id'   => (int)$registro['pc_id'],
                'proyecto' => [
                    'pro_id' => (int)$registro['pro_id'],
                    'titulo' => $registro['pro_titulo'],
                ],
                'contacto' => [
                    'usu_id' => (int)$registro['contacto_id'],
                    'nombre' => $registro['contacto_nombre'],
                    'imagen' => $registro['contacto_imagen'],
                ],
                'pc_estado'                => (int)$registro['pc_estado'],
                'pc_ultimo_mensaje'        => $registro['pc_ultimo_mensaje'],
                'pc_ultimo_mensaje_tipo'   => $registro['pc_ultimo_mensaje_tipo'] !== null
                                                ? (int)$registro['pc_ultimo_mensaje_tipo']
                                                : null,
                'pc_ultimo_mensaje_fecha'  => $registro['pc_ultimo_mensaje_fecha'],
                'no_leidos'                => $noLeidos[(int)$registro['pc_id']] ?? 0,
            ];
        }, array_values($registros));
    }

    /**
     * Total de no leídos del usuario (sin conversaciones bloqueadas ni cerradas).
     */
    public function totalNoLeidos(array $conversaciones): int
    {
        return array_sum(array_column($conversaciones, 'no_leidos'));
    }

    /**
     * Marca la conversación como leída hasta su último mensaje para el usuario autenticado.
     */
    public function marcarLeida(int $conversacionId, int $usuarioId): array
    {
        $conversacion = $this->conversacionRepo->obtenerPorId($conversacionId);
        if (!$conversacion) {
            throw new ChatException('La conversación no existe', 404);
        }

        if (!$this->usuarioParticipaEnConversacion($usuarioId, $conversacion)) {
            throw new ChatException('No participas en esta conversación', 403);
        }

        $this->lecturaRepo->marcarLeida($conversacionId, $usuarioId, $this->lecturaRepo->ultimoMensajeId($conversacionId));

        return [
            'pc_id'           => $conversacionId,
            'no_leidos'       => 0,
            'total_no_leidos' => $this->totalNoLeidos($this->obtenerConversaciones($usuarioId)),
        ];
    }

    public function obtenerMensajes(int $conversacionId, int $usuarioId, int $limite = 50, int $offset = 0): array
    {
        $conversacion = $this->conversacionRepo->obtenerPorId($conversacionId);
        if (!$conversacion) {
            throw new ChatException('La conversación no existe', 404);
        }

        if (!$this->usuarioParticipaEnConversacion($usuarioId, $conversacion)) {
            throw new ChatException('No participas en esta conversación', 403);
        }

        $mensajes = $this->mensajeRepo->listarPorConversacion($conversacionId, $limite, $offset);

        return array_map(function (ProyectoMensaje $mensaje) {
            return array_merge($mensaje->toArray(), [
                'adjuntos' => array_map(
                    fn(ProyectoMensajeAdjunto $adjunto) => $adjunto->toArray(),
                    $this->adjuntoRepo->listarPorMensaje($mensaje->pmj_id)
                )
            ]);
        }, $mensajes);
    }

    public function enviarMensajeTexto(int $conversacionId, int $usuarioId, string $contenido): array
    {
        if (trim($contenido) === '') {
            throw new ChatException('El contenido del mensaje no puede estar vacío');
        }

        return $this->registrarMensaje($conversacionId, $usuarioId, ProyectoMensaje::TIPO_TEXTO, $contenido);
    }

    public function enviarMensajeImagen(int $conversacionId, int $usuarioId, array $archivo): array
    {
        $this->validarArchivoImagen($archivo);

        // Validar permisos ANTES de guardar el archivo en disco
        $this->validarPuedeEscribir($conversacionId, $usuarioId);

        $ruta = $this->guardarArchivo($archivo);
        $archivo['type'] = $this->detectarMimeArchivo($ruta);
        $archivo['name'] = basename($ruta);
        $metadata = json_encode([
            'nombre_original' => $archivo['name'],
            'mime' => $archivo['type'],
            'peso' => $archivo['size']
        ]);

        $mensaje = $this->registrarMensaje($conversacionId, $usuarioId, ProyectoMensaje::TIPO_IMAGEN, '[imagen]', $metadata, false);

        $adjunto = new ProyectoMensajeAdjunto();
        $adjunto->pmj_id = $mensaje['mensaje']['pmj_id'];
        $adjunto->pma_ruta = $ruta;
        $adjunto->pma_nombre_original = $archivo['name'];
        $adjunto->pma_mime = $archivo['type'];
        $adjunto->pma_peso = (int)$archivo['size'];
        $adjunto->creado_por = $usuarioId;

        $this->adjuntoRepo->crear($adjunto);

        // Notificar Pusher ahora que ya tiene el adjunto con la ruta de la imagen
        $mensajeCompleto = array_merge($mensaje['mensaje'], [
            'adjuntos' => [
                [
                    'pma_ruta'            => $ruta,
                    'pma_nombre_original' => $archivo['name'],
                    'pma_mime'            => $archivo['type'],
                    'pma_peso'            => (int)$archivo['size'],
                ]
            ]
        ]);
        $this->pusherService->notificarNuevoMensaje($conversacionId, $mensajeCompleto);

        return $mensaje;
    }

    /**
     * Verifica que la conversación exista, esté activa, el usuario participe
     * y que ninguno de los dos haya bloqueado al otro.
     */
    private function validarPuedeEscribir(int $conversacionId, int $usuarioId): ProyectoConversacion
    {
        $conversacion = $this->conversacionRepo->obtenerPorId($conversacionId);
        if (!$conversacion) {
            throw new ChatException('La conversación no existe', 404);
        }

        if ($conversacion->pc_estado !== ProyectoConversacion::ESTADO_ACTIVO) {
            throw new ChatException('La conversación está cerrada');
        }

        if (!$this->usuarioParticipaEnConversacion($usuarioId, $conversacion)) {
            throw new ChatException('No participas en esta conversación', 403);
        }

        $contactoId = $conversacion->creador_id === $usuarioId ? $conversacion->socio_id : $conversacion->creador_id;
        if ($this->moderacionRepo->existeBloqueoEntre($usuarioId, $contactoId)) {
            throw new ChatException('No puedes enviar mensajes a este usuario', 403);
        }

        return $conversacion;
    }

    /**
     * Autoriza la suscripción a un canal privado de Pusher (private-chat.{id}).
     * Solo los participantes de la conversación pueden escuchar sus mensajes.
     */
    public function autorizarCanalPusher(int $usuarioId, string $canal, string $socketId): string
    {
        if (!preg_match('/^private-chat\.(\d+)$/', $canal, $coincidencias)) {
            throw new ChatException('Canal inválido', 403);
        }

        if (!preg_match('/^\d+\.\d+$/', $socketId)) {
            throw new ChatException('socket_id inválido', 400);
        }

        $conversacion = $this->conversacionRepo->obtenerPorId((int)$coincidencias[1]);
        if (!$conversacion || !$this->usuarioParticipaEnConversacion($usuarioId, $conversacion)) {
            throw new ChatException('No autorizado para este canal', 403);
        }

        return $this->pusherService->autorizarCanal($canal, $socketId);
    }

    private function registrarMensaje(int $conversacionId, int $usuarioId, int $tipo, string $contenido, ?string $metadata = null, bool $notificarPusher = true): array
    {
        $conversacion = $this->validarPuedeEscribir($conversacionId, $usuarioId);

        $mensaje = new ProyectoMensaje();
        $mensaje->pc_id = $conversacionId;
        $mensaje->remitente_id = $usuarioId;
        $mensaje->pmj_tipo = $tipo;
        $mensaje->pmj_contenido = $contenido;
        $mensaje->pmj_metadata = $metadata;
        $mensaje->pmj_estado = ProyectoMensaje::ESTADO_VISIBLE;
        $mensaje->creado_por = $usuarioId;

        $this->db->beginTransaction();
        try {
            $mensajeId = $this->mensajeRepo->crear($mensaje);

            $this->conversacionRepo->actualizarUltimoMensaje(
                $conversacionId,
                $contenido,
                $tipo,
                date('Y-m-d H:i:s'),
                $usuarioId
            );

            // Lo que uno mismo envía nunca cuenta como no leído
            $this->lecturaRepo->marcarLeida($conversacionId, $usuarioId, $mensajeId);

            $this->db->commit();

            $mensajeRegistrado = $this->mensajeRepo->obtenerPorId($mensajeId);
            $mensajeArray = $mensajeRegistrado ? $mensajeRegistrado->toArray() : null;

            if ($notificarPusher && $mensajeArray) {
                $this->pusherService->notificarNuevoMensaje($conversacionId, $mensajeArray);
            }

            // Notificar FCM al receptor (app cerrada/background)
            $receptorId = $conversacion->creador_id === $usuarioId
                ? $conversacion->socio_id
                : $conversacion->creador_id;

            $perfilRemitente = $this->perfilRepo->obtenerPorUsuario($usuarioId);
            $nombreRemitente = $perfilRemitente
                ? trim(($perfilRemitente->per_nombres ?? '') . ' ' . ($perfilRemitente->per_ape_paterno ?? ''))
                : 'Nuevo mensaje';

            $this->fcmService->notificarNuevoMensaje(
                $receptorId,
                $nombreRemitente,
                $tipo === 1 ? $contenido : '📷 Imagen',
                $conversacionId
            );

            return [
                'mensaje' => $mensajeArray
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function guardarFcmToken(int $usuarioId, string $token): void
    {
        (new \App\Repositories\DispositivoRepository())->guardarFcmToken($usuarioId, $token);
    }

    public function eliminarConexion(int $conversacionId, int $usuarioId): void
    {
        $conversacion = $this->conversacionRepo->obtenerPorId($conversacionId);

        if (!$conversacion) {
            throw new ChatException('La conversación no existe', 404);
        }

        if (!$this->usuarioParticipaEnConversacion($usuarioId, $conversacion)) {
            throw new ChatException('No participas en esta conversación', 403);
        }

        $this->conversacionRepo->desactivar($conversacionId, $usuarioId);

        // Marcar postulación como desconectada — el socio es quien postuló
        $this->postulacionRepo->actualizarEstadoPorProyectoYUsuario(
            $conversacion->pro_id,
            $conversacion->socio_id,
            ProyectoPostulacion::ESTADO_DESCONECTADO
        );
    }

    public function crearConversacionSiNoExiste(int $proyectoId, int $creadorId, int $socioId, int $usuarioCreador): int
    {
        $conversacion = $this->conversacionRepo->obtenerPorProyectoYSocio($proyectoId, $socioId);
        if ($conversacion) {
            return (int)$conversacion->pc_id;
        }

        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto) {
            throw new ProyectoNoEncontradoException($proyectoId);
        }

        if (!$this->miembroRepo->existeMiembro($proyectoId, $socioId)) {
            throw new ChatException('El usuario no es socio del proyecto');
        }

        $nuevaConversacion = new ProyectoConversacion();
        $nuevaConversacion->pro_id = $proyectoId;
        $nuevaConversacion->creador_id = $creadorId;
        $nuevaConversacion->socio_id = $socioId;
        $nuevaConversacion->pc_estado = ProyectoConversacion::ESTADO_ACTIVO;
        $nuevaConversacion->creado_por = $usuarioCreador;

        return $this->conversacionRepo->crear($nuevaConversacion);
    }

    private function usuarioParticipaEnConversacion(int $usuarioId, ProyectoConversacion $conversacion): bool
    {
        return $conversacion->creador_id === $usuarioId || $conversacion->socio_id === $usuarioId;
    }

    private function validarArchivoImagen(array $archivo): void
    {
        if (!isset($archivo['tmp_name'], $archivo['name'], $archivo['size'], $archivo['type'])) {
            throw new ChatException('Archivo inválido');
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new ChatException('Error al subir la imagen');
        }

        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new ChatException('Archivo inválido');
        }

        // El MIME se detecta del contenido real, nunca del que declara el cliente
        $mimePermitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($archivo['tmp_name']);
        if (!in_array($mimeReal, $mimePermitidos, true) || @getimagesize($archivo['tmp_name']) === false) {
            throw new ChatException('Formato de imagen no permitido');
        }

        $tamanioMaximo = 5 * 1024 * 1024; // 5MB
        if ($archivo['size'] > $tamanioMaximo) {
            throw new ChatException('La imagen excede el tamaño permitido (5MB)');
        }
    }

    private function guardarArchivo(array $archivo): string
    {
        return $this->archivoService->guardarImagenDesdeArchivo(
            $archivo,
            'uploads/chat',
            ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            5 * 1024 * 1024
        );
    }

    private function detectarMimeArchivo(string $rutaRelativa): string
    {
        $rutaFisica = __DIR__ . '/../../public/' . ltrim($rutaRelativa, '/');
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return $finfo->file($rutaFisica) ?: 'application/octet-stream';
    }
}
