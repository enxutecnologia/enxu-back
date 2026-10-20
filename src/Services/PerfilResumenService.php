<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Models\Perfil;
use App\Models\PerfilInversionista;
use App\Repositories\PerfilHabilidadRepository;
use App\Repositories\PerfilInversionistaRepository;
use App\Repositories\PerfilPortafolioRepository;
use App\Repositories\PerfilProfesionalRepository;
use App\Repositories\PerfilRepository;
use App\Repositories\ProyectoConversacionRepository;
use App\Repositories\ProyectoMiembroRepository;
use App\Repositories\ProyectoRepository;
use App\Repositories\UsuarioRepository;

class PerfilResumenService
{
    private UsuarioRepository $usuarioRepo;
    private PerfilRepository $perfilRepo;
    private PerfilProfesionalRepository $perfilProfesionalRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;
    private PerfilPortafolioRepository $perfilPortafolioRepo;
    private ProyectoRepository $proyectoRepo;
    private ProyectoMiembroRepository $proyectoMiembroRepo;
    private ProyectoConversacionRepository $conversacionRepo;
    private PerfilInversionistaRepository $inversionistaRepo;

    public function __construct()
    {
        $this->inversionistaRepo = new PerfilInversionistaRepository();
        $this->usuarioRepo = new UsuarioRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->perfilProfesionalRepo = new PerfilProfesionalRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
        $this->perfilPortafolioRepo = new PerfilPortafolioRepository();
        $this->proyectoRepo = new ProyectoRepository();
        $this->proyectoMiembroRepo = new ProyectoMiembroRepository();
        $this->conversacionRepo = new ProyectoConversacionRepository();
    }

    /**
     * @param bool $incluirConexiones false en el perfil público: solo se cuenta
     *        cuántos contactos hay, sin traer la lista (que no se envía).
     */
    public function obtenerResumen(int $usuarioId, bool $incluirConexiones = true): array
    {
        $usuario = $this->usuarioRepo->buscarPorId($usuarioId);
        if (!$usuario) {
            throw new \RuntimeException('Usuario no encontrado', 404);
        }

        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        $perfilProfesional = null;
        $habilidades = [];
        $portafolios = [];
        $inversionista = null;

        if ($perfil && $perfil->ppf_id) {
            $perfilProfesional = $this->perfilProfesionalRepo->obtenerPorId((int)$perfil->ppf_id);
            $habilidades = array_map(
                static fn(array $item) => $item['habilidad'],
                $this->perfilHabilidadRepo->listarPorPerfilProfesional((int)$perfil->ppf_id, (int)$perfil->per_id)
            );
        }

        if ($perfil && $perfil->per_id) {
            $portafolios = $this->perfilPortafolioRepo->listarPorPerfil($perfil->per_id);
            $inversionista = $this->inversionistaRepo->obtenerPorPerfil((int)$perfil->per_id);
        }

        if ($incluirConexiones) {
            $conexiones = $this->conversacionRepo->listarContactosPorUsuario($usuarioId);
            $totalConexiones = count($conexiones);
        } else {
            $conexiones = [];
            $totalConexiones = $this->conversacionRepo->contarContactosPorUsuario($usuarioId);
        }
        $proyectosComoCreador = $this->proyectoRepo->contarPorCreador($usuarioId);
        $proyectosComoMiembro = $this->proyectoMiembroRepo->contarPorUsuario($usuarioId);

        $tituloProfesional = $perfilProfesional ? $perfilProfesional->ppf_nombre : null;
        $descripcionPerfil = $perfil ? $perfil->per_descripcion : null;
        $ciudadId = $perfil ? $perfil->ciu_id : null;
        $imagen = $perfil ? $perfil->per_imagen : null;

        return [
            'usuario' => [
                'usu_id' => $usuario->usu_id,
                'email' => $usuario->usu_email,
                'verificado' => (bool)$usuario->usu_verificado,
            ],
            'perfil' => [
                'nombres_completos' => $this->obtenerNombreCompleto($perfil),
                'titulo_profesional' => $tituloProfesional,
                'descripcion' => $descripcionPerfil,
                'ciudad_id' => $ciudadId,
                'imagen' => $imagen,
                'remoto' => $perfil && $perfil->per_remoto !== null ? (bool)$perfil->per_remoto : null,
                'objetivo' => $perfil ? CatalogoMatch::objetivoVigente($perfil->per_objetivo) : null,
                'sectores' => $perfil ? $perfil->sectoresComoLista() : [],
                'horas_semana' => $perfil ? $perfil->per_horas_semana : null,
                'linkedin' => $perfil ? $perfil->per_linkedin : null,
            ],
            'completitud' => $this->calcularCompletitud($perfil, $habilidades, $portafolios),
            'perfil_profesional' => $perfilProfesional ? $perfilProfesional->toArray() : null,
            'portafolios' => $portafolios,
            'inversionista' => $inversionista ? $inversionista->toArray() : PerfilInversionista::vacio(),
            'metricas' => [
                'proyectos_creados' => $proyectosComoCreador,
                'proyectos_participa' => $proyectosComoMiembro,
                'total_conexiones' => $totalConexiones,
            ],
            'conexiones' => $conexiones,
            'habilidades' => $habilidades,
        ];
    }

    /**
     * Porcentaje de perfil completo y lista de lo que falta, para motivar al usuario
     * a completar los datos que mejoran su match.
     */
    private function calcularCompletitud(?Perfil $perfil, array $habilidades, array $portafolios): array
    {
        $criterios = [
            'foto'               => ['peso' => 15, 'ok' => $perfil && !empty($perfil->per_imagen), 'texto' => 'Agrega una foto de perfil'],
            'descripcion'        => ['peso' => 15, 'ok' => $perfil && mb_strlen(trim((string)$perfil->per_descripcion)) >= 30, 'texto' => 'Escribe una descripción de al menos 30 caracteres'],
            'perfil_profesional' => ['peso' => 15, 'ok' => $perfil && !empty($perfil->ppf_id), 'texto' => 'Elige tu perfil profesional'],
            'habilidades'        => ['peso' => 15, 'ok' => count($habilidades) >= 3, 'texto' => 'Agrega al menos 3 habilidades'],
            'objetivo'           => ['peso' => 15, 'ok' => $perfil && CatalogoMatch::objetivoVigente($perfil->per_objetivo) !== null, 'texto' => 'Indica qué buscas en ENXU'],
            'ciudad'             => ['peso' => 10, 'ok' => $perfil && !empty($perfil->ciu_id), 'texto' => 'Registra tu ciudad'],
            'portafolio'         => ['peso' => 10, 'ok' => count($portafolios) > 0, 'texto' => 'Agrega una experiencia a tu portafolio'],
            'linkedin'           => ['peso' => 5,  'ok' => $perfil && !empty($perfil->per_linkedin), 'texto' => 'Vincula tu perfil de LinkedIn'],
        ];

        $porcentaje = 0;
        $pendientes = [];
        foreach ($criterios as $clave => $criterio) {
            if ($criterio['ok']) {
                $porcentaje += $criterio['peso'];
            } else {
                $pendientes[] = ['clave' => $clave, 'texto' => $criterio['texto']];
            }
        }

        return [
            'porcentaje' => $porcentaje,
            'pendientes' => $pendientes,
        ];
    }

    private function obtenerNombreCompleto(?Perfil $perfil): ?string
    {
        if (!$perfil) {
            return null;
        }

        $partes = array_filter([
            $perfil->per_nombres,
            $perfil->per_ape_paterno,
            $perfil->per_ape_materno,
        ]);

        return $partes ? implode(' ', $partes) : null;
    }
}
