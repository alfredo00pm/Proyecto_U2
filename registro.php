<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

if (usuarioActual() !== null) {
    header('Location: index.php');
    exit;
}

$errores = [];
$nombre = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmar = (string) ($_POST['confirmar'] ?? '');

    if ($nombre === '' || mb_strlen($nombre) < 2) {
        $errores[] = 'Escribe tu nombre o apodo (mínimo 2 caracteres).';
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if (strlen($password) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if ($password !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (empty($errores)) {
        try {
            $pdo = conectarDB();
            $existe = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE correo = ? LIMIT 1');
            $existe->execute([$correo]);

            if ($existe->fetch()) {
                $errores[] = 'Ese correo ya está registrado. Intenta iniciar sesión.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, correo, password_hash, id_rol) VALUES (?, ?, ?, 2)');
                $stmt->execute([$nombre, $correo, $hash]);

                header('Location: login.php?registrado=1');
                exit;
            }
        } catch (Throwable $ex) {
            $errores[] = 'No se pudo completar el registro en este momento.';
        }
    }
}

$tituloPagina = 'Crear cuenta - RITMO';
$claseBody = 'pagina-detalle';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
      <div class="card ritmo-card shadow-lg border-0">
        <div class="card-body p-4 p-md-5">
          <h1 class="h3 fw-bold mb-2">Crear cuenta</h1>
          <p class="text-secondary small mb-4">Regístrate para publicar y editar tus propias recomendaciones.</p>

          <?php if (!empty($errores)): ?>
            <div class="alert alert-danger py-2 small">
              <ul class="mb-0 ps-3">
                <?php foreach ($errores as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form action="registro.php" method="post" novalidate>
            <div class="mb-3">
              <label for="nombre" class="form-label fw-semibold">Nombre o apodo</label>
              <input type="text" class="form-control ritmo-input" id="nombre" name="nombre" value="<?= e($nombre) ?>" placeholder="Ej. Sofía" required>
            </div>

            <div class="mb-3">
              <label for="correo" class="form-label fw-semibold">Correo electrónico</label>
              <input type="email" class="form-control ritmo-input" id="correo" name="correo" value="<?= e($correo) ?>" placeholder="ejemplo@correo.com" required>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label fw-semibold">Contraseña</label>
              <input type="password" class="form-control ritmo-input" id="password" name="password" placeholder="Mínimo 6 caracteres" required>
            </div>

            <div class="mb-4">
              <label for="confirmar" class="form-label fw-semibold">Confirmar contraseña</label>
              <input type="password" class="form-control ritmo-input" id="confirmar" name="confirmar" placeholder="Repite tu contraseña" required>
            </div>

            <button type="submit" class="btn btn-ritmo w-100 fw-bold py-2">Registrarme</button>
          </form>

          <hr class="border-secondary my-4">
          <p class="text-center small mb-0 text-secondary">
            ¿Ya tienes cuenta?
            <a href="login.php" class="text-warning fw-semibold text-decoration-none">Inicia sesión</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
