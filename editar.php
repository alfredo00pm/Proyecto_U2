<?php
require_once __DIR__ . '/conexion.php';

$pdo = conectarDB();
$generos = obtenerGeneros($pdo);
$origenes = obtenerOrigenes($pdo);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id || $id <= 0) {
    header('Location: index.php#comunidad');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM recomendaciones WHERE id = ?');
$stmt->execute([$id]);
$registro = $stmt->fetch();

if (!$registro) {
    header('Location: index.php?msg=no_encontrado#comunidad');
    exit;
}

$errores = [];
$valores = $registro;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validacion = validarRecomendacion($_POST, $generos, $origenes);
    $valores = array_merge($registro, $validacion['datos']);
    $errores = $validacion['errores'];

    if (empty($errores)) {
        $sql = 'UPDATE recomendaciones
                SET nombre = ?, correo = ?, cancion = ?, artista = ?, album = ?,
                    id_genero = ?, id_origen = ?, motivo = ?, publicar = ?
                WHERE id = ?';
        $update = $pdo->prepare($sql);
        $update->execute([
            $valores['nombre'],
            $valores['correo'],
            $valores['cancion'],
            $valores['artista'],
            $valores['album'] !== '' ? $valores['album'] : null,
            $valores['id_genero'],
            $valores['id_origen'],
            $valores['motivo'],
            $valores['publicar'],
            $id,
        ]);

        header('Location: index.php?msg=actualizado#comunidad');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Recomendación - RITMO</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="pagina-detalle">

  <nav class="navbar">
    <a href="index.php" class="navbar-brand">
      <span class="badge-static">RITMO SQL</span>
      <span>Editar recomendación #<?= (int) $id ?></span>
    </a>
    <ul class="navbar-links">
      <li><a href="index.php#comunidad">← Volver a la comunidad</a></li>
      <li><a href="index.php#top">Inicio</a></li>
    </ul>
  </nav>

  <main class="contenido-gris" style="width: 100%; margin-top: 20px;">
    <div class="contenedor-formulario">
      <h2>Editar recomendación musical</h2>
      <p class="desc-formulario">
        Modifica los datos del registro guardado en MySQL y presiona "Guardar cambios".
      </p>

      <?php if (!empty($errores)): ?>
        <div class="alerta-crud alerta-error">
          <strong>Por favor corrige lo siguiente:</strong>
          <ul>
            <?php foreach ($errores as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="editar.php?id=<?= (int) $id ?>" method="post" class="formulario-musica">
        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="fila-inputs">
          <div class="campo">
            <label for="nombre">Tu nombre o apodo:</label>
            <input type="text" id="nombre" name="nombre" value="<?= e($valores['nombre']) ?>" required>
          </div>

          <div class="campo">
            <label for="correo">Tu correo electrónico:</label>
            <input type="email" id="correo" name="correo" value="<?= e($valores['correo']) ?>" required>
          </div>
        </div>

        <div class="fila-inputs">
          <div class="campo">
            <label for="cancion">Nombre de la canción:</label>
            <input type="text" id="cancion" name="cancion" value="<?= e($valores['cancion']) ?>" required>
          </div>

          <div class="campo">
            <label for="artista">Artista o banda:</label>
            <input type="text" id="artista" name="artista" value="<?= e($valores['artista']) ?>" required>
          </div>
        </div>

        <div class="fila-inputs">
          <div class="campo">
            <label for="album">Álbum (opcional):</label>
            <input type="text" id="album" name="album" value="<?= e($valores['album'] ?? '') ?>">
          </div>

          <div class="campo">
            <label for="id_genero">Género musical:</label>
            <select id="id_genero" name="id_genero" required>
              <option value="">-- Selecciona un género --</option>
              <?php foreach ($generos as $idGen => $etiqueta): ?>
                <option value="<?= (int) $idGen ?>" <?= ((int) $valores['id_genero'] === (int) $idGen) ? 'selected' : '' ?>>
                  <?= e($etiqueta) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="campo">
          <label>¿Cómo conociste esta canción?</label>
          <div class="opciones-radio">
            <?php foreach ($origenes as $idOrig => $etiqueta): ?>
              <label>
                <input type="radio" name="id_origen" value="<?= (int) $idOrig ?>" <?= ((int) $valores['id_origen'] === (int) $idOrig) ? 'checked' : '' ?>>
                <?= e($etiqueta) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="campo">
          <label for="motivo">¿Por qué la recomiendas?</label>
          <textarea id="motivo" name="motivo" rows="4" required><?= e($valores['motivo']) ?></textarea>
        </div>

        <div class="campo-check">
          <label>
            <input type="checkbox" name="publicar" <?= ((int) $valores['publicar'] === 1) ? 'checked' : '' ?>>
            Acepto que mi nombre aparezca junto a la recomendación en la página.
          </label>
        </div>

        <div class="botones-form">
          <button type="submit" class="btn-enviar">Guardar cambios</button>
          <a href="index.php#comunidad" class="btn-limpiar" style="text-decoration: none; display: inline-block;">Cancelar</a>
        </div>
      </form>
    </div>
  </main>

  <div id="accesibilidad" class="footer-accesibilidad">
    <p>Accesibilidad Visual • Cambia entre Modo Oscuro y Modo Claro</p>
    <input type="checkbox" id="modo-luz-toggle" class="theme-checkbox" aria-label="Cambiar modo de luz">
    <label for="modo-luz-toggle" class="theme-toggle-btn">
      <span class="texto-cuando-oscuro">☀️ Activar Modo Claro (Luz)</span>
      <span class="texto-cuando-claro">🌙 Volver a Modo Oscuro</span>
    </label>
  </div>

</body>
</html>
