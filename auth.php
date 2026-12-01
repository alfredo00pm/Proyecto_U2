<?php
// Manejo de sesiones y permisos por rol

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function usuarioActual(): ?array
{
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
}

function esAdmin(): bool
{
    $u = usuarioActual();
    return $u !== null && ($u['rol'] ?? '') === 'admin';
}

function requerirLogin(bool $esAjax = false): array
{
    $u = usuarioActual();
    if ($u === null) {
        if ($esAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'      => false,
                'mensaje' => 'Tu sesión expiró o no has iniciado sesión.',
            ]);
            exit;
        }
        header('Location: login.php?aviso=requerido');
        exit;
    }
    return $u;
}

function requerirAdmin(bool $esAjax = false): array
{
    $u = requerirLogin($esAjax);
    if (($u['rol'] ?? '') !== 'admin') {
        if ($esAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'      => false,
                'mensaje' => 'Esta acción es exclusiva para administradores.',
            ]);
            exit;
        }
        header('Location: index.php?error=sin_permiso');
        exit;
    }
    return $u;
}

function puedeModificar(array $registro): bool
{
    $u = usuarioActual();
    if ($u === null) {
        return false;
    }
    if (($u['rol'] ?? '') === 'admin') {
        return true;
    }
    return (int) ($registro['id_usuario'] ?? 0) === (int) ($u['id_usuario'] ?? -1);
}
