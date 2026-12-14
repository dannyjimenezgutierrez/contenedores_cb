<?php
declare(strict_types=1);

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
 * Resolver un permiso individual o heredado.
 *
 * Prioridad:
 * 1. Root tiene acceso total.
 * 2. Una asignación individual prevalece sobre el rol.
 * 3. Si no existe asignación individual, se consulta rol_permisos.
 *
 * Retorna true si está autorizado y false si está denegado.
 */
function resolveUserPermission(
    PDO $pdo,
    int $idUsuario,
    string $permissionCode
): bool {
    /*
     * PRIMERA PRIORIDAD:
     * Consultar si existe una autorización o denegación individual.
     */
    $stmt = $pdo->prepare("
        SELECT up.permitido
        FROM usuario_permisos up
        INNER JOIN permisos p
            ON p.id_permiso = up.id_permiso
        WHERE up.id_usuario = :id_usuario
          AND p.codigo = :codigo
          AND p.estado = 1
        LIMIT 1
    ");

    $stmt->execute([
        ':id_usuario' => $idUsuario,
        ':codigo' => $permissionCode,
    ]);

    $individualPermission = $stmt->fetchColumn();

    /*
     * Si existe una asignación individual,
     * esta prevalece sobre los permisos del perfil.
     */
    if ($individualPermission !== false) {
        return (int) $individualPermission === 1;
    }

    /*
     * SEGUNDA PRIORIDAD:
     * No existe excepción individual.
     * Consultar los permisos heredados del perfil.
     */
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
        ':id_usuario' => $idUsuario,
        ':codigo' => $permissionCode,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Comprobar un permiso específico.
 *
 * Ejemplo:
 * requirePermission($user, 'usuarios.crear');
 *
 * Root tiene acceso automático.
 * Los demás usuarios consultan primero usuario_permisos
 * y después rol_permisos.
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

        $authorized = resolveUserPermission(
            $pdo,
            (int) $user['id_usuario'],
            $permissionCode
        );

        if ($authorized) {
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
 *
 * Retorna true o false.
 * Respeta las excepciones individuales y la herencia del rol.
 */
function hasPermission(array $user, string $permissionCode): bool
{
    if (isRoot($user)) {
        return true;
    }

    $permissionCode = trim($permissionCode);

    if ($permissionCode === '') {
        return false;
    }

    try {
        $pdo = getAppDatabase();

        return resolveUserPermission(
            $pdo,
            (int) $user['id_usuario'],
            $permissionCode
        );

    } catch (Throwable $e) {
        error_log(
            'COMPASS - Error hasPermission: ' . $e->getMessage()
        );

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
