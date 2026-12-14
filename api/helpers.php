<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * HELPERS GENERALES Y CONTROL DE ACCESO
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Iniciar sesión segura.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);

        session_start();
    }
}

/**
 * Responder siempre en formato JSON.
 */
function jsonResponse(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/**
 * Obtener conexión PDO.
 */
function getAppDatabase(): PDO
{
    return getDbConnection();
}

/**
 * Obtener cuerpo JSON o POST.
 */
function getJsonBody(): array
{
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody ?: '', true);

    return is_array($data) ? $data : $_POST;
}

/**
 * Comprobar sesión autenticada.
 */
function requireAuth(): array
{
    startSecureSession();

    if (
        !isset($_SESSION['usuario']) ||
        !is_array($_SESSION['usuario']) ||
        empty($_SESSION['usuario']['id_usuario'])
    ) {
        jsonResponse(401, [
            'ok' => false,
            'error' => 'Sesión no iniciada o expirada.',
        ]);
    }

    return $_SESSION['usuario'];
}

/**
 * Obtener los roles de una sesión.
 */
function getUserRoles(array $user): array
{
    $roles = $user['roles'] ?? [];

    if (!is_array($roles)) {
        return [];
    }

    return array_values(array_filter(
        array_map(
            static fn($role): string => trim((string) $role),
            $roles
        ),
        static fn(string $role): bool => $role !== ''
    ));
}

/**
 * Identificar al perfil Root.
 *
 * Root tiene acceso total y no depende de rol_permisos.
 */
function isRoot(array $user): bool
{
    foreach (getUserRoles($user) as $role) {
        if (mb_strtoupper($role, 'UTF-8') === 'ROOT') {
            return true;
        }
    }

    return false;
}

/**
 * Validar acceso por rol.
 *
 * Root supera cualquier restricción basada en roles.
 * Los demás usuarios deben tener uno de los roles autorizados.
 */
function requireRole(array $user, array $allowedRoles): void
{
    if (isRoot($user)) {
        return;
    }

    $userRoles = array_map(
        static fn(string $role): string => mb_strtoupper($role, 'UTF-8'),
        getUserRoles($user)
    );

    $allowed = array_map(
        static fn($role): string => mb_strtoupper(trim((string) $role), 'UTF-8'),
        $allowedRoles
    );

    foreach ($userRoles as $role) {
        if (in_array($role, $allowed, true)) {
            return;
        }
    }

    jsonResponse(403, [
        'ok' => false,
        'error' => 'No tiene permisos suficientes para realizar esta acción.',
    ]);
}

/**
 * Comprobar un permiso específico.
 *
 * Ejemplo:
 * requirePermission($user, 'usuarios.crear');
 *
 * Root tiene acceso automático.
 * Los demás perfiles consultan la relación rol_permisos.
 */
function requirePermission(array $user, string $permissionCode): void
{
    if (isRoot($user)) {
        return;
    }

    $permissionCode = trim($permissionCode);

    if ($permissionCode === '') {
        jsonResponse(403, [
            'ok' => false,
            'error' => 'El permiso solicitado no es válido.',
        ]);
    }

    try {
        $pdo = getAppDatabase();

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM usuario_roles ur
            INNER JOIN roles r
                ON r.id_rol = ur.id_rol
            INNER JOIN rol_permisos rp
                ON rp.id_rol = r.id_rol
            INNER JOIN permisos p
                ON p.id_permiso = rp.id_permiso
            WHERE ur.id_usuario = :id_usuario
              AND r.estado = 1
              AND p.estado = 1
              AND p.codigo = :codigo
        ");

        $stmt->execute([
            ':id_usuario' => (int) $user['id_usuario'],
            ':codigo' => $permissionCode,
        ]);

        if ((int) $stmt->fetchColumn() > 0) {
            return;
        }

    } catch (Throwable $e) {
        error_log(
            'COMPASS - Error validando permiso ' .
            $permissionCode . ': ' . $e->getMessage()
        );

        jsonResponse(500, [
            'ok' => false,
            'error' => 'No fue posible validar los permisos del usuario.',
        ]);
    }

    jsonResponse(403, [
        'ok' => false,
        'error' => 'No tiene autorización para realizar esta operación.',
        'permiso_requerido' => $permissionCode,
    ]);
}

/**
 * Comprobar si el usuario tiene un permiso.
 * Útil cuando se necesita una respuesta booleana.
 */
function hasPermission(array $user, string $permissionCode): bool
{
    if (isRoot($user)) {
        return true;
    }

    try {
        $pdo = getAppDatabase();

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM usuario_roles ur
            INNER JOIN roles r
                ON r.id_rol = ur.id_rol
            INNER JOIN rol_permisos rp
                ON rp.id_rol = r.id_rol
            INNER JOIN permisos p
                ON p.id_permiso = rp.id_permiso
            WHERE ur.id_usuario = :id_usuario
              AND r.estado = 1
              AND p.estado = 1
              AND p.codigo = :codigo
        ");

        $stmt->execute([
            ':id_usuario' => (int) $user['id_usuario'],
            ':codigo' => trim($permissionCode),
        ]);

        return (int) $stmt->fetchColumn() > 0;

    } catch (Throwable $e) {
        error_log('COMPASS - Error hasPermission: ' . $e->getMessage());
        return false;
    }
}

/**
 * Registrar operación en auditoría.
 */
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
                (
                    id_usuario,
                    id_servidor,
                    id_contenedor,
                    accion,
                    descripcion,
                    resultado,
                    direccion_origen
                )
             VALUES
                (
                    :id_usuario,
                    :id_servidor,
                    :id_contenedor,
                    :accion,
                    :descripcion,
                    :resultado,
                    :direccion_origen
                )'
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

    } catch (Throwable $e) {
        error_log('COMPASS - Error de auditoría: ' . $e->getMessage());
    }
}
