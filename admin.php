<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

$admin = requerirAdmin();
$usuarios = [];
$todasRecomendaciones = [];
$errorCarga = '';

try {
    $pdo = conectarDB();
    $usuarios = $pdo->query(
        'SELECT u.id_usuario, u.nombre, u.correo, u.id_rol, r.nombre_rol, u.fecha_creacion
         FROM usuarios u
         INNER JOIN roles r ON u.id_rol = r.id_rol
         ORDER BY u.id_usuario ASC'
    )->fetchAll();

    $todasRecomendaciones = $pdo->query(
        'SELECT rec.*, g.nombre_genero, o.descripcion AS nombre_origen, u.nombre AS autor_cuenta
         FROM recomendaciones rec
         INNER JOIN generos g ON rec.id_genero = g.id_genero
         INNER JOIN origenes o ON rec.id_origen = o.id_origen
         INNER JOIN usuarios u ON rec.id_usuario = u.id_usuario
         ORDER BY rec.id DESC'
    )->fetchAll();
} catch (Throwable $ex) {
    $errorCarga = 'No se pudo cargar el panel de administración.';
}

$tituloPagina = 'Panel Administrador - RITMO';
$claseBody = 'pagina-detalle';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1">
        <i class="bi bi-shield-check text-warning me-2"></i>Panel de Administración
      </h1>
      <p class="text-secondary small mb-0">Control de usuarios, roles y todas las recomendaciones del sistema.</p>
    </div>
    <a href="crear.php" class="btn btn-ritmo fw-semibold">
      <i class="bi bi-plus-lg me-1"></i>Agregar recomendación
    </a>
  </div>

  <?php if ($errorCarga !== ''): ?>
    <div class="alert alert-danger"><?= e($errorCarga) ?></div>
  <?php else: ?>
    <section class="card ritmo-card border-secondary-subtle mb-5">
      <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Usuarios registrados (<?= count($usuarios) ?>)</h2>
        <div class="table-responsive">
          <table class="table table-dark table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Registro</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios as $u): ?>
                <tr>
                  <td>#<?= (int) $u['id_usuario'] ?></td>
                  <td><?= e($u['nombre']) ?></td>
                  <td><?= e($u['correo']) ?></td>
                  <td>
                    <?php if ((int) $u['id_usuario'] === (int) $admin['id_usuario']): ?>
                      <span class="badge badge-ritmo"><?= e($u['nombre_rol']) ?> (tú)</span>
                    <?php else: ?>
                      <select class="form-select form-select-sm ritmo-input select-rol-ajax"
                              data-usuario="<?= (int) $u['id_usuario'] ?>" style="max-width: 150px;">
                        <option value="1" <?= ((int) $u['id_rol'] === 1) ? 'selected' : '' ?>>admin</option>
                        <option value="2" <?= ((int) $u['id_rol'] === 2) ? 'selected' : '' ?>>usuario</option>
                      </select>
                    <?php endif; ?>
                  </td>
                  <td class="small text-secondary"><?= e(date('d/m/Y', strtotime($u['fecha_creacion']))) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section>
      <h2 class="h4 fw-bold mb-3">Todas las recomendaciones (<span id="totalComunidad"><?= count($todasRecomendaciones) ?></span>)</h2>
      <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($todasRecomendaciones as $item): ?>
          <?php require __DIR__ . '/includes/card_recomendacion.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
