<?php
require_once __DIR__ . '/conexion.php';

$pdo = conectarDB();
$generos = obtenerGeneros($pdo);
$origenes = obtenerOrigenes($pdo);
$primerOrigen = !empty($origenes) ? (int) array_key_first($origenes) : 1;

$erroresCrear = [];
$formValores = [
    'nombre'    => '',
    'correo'    => '',
    'cancion'   => '',
    'artista'   => '',
    'album'     => '',
    'id_genero' => 0,
    'id_origen' => $primerOrigen,
    'motivo'    => '',
    'publicar'  => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $validacion = validarRecomendacion($_POST, $generos, $origenes);
        $formValores = $validacion['datos'];
        $erroresCrear = $validacion['errores'];

        if (empty($erroresCrear)) {
            $sql = 'INSERT INTO recomendaciones (nombre, correo, cancion, artista, album, id_genero, id_origen, motivo, publicar)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $formValores['nombre'],
                $formValores['correo'],
                $formValores['cancion'],
                $formValores['artista'],
                $formValores['album'] !== '' ? $formValores['album'] : null,
                $formValores['id_genero'],
                $formValores['id_origen'],
                $formValores['motivo'],
                $formValores['publicar'],
            ]);

            header('Location: index.php?msg=creado#comunidad');
            exit;
        }
    } elseif ($accion === 'eliminar') {
        $idEliminar = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($idEliminar && $idEliminar > 0) {
            $stmt = $pdo->prepare('DELETE FROM recomendaciones WHERE id = ?');
            $stmt->execute([$idEliminar]);
            header('Location: index.php?msg=eliminado#comunidad');
            exit;
        }
    }
}

$busqueda = trim((string) ($_GET['q'] ?? ''));
$filtroGenero = (int) ($_GET['genero_filtro'] ?? 0);

$condiciones = [];
$parametros = [];

if ($busqueda !== '') {
    $condiciones[] = '(r.cancion LIKE ? OR r.artista LIKE ? OR r.album LIKE ? OR r.nombre LIKE ?)';
    $like = '%' . $busqueda . '%';
    array_push($parametros, $like, $like, $like, $like);
}
if ($filtroGenero > 0 && array_key_exists($filtroGenero, $generos)) {
    $condiciones[] = 'r.id_genero = ?';
    $parametros[] = $filtroGenero;
}

$sqlConsulta = 'SELECT r.*, g.nombre_genero, o.descripcion AS nombre_origen
                FROM recomendaciones r
                INNER JOIN generos g ON r.id_genero = g.id_genero
                INNER JOIN origenes o ON r.id_origen = o.id_origen';
