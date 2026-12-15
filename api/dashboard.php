<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$currentUser = requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

try {
    $pdo = getDbConnection();

    $usuarios = $pdo->query(
        "SELECT
            u.id_usuario AS id,
            u.nombre,
            u.apellido,
            u.usuario,
            u.correo,
            u.estado,
            u.ultimo_acceso,
            u.fecha_creacion,
            COALESCE(GROUP_CONCAT(DISTINCT r.nombre ORDER BY r.id_rol SEPARATOR ', '), 'SIN_ROL') AS rol,
            MIN(r.id_rol) AS id_rol
         FROM usuarios u
         LEFT JOIN usuario_roles ur ON ur.id_usuario = u.id_usuario
         LEFT JOIN roles r ON r.id_rol = ur.id_rol AND r.estado = 1
         GROUP BY u.id_usuario, u.nombre, u.apellido, u.usuario, u.correo, u.estado, u.ultimo_acceso, u.fecha_creacion
         ORDER BY u.id_usuario ASC"
    )->fetchAll();

    $servidores = $pdo->query(
        "SELECT
            s.id_servidor AS id,
            s.id_ambiente,
            a.nombre AS ambiente,
            s.nombre,
            s.direccion_ip,
            s.puerto_ssh,
            s.usuario_ssh,
            s.metodo_autenticacion,
            s.sistema_operativo,
            s.observaciones,
            s.estado,
            COUNT(DISTINCT c.id_contenedor) AS total_contenedores
         FROM servidores s
         INNER JOIN ambientes a ON a.id_ambiente = s.id_ambiente
         LEFT JOIN servidor_motores sm ON sm.id_servidor = s.id_servidor
         LEFT JOIN contenedores c ON c.id_servidor_motor = sm.id_servidor_motor AND c.estado <> 'ELIMINADO'
         GROUP BY s.id_servidor, s.id_ambiente, a.nombre, s.nombre, s.direccion_ip, s.puerto_ssh,
                  s.usuario_ssh, s.metodo_autenticacion, s.sistema_operativo, s.observaciones, s.estado
         ORDER BY a.id_ambiente ASC, s.id_servidor ASC"
    )->fetchAll();

    // Inventario de bases de datos (solo ROOT). Nunca incluye la clave.
    $basesDatos = [];
    $puedeVerBases = isRoot($currentUser);

    if ($puedeVerBases) {
        try {
            $basesDatos = $pdo->query(
                "SELECT
                    b.id_base AS id,
                    b.id_ambiente,
                    a.nombre AS ambiente,
                    b.id_servidor,
                    s.nombre AS servidor,
                    b.sistema,
                    b.nombre,
                    b.motor,
                    b.version,
                    b.direccion_ip,
                    b.puerto,
                    b.usuario_bd,
                    (b.clave_cifrada IS NOT NULL AND b.clave_cifrada <> '') AS tiene_clave,
                    b.estado,
                    b.observaciones
                 FROM bases_datos b
                 INNER JOIN ambientes a ON a.id_ambiente = b.id_ambiente
                 LEFT JOIN servidores s ON s.id_servidor = b.id_servidor
                 ORDER BY b.id_base ASC"
            )->fetchAll();
        } catch (PDOException $e) {
            // La tabla aún no existe (migración pendiente): el resto del panel sigue funcionando.
            error_log('dashboard.php: bases_datos no disponible: ' . $e->getMessage());
        }
    }

    $contenedores = $pdo->query(
        "SELECT
            c.id_contenedor AS id,
            c.identificador_runtime,
            c.nombre,
            c.imagen,
            c.etiqueta,
            c.estado,
            c.politica_reinicio,
            c.puertos,
            c.ultima_sincronizacion,
            s.nombre AS servidor,
            s.direccion_ip,
            a.nombre AS ambiente,
            m.nombre AS motor
         FROM contenedores c
         INNER JOIN servidor_motores sm ON sm.id_servidor_motor = c.id_servidor_motor
         INNER JOIN servidores s ON s.id_servidor = sm.id_servidor
         INNER JOIN ambientes a ON a.id_ambiente = s.id_ambiente
         INNER JOIN motores_contenedores m ON m.id_motor = sm.id_motor
         ORDER BY c.id_contenedor DESC"
    )->fetchAll();

    $historial = $pdo->query(
        "SELECT
            h.id_operacion AS id,
            COALESCE(u.usuario, 'SISTEMA') AS usuario,
            s.nombre AS servidor,
            h.accion,
            h.descripcion,
            h.resultado,
            h.direccion_origen,
            h.fecha_operacion
         FROM historial_operaciones h
         LEFT JOIN usuarios u ON u.id_usuario = h.id_usuario
         LEFT JOIN servidores s ON s.id_servidor = h.id_servidor
         ORDER BY h.id_operacion DESC
         LIMIT 50"
    )->fetchAll();

    $roles = $pdo->query(
        'SELECT id_rol, nombre, descripcion FROM roles WHERE estado = 1 ORDER BY id_rol ASC'
    )->fetchAll();

    $ambientes = $pdo->query(
        'SELECT id_ambiente, nombre, descripcion FROM ambientes WHERE estado = 1 ORDER BY id_ambiente ASC'
    )->fetchAll();

    $usuariosActivos = count(array_filter($usuarios, static fn(array $u): bool => $u['estado'] === 'ACTIVO'));
    $servidoresActivos = count(array_filter($servidores, static fn(array $s): bool => $s['estado'] === 'ACTIVO'));
    $contenedoresActivos = count(array_filter($contenedores, static fn(array $c): bool => $c['estado'] === 'EJECUTANDO'));
    $totalOperaciones = (int) $pdo->query('SELECT COUNT(*) FROM historial_operaciones')->fetchColumn();

    jsonResponse(200, [
        'ok' => true,
        'sessionUser' => $currentUser,
        'stats' => [
            'usuarios_activos' => $usuariosActivos,
            'usuarios_total' => count($usuarios),
            'servidores_activos' => $servidoresActivos,
            'servidores_total' => count($servidores),
            'contenedores_total' => count($contenedores),
            'contenedores_ejecutando' => $contenedoresActivos,
            'operaciones_total' => $totalOperaciones,
            'bases_datos_total' => count($basesDatos),
        ],
        'usuarios' => $usuarios,
        'servidores' => $servidores,
        'bases_datos' => $basesDatos,
        'contenedores' => $contenedores,
        'historial' => $historial,
        'roles' => $roles,
        'ambientes' => $ambientes,
    ]);
} catch (PDOException $e) {
    error_log('Error MySQL en dashboard.php: ' . $e->getMessage());
    jsonResponse(500, ['ok' => false, 'error' => 'Error al consultar la base de datos.']);
}
