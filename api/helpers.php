<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function jsonResponse(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array
{
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody ?: '', true);
    return is_array($data) ? $data : $_POST;
}

function requireAuth(): array
{
    startSecureSession();
    if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        jsonResponse(401, [
            'ok' => false,
            'error' => 'Sesión no iniciada o expirada.',
        ]);
    }
    return $_SESSION['usuario'];
}

function requireRole(array $user, array $allowedRoles): void
{
    $userRoles = is_array($user['roles'] ?? null) ? $user['roles'] : [];
    foreach ($userRoles as $role) {
        if (in_array($role, $allowedRoles, true)) {
            return;
        }
    }

    jsonResponse(403, [
        'ok' => false,
        'error' => 'No tiene permisos suficientes para realizar esta acción.',
    ]);
}

function registrarOperacion(
    PDO $pdo,
    ?int $idUsuario,
    string $accion,
    string $descripcion,
    string $resultado,
    ?int $idServidor = null,
    ?int $idContenedor = null
): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $pdo->prepare(
            'INSERT INTO historial_operaciones
                (id_usuario, id_servidor, id_contenedor, accion, descripcion, resultado, direccion_origen)
             VALUES
                (:id_usuario, :id_servidor, :id_contenedor, :accion, :descripcion, :resultado, :direccion_origen)'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_servidor' => $idServidor,
            ':id_contenedor' => $idContenedor,
            ':accion' => $accion,
            ':descripcion' => $descripcion,
            ':resultado' => $resultado,
            ':direccion_origen' => $ip,
        ]);
    } catch (Throwable) {
        // No interrumpir la operación principal si falla la auditoría.
    }
}
