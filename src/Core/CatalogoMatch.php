<?php

namespace App\Core;

/**
 * Valores permitidos para las señales de match (perfil y proyecto).
 * La app consulta este catálogo en GET /catalogos/match para construir sus selectores.
 */
class CatalogoMatch
{
    /** Qué busca el usuario en ENXU */
    public const OBJETIVOS = [
        'socio'     => 'Busco socio para mi proyecto',
        'inversion' => 'Busco inversión',
        'invertir'  => 'Quiero invertir en proyectos',
        'colaborar' => 'Quiero colaborar en proyectos',
        'mentor'    => 'Quiero ser mentor',
    ];

    public const SECTORES = [
        'tecnologia'   => 'Tecnología / Software',
        'fintech'      => 'Fintech',
        'ecommerce'    => 'E-commerce / Retail',
        'agro'         => 'Agro / Alimentos',
        'salud'        => 'Salud / Bienestar',
        'educacion'    => 'Educación',
        'turismo'      => 'Turismo / Gastronomía',
        'sostenible'   => 'Sostenibilidad / Energía',
        'logistica'    => 'Logística / Transporte',
        'inmobiliario' => 'Inmobiliario / Construcción',
        'manufactura'  => 'Manufactura / Industria',
        'creativo'     => 'Industrias creativas / Medios',
        'servicios'    => 'Servicios profesionales',
        'social'       => 'Impacto social',
        'otro'         => 'Otro',
    ];

    public const ETAPAS = [
        'idea'     => 'Idea',
        'mvp'      => 'Prototipo / MVP',
        'traccion' => 'Con clientes / tracción',
        'escala'   => 'Escalando',
    ];

    /** Qué busca el proyecto */
    public const BUSCA = [
        'socio'       => 'Socio',
        'inversion'   => 'Inversión',
        'colaborador' => 'Colaborador',
        'mentor'      => 'Mentor',
    ];

    public const COMPROMISOS = [
        'equity'     => 'Participación (equity)',
        'pago'       => 'Pago',
        'voluntario' => 'Voluntario',
        'mixto'      => 'Mixto',
    ];

    /**
     * Qué tipo de proyecto le interesa a cada objetivo de usuario.
     * Ej: quien quiere invertir hace match con proyectos que buscan inversión.
     */
    public const OBJETIVO_A_BUSCA = [
        'socio'     => ['socio'],
        // Quien busca inversión es fundador: su match natural son inversionistas, no otros proyectos que también buscan dinero
        'inversion' => [],
        'invertir'  => ['inversion'],
        'colaborar' => ['colaborador', 'socio'],
        'mentor'    => ['mentor'],
    ];

    /** Texto del motivo de afinidad cuando el objetivo del usuario coincide con lo que busca el proyecto */
    public const MOTIVO_OBJETIVO = [
        'socio'     => 'Buscan un socio, igual que tú',
        'invertir'  => 'Buscan inversión y tú quieres invertir',
        'colaborar' => 'Buscan colaboradores como tú',
        'mentor'    => 'Buscan un mentor y tú quieres serlo',
    ];

    public static function todo(): array
    {
        return [
            'objetivos'   => self::comoLista(self::OBJETIVOS),
            'sectores'    => self::comoLista(self::SECTORES),
            'etapas'      => self::comoLista(self::ETAPAS),
            'busca'       => self::comoLista(self::BUSCA),
            'compromisos' => self::comoLista(self::COMPROMISOS),
        ];
    }

    /**
     * Valida un valor único; null o '' se devuelven como null.
     */
    public static function valor($valor, array $permitidos, string $campo): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $valor = strtolower(trim((string)$valor));
        if (!array_key_exists($valor, $permitidos)) {
            throw new \InvalidArgumentException("Valor no válido para {$campo}: {$valor}");
        }

        return $valor;
    }

    /**
     * Valida una lista (array o texto separado por comas) y la devuelve como CSV.
     */
    public static function lista($valores, array $permitidos, string $campo, int $maximo = 5): ?string
    {
        if ($valores === null || $valores === '' || $valores === []) {
            return null;
        }

        if (is_string($valores)) {
            $decodificado = json_decode($valores, true);
            $valores = is_array($decodificado) ? $decodificado : explode(',', $valores);
        }

        if (!is_array($valores)) {
            throw new \InvalidArgumentException("{$campo} debe ser una lista");
        }

        $limpios = [];
        foreach ($valores as $valor) {
            $limpio = self::valor($valor, $permitidos, $campo);
            if ($limpio !== null) {
                $limpios[$limpio] = true;
            }
        }

        if (count($limpios) > $maximo) {
            throw new \InvalidArgumentException("Puedes elegir como máximo {$maximo} opciones en {$campo}");
        }

        return $limpios ? implode(',', array_keys($limpios)) : null;
    }

    public static function csvALista(?string $csv): array
    {
        if (!$csv) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $csv))));
    }

    /**
     * Acepta solo URLs https de LinkedIn.
     */
    public static function urlLinkedin($url): ?string
    {
        if ($url === null || trim((string)$url) === '') {
            return null;
        }

        $url = trim((string)$url);
        if (!preg_match('#^https://([a-z]{2,3}\.)?linkedin\.com/(in|company)/[A-Za-z0-9_\-%.]+/?$#i', $url)) {
            throw new \InvalidArgumentException('El enlace de LinkedIn no es válido (ej: https://www.linkedin.com/in/tu-usuario)');
        }

        return $url;
    }

    /**
     * URL pública https (pitch en video, deck en PDF, etc.).
     */
    public static function urlPublica($url, string $campo): ?string
    {
        if ($url === null || trim((string)$url) === '') {
            return null;
        }

        $url = trim((string)$url);
        if (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL) || stripos($url, 'https://') !== 0) {
            throw new \InvalidArgumentException("{$campo} debe ser un enlace https válido");
        }

        return $url;
    }

    private static function comoLista(array $mapa): array
    {
        $lista = [];
        foreach ($mapa as $valor => $etiqueta) {
            $lista[] = ['valor' => $valor, 'etiqueta' => $etiqueta];
        }

        return $lista;
    }
}
