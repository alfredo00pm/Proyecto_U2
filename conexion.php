<?php
// Conexion a MySQL con PDO y funciones de apoyo para el sitio

function conectarDB(): PDO
{
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // MAMP en Mac usa puerto 8889 y clave root; en XAMPP o hosting suele ser 3306
    $conexiones = [
        [
            'dsn'  => 'mysql:host=127.0.0.1;port=8889;dbname=ritmo_db;charset=utf8mb4',
            'user' => 'root',
            'pass' => 'root',
        ],
        [
            'dsn'  => 'mysql:unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock;dbname=ritmo_db;charset=utf8mb4',
            'user' => 'root',
            'pass' => 'root',
        ],
        [
            'dsn'  => 'mysql:host=127.0.0.1;port=3306;dbname=ritmo_db;charset=utf8mb4',
            'user' => 'root',
            'pass' => '',
        ],
    ];

    $ultimoError = null;
    foreach ($conexiones as $cfg) {
        try {
            return new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], $opciones);
        } catch (PDOException $ex) {
            $ultimoError = $ex;
        }
    }

    throw new RuntimeException('No se pudo conectar con la base de datos: ' . ($ultimoError ? $ultimoError->getMessage() : 'error desconocido'));
}

function e(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function obtenerGeneros(PDO $pdo): array
{
    $filas = $pdo->query('SELECT id_genero, nombre_genero FROM generos ORDER BY id_genero ASC')->fetchAll();
    $lista = [];
    foreach ($filas as $f) {
        $lista[(int) $f['id_genero']] = $f['nombre_genero'];
    }
    return $lista;
}

function obtenerOrigenes(PDO $pdo): array
{
    $filas = $pdo->query('SELECT id_origen, descripcion FROM origenes ORDER BY id_origen ASC')->fetchAll();
    $lista = [];
    foreach ($filas as $f) {
        $lista[(int) $f['id_origen']] = $f['descripcion'];
    }
    return $lista;
}

// Deja solo etiquetas basicas del editor Summernote y quita scripts/eventos raros
function limpiarHtmlEnriquecido(string $html): string
{
    $permitidas = '<p><br><b><strong><i><em><u><s><ul><ol><li><blockquote><h3><h4><h5><span><a>';
    $limpio = strip_tags($html, $permitidas);
    $limpio = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $limpio);
    $limpio = preg_replace('/javascript\s*:/i', '', $limpio);
    return trim((string) $limpio);
}

function validarRecomendacion(array $post, array $generos, array $origenes): array
{
    $primerOrigen = !empty($origenes) ? (int) array_key_first($origenes) : 1;

    $motivoLimpio = limpiarHtmlEnriquecido((string) ($post['motivo'] ?? ''));
    $motivoTextoPlano = trim(html_entity_decode(strip_tags($motivoLimpio), ENT_QUOTES, 'UTF-8'));

    $datos = [
        'nombre'    => trim((string) ($post['nombre'] ?? '')),
        'correo'    => trim((string) ($post['correo'] ?? '')),
        'cancion'   => trim((string) ($post['cancion'] ?? '')),
        'artista'   => trim((string) ($post['artista'] ?? '')),
        'album'     => trim((string) ($post['album'] ?? '')),
        'id_genero' => (int) ($post['id_genero'] ?? 0),
        'id_origen' => (int) ($post['id_origen'] ?? $primerOrigen),
        'motivo'    => $motivoLimpio,
        'publicar'  => isset($post['publicar']) && $post['publicar'] !== '0' ? 1 : 0,
    ];

    $errores = [];
    if ($datos['nombre'] === '') {
        $errores[] = 'El nombre o apodo es obligatorio.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($datos['cancion'] === '') {
        $errores[] = 'El nombre de la canción es obligatorio.';
    }
    if ($datos['artista'] === '') {
        $errores[] = 'El artista o banda es obligatorio.';
    }
    if (!array_key_exists($datos['id_genero'], $generos)) {
        $errores[] = 'Selecciona un género musical válido.';
    }
    if (!array_key_exists($datos['id_origen'], $origenes)) {
        $datos['id_origen'] = $primerOrigen;
    }
    if ($motivoTextoPlano === '') {
        $errores[] = 'Cuéntanos por qué recomiendas la canción.';
    }

    return ['datos' => $datos, 'errores' => $errores];
}

// Valida formato y peso real antes de guardar imagen o PDF en uploads/
function guardarArchivoSubido(array $archivo, string $tipo): array
{
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ruta' => null, 'error' => null];
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return ['ruta' => null, 'error' => 'Hubo un problema al subir el archivo (' . $tipo . ').'];
    }

    if ($tipo === 'imagen') {
        $maxBytes = 3 * 1024 * 1024;
        $extPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
        $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
        $subcarpeta = 'uploads/imagenes';
        $prefijo = 'img_';
        $etiqueta = 'imagen (JPG, PNG o WEBP, máximo 3 MB)';
    } else {
        $maxBytes = 5 * 1024 * 1024;
        $extPermitidas = ['pdf'];
        $mimesPermitidos = ['application/pdf'];
        $subcarpeta = 'uploads/pdfs';
        $prefijo = 'pdf_';
        $etiqueta = 'archivo PDF (máximo 5 MB)';
    }

    if ((int) $archivo['size'] <= 0 || (int) $archivo['size'] > $maxBytes) {
        return ['ruta' => null, 'error' => 'El archivo excede el tamaño permitido para ' . $etiqueta . '.'];
    }

    $ext = strtolower(pathinfo((string) $archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extPermitidas, true)) {
        return ['ruta' => null, 'error' => 'Formato no válido. Sube una ' . $etiqueta . '.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = $finfo ? finfo_file($finfo, $archivo['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!in_array($mimeReal, $mimesPermitidos, true)) {
        return ['ruta' => null, 'error' => 'El contenido del archivo no corresponde a un ' . $etiqueta . '.'];
    }

    $carpetaDestino = __DIR__ . '/' . $subcarpeta;
    if (!is_dir($carpetaDestino) && !mkdir($carpetaDestino, 0775, true)) {
        return ['ruta' => null, 'error' => 'No se pudo preparar la carpeta de subidas en el servidor.'];
    }

    $nombreNuevo = $prefijo . bin2hex(random_bytes(8)) . '.' . $ext;
    $rutaRelativa = $subcarpeta . '/' . $nombreNuevo;
    $rutaCompleta = __DIR__ . '/' . $rutaRelativa;

    if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        return ['ruta' => null, 'error' => 'No se pudo guardar el archivo en el servidor.'];
    }

    return ['ruta' => $rutaRelativa, 'error' => null];
}

function borrarArchivoAnterior(?string $rutaRelativa): void
{
    if (!$rutaRelativa) {
        return;
    }
    $ruta = __DIR__ . '/' . ltrim($rutaRelativa, '/');
    if (strpos(realpath(dirname($ruta)) ?: '', realpath(__DIR__ . '/uploads') ?: '___') === 0 && is_file($ruta)) {
        @unlink($ruta);
    }
}
