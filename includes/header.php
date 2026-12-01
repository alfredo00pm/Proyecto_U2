<?php
$usuarioNav = usuarioActual();
$paginaActual = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$titulo = $tituloPagina ?? 'RITMO - Recomendaciones de Música';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body id="top" class="<?= isset($claseBody) ? e($claseBody) : '' ?>">

  <nav class="navbar navbar-expand-lg navbar-dark ritmo-navbar sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
        <span class="logo-titulo">RITMO</span>
        <span class="badge badge-ritmo d-none d-sm-inline-block">Catálogo Musical</span>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="menuPrincipal">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link <?= $paginaActual === 'index.php' ? 'active' : '' ?>" href="index.php#top">Inicio</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="index.php#canciones">Canciones</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="index.php#comunidad">Comunidad</a>
          </li>

          <?php if ($usuarioNav !== null): ?>
            <li class="nav-item">
              <a class="nav-link <?= $paginaActual === 'crear.php' ? 'active' : '' ?>" href="crear.php">
                <i class="bi bi-plus-circle me-1"></i>Recomendar
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $paginaActual === 'mis_recomendaciones.php' ? 'active' : '' ?>" href="mis_recomendaciones.php">
                <i class="bi bi-music-note-list me-1"></i>Mis aportes
              </a>
            </li>
            <?php if (($usuarioNav['rol'] ?? '') === 'admin'): ?>
              <li class="nav-item">
                <a class="nav-link text-warning fw-semibold <?= $paginaActual === 'admin.php' ? 'active' : '' ?>" href="admin.php">
                  <i class="bi bi-shield-lock me-1"></i>Panel Admin
                </a>
              </li>
            <?php endif; ?>
          <?php endif; ?>
        </ul>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <?php if ($usuarioNav !== null): ?>
            <span class="badge rounded-pill text-bg-dark border border-secondary px-3 py-2">
              <i class="bi bi-person-circle me-1 text-warning"></i>
              <?= e($usuarioNav['nombre']) ?>
              <span class="text-warning ms-1">(<?= e($usuarioNav['rol']) ?>)</span>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm" id="btnCerrarSesion">
              <i class="bi bi-box-arrow-right me-1"></i>Salir
            </a>
          <?php else: ?>
            <a href="login.php" class="btn btn-outline-light btn-sm">Iniciar sesión</a>
            <a href="registro.php" class="btn btn-ritmo btn-sm">Registrarse</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
