<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

if (usuarioActual() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$correoPrevio = '';
$aviso = '';

if (($_GET['aviso'] ?? '') === 'requerido') {
    $aviso = 'Inicia sesión para entrar a esa sección.';
} elseif (($_GET['salio'] ?? '') === '1') {
    $aviso = 'Cerraste sesión correctamente.';
} elseif (($_GET['registrado'] ?? '') === '1') {
    $aviso = 'Cuenta creada correctamente. Ya puedes iniciar sesión.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $correoPrevio = $correo;

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Ingresa un correo válido y tu contraseña.';
    } else {
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare(
                'SELECT u.id_usuario, u.nombre, u.correo, u.password_hash, r.nombre_rol AS rol
                 FROM usuarios u
                 INNER JOIN roles r ON u.id_rol = r.id_rol
                 WHERE u.correo = ?
                 LIMIT 1'
            );
            $stmt->execute([$correo]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($password, $usuario['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id_usuario' => (int) $usuario['id_usuario'],
                    'nombre'     => $usuario['nombre'],
                    'correo'     => $usuario['correo'],
                    'rol'        => $usuario['rol'],
                ];
                header('Location: index.php?msg=bienvenido');
                exit;
            } else {
                $error = 'Correo o contraseña incorrectos.';
            }
        } catch (Throwable $ex) {
            $error = 'Ocurrió un problema al validar tu acceso. Intenta de nuevo.';
        }
    }
}

$tituloPagina = 'Iniciar sesión - RITMO';
$claseBody = 'pagina-detalle';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card ritmo-card shadow-lg border-0">
        <div class="card-body p-4 p-md-5">
          <h1 class="h3 fw-bold mb-2">Iniciar sesión</h1>
          <p class="text-secondary small mb-4">Accede con tu cuenta para recomendar canciones, subir archivos y administrar tus aportes.</p>

          <?php if ($aviso !== ''): ?>
            <div class="alert alert-info py-2 small"><?= e($aviso) ?></div>
          <?php endif; ?>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
          <?php endif; ?>

          <form action="login.php" method="post" novalidate>
            <div class="mb-3">
              <label for="correo" class="form-label fw-semibold">Correo electrónico</label>
              <input type="email" class="form-control ritmo-input" id="correo" name="correo" value="<?= e($correoPrevio) ?>" placeholder="tu@correo.com" required>
            </div>

            <div class="mb-4">
              <label for="password" class="form-label fw-semibold">Contraseña</label>
              <input type="password" class="form-control ritmo-input" id="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-ritmo w-100 fw-bold py-2">Entrar</button>
          </form>

          <hr class="border-secondary my-4">
          <p class="text-center small mb-0 text-secondary">
            ¿No tienes cuenta?
            <a href="registro.php" class="text-warning fw-semibold text-decoration-none">Regístrate aquí</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
