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
    ];

    /**
     * Valores que existieron y se retiraron. Pueden seguir guardados en la base:
     * al leerlos se ignoran y al guardar se descartan en silencio (sin error).
     */
    public const VALORES_RETIRADOS = ['mentor'];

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
        'inversion'   => 'Inversionista',
        'colaborador' => 'Colaborador',
    ];

    /** Compromiso de cada puesto de colaborador */
    public const COMPROMISOS = [
        'equity'     => 'Participación (equity)',
        'pago'       => 'Pago',
        'voluntario' => 'Voluntario',
        'mixto'      => 'Mixto',
    ];

    /** Qué ofrece el proyecto a quien se une como socio ("¿Qué ofreces a quien se una?") */
    public const COMPROMISOS_PROYECTO = [
        'equity'     => 'Participación (equity)',
        'utilidades' => 'Reparto de utilidades',
        'pago'       => 'Pago de honorarios',
    ];

    /** Sitios permitidos para el enlace del pitch (incluye sus subdominios, p. ej. www.) */
    public const DOMINIOS_PITCH = [
        'youtube.com', 'youtu.be', 'vimeo.com', 'loom.com',
        'drive.google.com', 'docs.google.com', 'dropbox.com', 'canva.com',
    ];

    /** Qué ofrece el proyecto a cambio de la inversión / qué tipo prefiere el inversionista */
    public const TIPOS_INVERSION = [
        'participacion' => 'Participación en el proyecto',
        'prestamo'      => 'Préstamo con retorno',
        'mixto'         => 'Mixto',
    ];

    /** Rango de inversión del perfil de inversionista (soles) */
    public const RANGOS_INVERSION = [
        'hasta_5k' => 'Hasta S/5,000',
        '5k_20k'   => 'S/5,000 – 20,000',
        '20k_50k'  => 'S/20,000 – 50,000',
        '50k_100k' => 'S/50,000 – 100,000',
        'mas_100k' => 'Más de S/100,000',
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
    ];

    /** Texto del motivo de afinidad cuando el objetivo del usuario coincide con lo que busca el proyecto */
    public const MOTIVO_OBJETIVO = [
        'socio'     => 'Buscan un socio, igual que tú',
        'invertir'  => 'Buscan inversión y tú quieres invertir',
        'colaborar' => 'Buscan colaboradores como tú',
    ];

    public static function todo(): array
    {
        return [
            'objetivos'   => self::comoLista(self::OBJETIVOS),
            'sectores'    => self::comoLista(self::SECTORES),
            'etapas'      => self::comoLista(self::ETAPAS),
            'busca'       => self::comoLista(self::BUSCA),
            'compromisos' => self::comoLista(self::COMPROMISOS),
            'compromisos_proyecto' => self::comoLista(self::COMPROMISOS_PROYECTO),
            'tipos_inversion'  => self::comoLista(self::TIPOS_INVERSION),
            'rangos_inversion' => self::comoLista(self::RANGOS_INVERSION),
        ];
    }

    /**
     * Valida un valor único; null o '' se devuelven como null.
     * Un valor retirado (VALORES_RETIRADOS) también se devuelve como null, sin error.
     */
    public static function valor($valor, array $permitidos, string $campo): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $valor = strtolower(trim((string)$valor));
        if (in_array($valor, self::VALORES_RETIRADOS, true)) {
            return null;
        }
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

    /**
     * Lista guardada como CSV, sin valores retirados.
     */
    public static function csvALista(?string $csv): array
    {
        if (!$csv) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $csv)),
            fn($v) => $v !== '' && !in_array($v, self::VALORES_RETIRADOS, true)
        ));
    }

    /**
     * Objetivo del perfil si sigue vigente; null si está vacío o fue retirado.
     */
    public static function objetivoVigente(?string $objetivo): ?string
    {
        return ($objetivo !== null && array_key_exists($objetivo, self::OBJETIVOS)) ? $objetivo : null;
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

    /**
     * Enlace del pitch: https y solo de sitios conocidos (DOMINIOS_PITCH).
     */
    public static function urlPitch($url): ?string
    {
        $url = self::urlPublica($url, 'El enlace del pitch');
        if ($url === null) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (self::DOMINIOS_PITCH as $dominio) {
            $sufijo = '.' . $dominio;
            if ($host === $dominio || substr($host, -strlen($sufijo)) === $sufijo) {
                return $url;
            }
        }

        throw new \InvalidArgumentException(
            'El enlace del pitch debe ser de YouTube, Vimeo, Loom, Google Drive, Dropbox o Canva'
        );
    }

    /**
     * Texto libre opcional: null o '' se devuelven como null.
     */
    public static function textoOpcional($valor, string $campo, int $maximo): ?string
    {
        if ($valor === null) {
            return null;
        }
        if (!is_string($valor)) {
            throw new \InvalidArgumentException("{$campo} debe ser texto");
        }

        $valor = trim($valor);
        if ($valor === '') {
            return null;
        }
        if (mb_strlen($valor) > $maximo) {
            throw new \InvalidArgumentException("{$campo} no puede exceder {$maximo} caracteres");
        }

        return $valor;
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