if (!empty($condiciones)) {
    $sqlConsulta .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sqlConsulta .= ' ORDER BY r.id DESC';

$stmtLista = $pdo->prepare($sqlConsulta);
$stmtLista->execute($parametros);
$recomendaciones = $stmtLista->fetchAll();

$mensajesMapa = [
    'creado'        => ['tipo' => 'exito', 'texto' => '¡Recomendación guardada en MySQL correctamente!'],
    'actualizado'   => ['tipo' => 'exito', 'texto' => '¡Recomendación actualizada correctamente!'],
    'eliminado'     => ['tipo' => 'exito', 'texto' => 'Recomendación eliminada de la base de datos.'],
    'no_encontrado' => ['tipo' => 'error', 'texto' => 'No se encontró la recomendación solicitada.'],
];
$msgClave = (string) ($_GET['msg'] ?? '');
$mensajeEstado = $mensajesMapa[$msgClave] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recomendaciones de Música - Catálogo</title>
  <link rel="stylesheet" href="style.css">
</head>
<body id="top">

  <!-- parte de arriba con el fondo naranja y menu -->
  <header class="encabezado">
    <div class="contenedor nav-barra">
      <div class="logo">
        <span class="logo-titulo">RITMO</span>
        <span class="logo-sub">Catálogo de canciones y álbumes recomendados</span>
      </div>

      <nav class="menu">
        <ul>
          <li><a href="#top">Inicio</a></li>
          <li><a href="#canciones">Canciones</a></li>
          <li><a href="#albumes">Álbumes</a></li>
          <li><a href="#criterios">Categorías</a></li>
          <li><a href="#recomendar">Recomendar</a></li>
          <li><a href="#comunidad">Comunidad</a></li>
          <li><a href="#accesibilidad">Modo Luz</a></li>
        </ul>
      </nav>
    </div>

    <!-- bienvenida principal -->
    <div class="contenedor inicio">
      <p class="etiqueta-arriba">Recomendación destacada</p>
      <h1>Mi Página de Recomendación Musical</h1>
      <p class="descripcion-inicio">
        Exploramos canciones y álbumes de distintos géneros con su ficha técnica, mensaje del artista y fragmentos de letra.
      </p>

      <div class="botones-inicio">
        <a href="cancion-houdini.html" class="btn-primario">Ver canción destacada</a>
        <a href="#recomendar" class="btn-borde">Recomendar una canción</a>
      </div>

      <ul class="lista-generos">
        <li><strong>Secciones:</strong></li>
        <li><a href="#seleccion-1">Selección 1</a></li>
        <li><a href="#seleccion-2">Selección 2</a></li>
        <li><a href="#seleccion-3">Selección 3</a></li>
        <li><a href="#albumes">Álbum Destacado</a></li>
      </ul>
    </div>
  </header>


  <!-- aqui empieza lo gris oscuro cuando haces scroll -->
  <main class="contenido-gris">

    <section id="canciones" class="seccion">
      <div class="titulo-seccion">
        <h2>Canciones Recomendadas</h2>
        <a href="#recomendar" class="link-simple">¿Falta alguna? Recomiéndala →</a>
      </div>

      <!-- primer div de 3 canciones -->
      <div id="seleccion-1" class="grupo-canciones">
        <h3>Selección 1</h3>

        <div class="fila-canciones">

          <!-- cancion 1: Houdini -->
          <div class="cancion-card">
            <img src="img/houdini.jpg" alt="Portada Houdini - Dua Lipa">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Houdini (Extended)</p>
                <p><strong>Álbum:</strong> Radical Optimism</p>
                <p><strong>Duración:</strong> 5:53</p>
                <p><strong>Artista:</strong> Dua Lipa</p>
              </div>
              <a href="cancion-houdini.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

          <!-- cancion 2: Oblivion -->
          <div class="cancion-card">
            <img src="img/oblivion.jpg" alt="Portada Oblivion - Grimes">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Oblivion</p>
                <p><strong>Álbum:</strong> Visions</p>
                <p><strong>Duración:</strong> 4:11</p>
                <p><strong>Artista:</strong> Grimes</p>
              </div>
              <a href="cancion-oblivion.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

          <!-- cancion 3: Innerbloom -->
          <div class="cancion-card">
            <img src="img/innerbloom.jpg" alt="Portada Innerbloom - RÜFÜS DU SOL">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Innerbloom</p>
                <p><strong>Álbum:</strong> Bloom</p>
                <p><strong>Duración:</strong> 9:38</p>
                <p><strong>Artista:</strong> RÜFÜS DU SOL</p>
              </div>
              <a href="cancion-innerbloom.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

        </div>
      </div>


      <!-- segundo div de 3 canciones -->
      <div id="seleccion-2" class="grupo-canciones">
        <h3>Selección 2</h3>

        <div class="fila-canciones">

          <!-- cancion 4: CAN'T SAY -->
          <div class="cancion-card">
            <img src="img/cant-say.jpg" alt="Portada CAN'T SAY - Travis Scott">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> CAN'T SAY</p>
                <p><strong>Álbum:</strong> ASTROWORLD</p>
                <p><strong>Duración:</strong> 3:18</p>
                <p><strong>Artista:</strong> Travis Scott</p>
              </div>
              <a href="cancion-cant-say.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

          <!-- cancion 5: Tiramisu -->
          <div class="cancion-card">
            <img src="img/tiramisu.jpg" alt="Portada Tiramisu - Don Toliver">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Tiramisu</p>
                <p><strong>Álbum:</strong> OCTANE</p>
                <p><strong>Duración:</strong> 2:18</p>
                <p><strong>Artista:</strong> Don Toliver</p>
              </div>
              <a href="cancion-tiramisu.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

          <!-- cancion 6: CHIHIRO -->
          <div class="cancion-card">
            <img src="img/chihiro.jpg" alt="Portada CHIHIRO - Billie Eilish">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> CHIHIRO</p>
                <p><strong>Álbum:</strong> HIT ME HARD AND SOFT</p>
                <p><strong>Duración:</strong> 5:03</p>
                <p><strong>Artista:</strong> Billie Eilish</p>
              </div>
              <a href="cancion-chihiro.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

        </div>
      </div>


      <!-- tercer div de 3 canciones -->
      <div id="seleccion-3" class="grupo-canciones">
        <h3>Selección 3</h3>

        <div class="fila-canciones">

          <!-- cancion 7: Bad Dream -->
          <div class="cancion-card">
            <img src="img/bad-dream.jpg" alt="Portada Bad Dream - Cannons">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Bad Dream</p>
                <p><strong>Álbum:</strong> Fever Dream</p>
                <p><strong>Duración:</strong> 3:22</p>
                <p><strong>Artista:</strong> Cannons</p>
              </div>
              <a href="cancion-bad-dream.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

          <!-- cancion 8: Be the One -->
          <div class="cancion-card">
            <img src="img/be-the-one.jpg" alt="Portada Be the One - Dua Lipa">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Be the One</p>
                <p><strong>Álbum:</strong> Dua Lipa (Deluxe)</p>
                <p><strong>Duración:</strong> 3:22</p>
                <p><strong>Artista:</strong> Dua Lipa</p>
              </div>
              <a href="cancion-be-the-one.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

          <!-- cancion 9: COLMILLO -->
          <div class="cancion-card">
            <img src="img/colmillo.jpg" alt="Portada COLMILLO - Tainy">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> COLMILLO</p>
                <p><strong>Álbum:</strong> DATA</p>
                <p><strong>Duración:</strong> 4:25</p>
                <p><strong>Artista:</strong> Tainy, J Balvin &amp; Young Miko</p>
              </div>
              <a href="cancion-colmillo.html" class="btn-ver-mas">Ver más</a>
            </div>
          </div>

        </div>
      </div>
    </section>


    <!-- seccion de album destacado (conecta con cancion-send-my-love.html) -->
    <section id="albumes" class="seccion">
      <div class="titulo-seccion">
        <h2>Álbum y Tema Especial</h2>
      </div>

      <div class="grupo-canciones">
        <h3>Selección Especial: Álbum 25</h3>
        <div class="fila-canciones">
          <div class="cancion-card album-card">
            <img src="img/send-my-love.jpg" alt="Portada 25 - Send My Love - Adele">
            <div class="info-cancion">
              <div class="datos">
                <p><strong>Título:</strong> Send My Love (To Your New Lover)</p>
                <p><strong>Álbum:</strong> 25 (2015)</p>
                <p><strong>Duración:</strong> 3:43</p>
                <p><strong>Artista:</strong> Adele</p>
              </div>
              <a href="cancion-send-my-love.html" class="btn-ver-mas">Ver ficha</a>
            </div>
          </div>
        </div>
      </div>
    </section>


    <!-- seccion de categorias -->
    <section id="criterios" class="seccion">
      <div class="titulo-seccion">
        <h2>Cómo clasificamos nuestras recomendaciones</h2>
      </div>

      <div class="caja-criterios">
        <div class="criterio-item">
          <span class="etiqueta etq-favorita">Favorita del mes</span>
          <p>Canciones que destacan por su producción, ritmo o concepto dentro de su álbum.</p>
        </div>

        <div class="criterio-item">
          <span class="etiqueta etq-comunidad">De la comunidad</span>
          <p>Recomendaciones enviadas por visitantes a través de nuestro formulario.</p>
        </div>

        <div class="criterio-item">
          <span class="etiqueta etq-descubrimiento">Ficha completa</span>
          <p>Cada tarjeta incluye su propia página con historia de la canción y fragmento de letra.</p>
        </div>
      </div>
    </section>


    <!-- seccion del formulario conectado a MySQL (CRUD) -->
    <section id="recomendar" class="seccion">
      <div class="contenedor-formulario">
        <h2>¿Tienes una canción para recomendarnos?</h2>
        <p class="desc-formulario">
          Llena este formulario para guardar una canción o álbum en la base de datos y que aparezca en el catálogo de la comunidad.
        </p>

        <?php if (!empty($erroresCrear)): ?>
          <div class="alerta-crud alerta-error">
            <strong>Revisa los campos del formulario:</strong>
            <ul>
              <?php foreach ($erroresCrear as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="index.php#recomendar" method="post" class="formulario-musica">
          <input type="hidden" name="accion" value="crear">

          <div class="fila-inputs">
            <div class="campo">
              <label for="nombre">Tu nombre o apodo:</label>
              <input type="text" id="nombre" name="nombre" placeholder="Ej. Alex" value="<?= e($formValores['nombre']) ?>" required>
            </div>

            <div class="campo">
              <label for="correo">Tu correo electrónico:</label>
              <input type="email" id="correo" name="correo" placeholder="ejemplo@correo.com" value="<?= e($formValores['correo']) ?>" required>
            </div>
          </div>

          <div class="fila-inputs">
            <div class="campo">
              <label for="cancion">Nombre de la canción:</label>
              <input type="text" id="cancion" name="cancion" placeholder="Ej. Instant Crush" value="<?= e($formValores['cancion']) ?>" required>
            </div>

            <div class="campo">
              <label for="artista">Artista o banda:</label>
              <input type="text" id="artista" name="artista" placeholder="Ej. Daft Punk" value="<?= e($formValores['artista']) ?>" required>
            </div>
          </div>

          <div class="fila-inputs">
            <div class="campo">
              <label for="album">Álbum (opcional):</label>
              <input type="text" id="album" name="album" placeholder="Ej. Random Access Memories" value="<?= e($formValores['album']) ?>">
            </div>

            <div class="campo">
              <label for="id_genero">Género musical:</label>
              <select id="id_genero" name="id_genero" required>
                <option value="">-- Selecciona un género --</option>
                <?php foreach ($generos as $idGen => $etiqueta): ?>
                  <option value="<?= (int) $idGen ?>" <?= ((int) $formValores['id_genero'] === (int) $idGen) ? 'selected' : '' ?>>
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
                  <input type="radio" name="id_origen" value="<?= (int) $idOrig ?>" <?= ((int) $formValores['id_origen'] === (int) $idOrig) ? 'checked' : '' ?>>
                  <?= e($etiqueta) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="campo">
            <label for="motivo">¿Por qué la recomiendas?</label>
            <textarea id="motivo" name="motivo" rows="4" placeholder="Cuéntanos qué es lo que más te gusta de esta canción..." required><?= e($formValores['motivo']) ?></textarea>
          </div>

          <div class="campo-check">
            <label>
              <input type="checkbox" name="publicar" <?= ($formValores['publicar'] === 1) ? 'checked' : '' ?>>
              Acepto que mi nombre aparezca junto a la recomendación en la página.
            </label>
          </div>

          <div class="botones-form">
            <button type="submit" class="btn-enviar">Guardar recomendación</button>
            <button type="reset" class="btn-limpiar">Limpiar datos</button>
          </div>

        </form>
      </div>
    </section>

    <!-- seccion de lectura, filtrado, edicion y eliminacion (CRUD SQL) -->
    <section id="comunidad" class="seccion">
      <div class="titulo-seccion">
        <h2>Recomendaciones de la Comunidad (<?= count($recomendaciones) ?>)</h2>
        <a href="#recomendar" class="link-simple">+ Agregar nueva →</a>
      </div>

      <?php if ($mensajeEstado !== null): ?>
        <div class="alerta-crud <?= $mensajeEstado['tipo'] === 'exito' ? 'alerta-exito' : 'alerta-error' ?>">
          <?= e($mensajeEstado['texto']) ?>
        </div>
      <?php endif; ?>

      <form action="index.php#comunidad" method="get" class="barra-filtro">
        <input type="text" name="q" placeholder="Buscar por canción, artista, álbum o usuario..." value="<?= e($busqueda) ?>">
        <select name="genero_filtro">
          <option value="0">Todos los géneros</option>
          <?php foreach ($generos as $idGen => $etiqueta): ?>
            <option value="<?= (int) $idGen ?>" <?= ($filtroGenero === (int) $idGen) ? 'selected' : '' ?>>
              <?= e($etiqueta) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-enviar">Buscar</button>
        <?php if ($busqueda !== '' || $filtroGenero > 0): ?>
          <a href="index.php#comunidad" class="btn-limpiar" style="text-decoration: none;">Ver todas</a>
        <?php endif; ?>
      </form>

      <?php if (empty($recomendaciones)): ?>
        <div class="grupo-canciones vacio-comunidad">
          <p>No hay recomendaciones registradas con ese criterio todavía. ¡Sé el primero en agregar una!</p>
        </div>
      <?php else: ?>
        <div class="grid-comunidad">
          <?php foreach ($recomendaciones as $item): ?>
            <article class="card-comunidad">
              <div class="card-comunidad-top">
                <span class="badge-genero"><?= e($item['nombre_genero']) ?></span>
                <span class="fecha-registro"><?= e(date('d/m/Y', strtotime($item['fecha_registro']))) ?></span>
              </div>

              <h3><?= e($item['cancion']) ?></h3>
              <p class="artista-comunidad"><strong>Artista:</strong> <?= e($item['artista']) ?></p>
              <?php if (!empty($item['album'])): ?>
                <p class="album-comunidad"><strong>Álbum:</strong> <?= e($item['album']) ?></p>
              <?php endif; ?>

              <p class="motivo-comunidad">"<?= e($item['motivo']) ?>"</p>

              <div class="meta-comunidad">
                <span>
                  Recomendada por:
                  <strong><?= ((int) $item['publicar'] === 1) ? e($item['nombre']) : 'Anónimo' ?></strong>
                </span>
                <span>• <?= e($item['nombre_origen']) ?></span>
              </div>

              <div class="acciones-crud">
                <a href="editar.php?id=<?= (int) $item['id'] ?>" class="btn-editar">Editar</a>
                <form action="index.php#comunidad" method="post" onsubmit="return confirm('¿Seguro que deseas eliminar esta recomendación?');">
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                  <button type="submit" class="btn-eliminar">Eliminar</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </main>


  <!-- boton de modo claro / oscuro igual que en las paginas de detalle -->
  <div id="accesibilidad" class="footer-accesibilidad">
    <p>Accesibilidad Visual • Cambia entre Modo Oscuro y Modo Claro</p>
    <input type="checkbox" id="modo-luz" class="theme-checkbox" aria-label="Cambiar modo de luz">
    <label for="modo-luz" class="theme-toggle-btn">
      <span class="texto-cuando-oscuro">☀️ Activar Modo Claro (Luz)</span>
      <span class="texto-cuando-claro">🌙 Volver a Modo Oscuro</span>
    </label>
  </div>


  <!-- pie de pagina (footer) -->
  <footer id="contacto" class="pie-pagina">
    <div class="contenedor footer-columnas">

      <div class="footer-col">
        <h3>RITMO</h3>
        <p>Proyecto escolar de página web de recomendaciones musicales con HTML, CSS, PHP y MySQL (CRUD).</p>
      </div>

      <div class="footer-col">
        <h3>Explora</h3>
        <ul>
          <li><a href="#top">Inicio</a></li>
          <li><a href="#canciones">Canciones</a></li>
          <li><a href="#albumes">Álbumes</a></li>
          <li><a href="#recomendar">Formulario</a></li>
          <li><a href="#comunidad">Comunidad</a></li>
          <li><a href="modelo_er.png" target="_blank">Modelo E-R</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Contacto</h3>
        <p>contacto@ritmo-musica.com</p>
        <p class="texto-chico">Correo de ejemplo para la materia de páginas web.</p>
      </div>

    </div>

    <div class="contenedor footer-abajo">
      <p>© 2026 RITMO · Proyecto universitario de demostración.</p>
      <a href="#top">Volver arriba ↑</a>
    </div>
  </footer>

</body>
</html>

