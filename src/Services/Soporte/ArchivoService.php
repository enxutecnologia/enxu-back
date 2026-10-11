<?php

namespace App\Services\Soporte;

use App\Exceptions\DatosInvalidosException;

class ArchivoService
{
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];

    /**
     * @param string|null $contenidoBase64 Cadena base64 (puede incluir data URI)
     * @param string $directorioRelativo Ruta relativa dentro de /public donde almacenar
     * @param array $mimePermitidos Lista de MIME permitidos
     * @param int $tamanioMaximoBytes Límite en bytes
     * @param string|null $rutaActual Ruta existente para reemplazo
     */
    public function guardarImagenBase64(
        ?string $contenidoBase64,
        string $directorioRelativo,
        array $mimePermitidos = ['image/jpeg', 'image/png', 'image/gif'],
        int $tamanioMaximoBytes = 5242880,
        ?string $rutaActual = null
    ): ?string {
        if ($contenidoBase64 === null) {
            return $rutaActual;
        }

        $contenidoBase64 = trim($contenidoBase64);
        if ($contenidoBase64 === '') {
            $this->eliminarArchivo($rutaActual);
            return null;
        }

        [$mime, $datosBase64] = $this->extraerMetadataBase64($contenidoBase64);

        $binario = base64_decode($datosBase64, true);
        if ($binario === false) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo decodificar la imagen en base64');
        }

        if (strlen($binario) > $tamanioMaximoBytes) {
            throw new DatosInvalidosException('imagen', '', 'La imagen excede el tamaño permitido (5MB)');
        }

        // El MIME declarado (data URI) no es confiable: se detecta del contenido real
        $mime = $this->detectarMime($binario);

        if (!$mime || !in_array($mime, $mimePermitidos, true)) {
            throw new DatosInvalidosException('imagen', '', 'Formato de imagen no permitido');
        }

        $extension = self::MIME_EXTENSIONS[$mime] ?? $this->inferirExtension($mime);
        if (!$extension) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo determinar la extensión de la imagen');
        }

        $rutaRelativa = rtrim($directorioRelativo, '/');
        //$directorioFisico = __DIR__ . '/../../public/' . $rutaRelativa;
        $directorioFisico = __DIR__ . '/../../../public/' . $rutaRelativa;
        if (!is_dir($directorioFisico) && !mkdir($directorioFisico, 0775, true) && !is_dir($directorioFisico)) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo crear el directorio de almacenamiento');
        }

        $nombreArchivo = uniqid('archivo_', true) . '.' . $extension;
        $rutaCompleta = $directorioFisico . '/' . $nombreArchivo;

        if (file_put_contents($rutaCompleta, $binario) === false) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo guardar la imagen');
        }

        if ($rutaActual) {
            $this->eliminarArchivo($rutaActual);
        }

        return $rutaRelativa . '/' . $nombreArchivo;
    }

    /**
     * @param array|null $archivo Datos provenientes de $_FILES['campo']
     */
    public function guardarImagenDesdeArchivo(
        ?array $archivo,
        string $directorioRelativo,
        array $mimePermitidos = ['image/jpeg', 'image/png', 'image/gif'],
        int $tamanioMaximoBytes = 5242880,
        ?string $rutaActual = null
    ): ?string {
        if ($archivo === null) {
            return $rutaActual;
        }

        $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return $rutaActual;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new DatosInvalidosException('imagen', '', 'Error al subir la imagen');
        }

        $size = (int) ($archivo['size'] ?? 0);
        if ($size <= 0) {
            throw new DatosInvalidosException('imagen', '', 'La imagen está vacía');
        }

        if ($size > $tamanioMaximoBytes) {
            throw new DatosInvalidosException('imagen', '', 'La imagen excede el tamaño permitido (5MB)');
        }

        $tmpName = $archivo['tmp_name'] ?? null;
        if (!$tmpName || !is_uploaded_file($tmpName)) {
            throw new DatosInvalidosException('imagen', '', 'El archivo subido no es válido');
        }

        // El MIME declarado por el cliente no es confiable: se detecta del contenido real
        $mime = $this->detectarMime(file_get_contents($tmpName));

        if (!$mime || !in_array($mime, $mimePermitidos, true)) {
            throw new DatosInvalidosException('imagen', '', 'Formato de imagen no permitido');
        }

        // La extensión se deriva del MIME real, nunca del nombre que envía el cliente
        $extension = self::MIME_EXTENSIONS[$mime] ?? null;

        if (!$extension) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo determinar la extensión de la imagen');
        }

        $rutaRelativa = rtrim($directorioRelativo, '/');
        //$directorioFisico = __DIR__ . '/../../public/' . $rutaRelativa;
          $directorioFisico = __DIR__ . '/../../../public/' . $rutaRelativa;
        if (!is_dir($directorioFisico) && !mkdir($directorioFisico, 0775, true) && !is_dir($directorioFisico)) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo crear el directorio de almacenamiento');
        }

        $nombreArchivo = uniqid('archivo_', true) . '.' . strtolower($extension);
        $rutaCompleta = $directorioFisico . '/' . $nombreArchivo;

        if (!move_uploaded_file($tmpName, $rutaCompleta)) {
            throw new DatosInvalidosException('imagen', '', 'No se pudo guardar la imagen');
        }

        if ($rutaActual) {
            $this->eliminarArchivo($rutaActual);
        }

        return $rutaRelativa . '/' . $nombreArchivo;
    }

    private function extraerMetadataBase64(string $contenido): array
    {
        $contenido = trim($contenido);
        if (str_contains($contenido, ',')) {
            [$cabecera, $datos] = explode(',', $contenido, 2);
            if (preg_match('/data:(.*?);base64/', $cabecera, $coincidencias)) {
                return [$coincidencias[1] ?? null, $datos];
            }
            return [null, $datos];
        }

        return [null, $contenido];
    }

    private function detectarMime(string $binario): ?string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_buffer($finfo, $binario);
                finfo_close($finfo);
                return $mime ?: null;
            }
        }
        return null;
    }

    private function inferirExtension(string $mime): ?string
    {
        $partes = explode('/', $mime);
        return $partes[1] ?? null;
    }

    public function eliminarArchivo(?string $rutaRelativa): void
    {
        if (!$rutaRelativa) {
            return;
        }

       // $ruta = __DIR__ . '/../../public/' . ltrim($rutaRelativa, '/');
       $ruta = __DIR__ . '/../../../public/' . ltrim($rutaRelativa, '/');
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}
