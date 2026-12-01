<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

$usuario = requerirLogin(true);
$accion = $_POST['accion'] ?? '';

try {
    $pdo = conectarDB();
    $generos = obtenerGeneros($pdo);
    $origenes = obtenerOrigenes($pdo);

    if ($accion === 'crear') {
        $validacion = validarRecomendacion($_POST, $generos, $origenes);
        $datos = $validacion['datos'];
        $errores = $validacion['errores'];

        $resImg = guardarArchivoSubido($_FILES['portada'] ?? [], 'imagen');
        if ($resImg['error'] !== null) {
            $errores[] = $resImg['error'];
        }

        $resPdf = guardarArchivoSubido($_FILES['ficha_pdf'] ?? [], 'pdf');
        if ($resPdf['error'] !== null) {
            $errores[] = $resPdf['error'];
        }

        if (!empty($errores)) {
            borrarArchivoAnterior($resImg['ruta']);
            borrarArchivoAnterior($resPdf['ruta']);
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => implode(' ', $errores)]);
            exit;
        }

        $sql = 'INSERT INTO recomendaciones
                (id_usuario, nombre, correo, cancion, artista, album, id_genero, id_origen, motivo, imagen_ruta, pdf_ruta, publicar)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            (int) $usuario['id_usuario'],
            $datos['nombre'],
            $datos['correo'],
            $datos['cancion'],
            $datos['artista'],
            $datos['album'] !== '' ? $datos['album'] : null,
            $datos['id_genero'],
            $datos['id_origen'],
            $datos['motivo'],
            $resImg['ruta'],
            $resPdf['ruta'],
            $datos['publicar'],
        ]);

        echo json_encode([
            'ok'      => true,
            'id'      => (int) $pdo->lastInsertId(),
            'mensaje' => '¡Recomendación guardada correctamente!',
        ]);
        exit;
    }

    if ($accion === 'editar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'ID inválido.']);
            exit;
        }

        $stmtBusca = $pdo->prepare('SELECT * FROM recomendaciones WHERE id = ? LIMIT 1');
        $stmtBusca->execute([$id]);
        $actual = $stmtBusca->fetch();

        if (!$actual) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'mensaje' => 'No se encontró la recomendación.']);
            exit;
        }

        if (!puedeModificar($actual)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'No tienes permiso para editar este registro.']);
            exit;
        }

        $validacion = validarRecomendacion($_POST, $generos, $origenes);
        $datos = $validacion['datos'];
        $errores = $validacion['errores'];

        $resImg = guardarArchivoSubido($_FILES['portada'] ?? [], 'imagen');
        if ($resImg['error'] !== null) {
            $errores[] = $resImg['error'];
        }

        $resPdf = guardarArchivoSubido($_FILES['ficha_pdf'] ?? [], 'pdf');
        if ($resPdf['error'] !== null) {
            $errores[] = $resPdf['error'];
        }

        if (!empty($errores)) {
            borrarArchivoAnterior($resImg['ruta']);
            borrarArchivoAnterior($resPdf['ruta']);
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => implode(' ', $errores)]);
            exit;
        }

        $nuevaImg = $resImg['ruta'] !== null ? $resImg['ruta'] : $actual['imagen_ruta'];
        $nuevoPdf = $resPdf['ruta'] !== null ? $resPdf['ruta'] : $actual['pdf_ruta'];

        $sql = 'UPDATE recomendaciones
                SET nombre = ?, correo = ?, cancion = ?, artista = ?, album = ?,
                    id_genero = ?, id_origen = ?, motivo = ?, imagen_ruta = ?, pdf_ruta = ?, publicar = ?
                WHERE id = ?';
        $stmtUpd = $pdo->prepare($sql);
        $stmtUpd->execute([
            $datos['nombre'],
            $datos['correo'],
            $datos['cancion'],
            $datos['artista'],
            $datos['album'] !== '' ? $datos['album'] : null,
            $datos['id_genero'],
            $datos['id_origen'],
            $datos['motivo'],
            $nuevaImg,
            $nuevoPdf,
            $datos['publicar'],
            $id,
        ]);

        if ($resImg['ruta'] !== null && !empty($actual['imagen_ruta'])) {
            borrarArchivoAnterior($actual['imagen_ruta']);
        }
        if ($resPdf['ruta'] !== null && !empty($actual['pdf_ruta'])) {
            borrarArchivoAnterior($actual['pdf_ruta']);
        }

        echo json_encode([
            'ok'      => true,
            'mensaje' => 'Cambios guardados correctamente.',
        ]);
        exit;
    }

    if ($accion === 'eliminar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'ID inválido para eliminar.']);
            exit;
        }

        $stmtBusca = $pdo->prepare('SELECT * FROM recomendaciones WHERE id = ? LIMIT 1');
        $stmtBusca->execute([$id]);
        $actual = $stmtBusca->fetch();

        if (!$actual) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'mensaje' => 'La recomendación ya no existe.']);
            exit;
        }

        if (!puedeModificar($actual)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'No tienes permiso para eliminar este registro.']);
            exit;
        }

        $stmtDel = $pdo->prepare('DELETE FROM recomendaciones WHERE id = ?');
        $stmtDel->execute([$id]);

        borrarArchivoAnterior($actual['imagen_ruta'] ?? null);
        borrarArchivoAnterior($actual['pdf_ruta'] ?? null);

        echo json_encode([
            'ok'      => true,
            'mensaje' => 'Recomendación eliminada de la base de datos.',
        ]);
        exit;
    }

    if ($accion === 'cambiar_rol') {
        requerirAdmin(true);
        $idUsuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT);
        $idRol = filter_input(INPUT_POST, 'id_rol', FILTER_VALIDATE_INT);

        if (!$idUsuario || !$idRol || !in_array($idRol, [1, 2], true)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'Datos de rol inválidos.']);
            exit;
        }
        if ($idUsuario === (int) $usuario['id_usuario']) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'No puedes cambiar tu propio rol mientras estás conectado.']);
            exit;
        }

        $stmtRol = $pdo->prepare('UPDATE usuarios SET id_rol = ? WHERE id_usuario = ?');
        $stmtRol->execute([$idRol, $idUsuario]);

        echo json_encode(['ok' => true, 'mensaje' => 'Rol actualizado correctamente.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Acción no reconocida.']);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Error interno al procesar la operación.',
    ]);
}
