-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 14-12-2026 a las 20:39:57
-- Versión del servidor: 26.10.0
-- Versión de PHP: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `compass_bank`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ambientes`
--

CREATE TABLE `ambientes` (
  `id_ambiente` int NOT NULL,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ambientes`
--

INSERT INTO `ambientes` (`id_ambiente`, `nombre`, `descripcion`, `estado`, `fecha_creacion`) VALUES
(1, 'DESARROLLO', 'Infraestructura de desarrollo', 1, '2026-12-11 12:37:35'),
(2, 'PRODUCCION', 'Infraestructura de producción', 1, '2026-12-11 12:37:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contenedores`
--

CREATE TABLE `contenedores` (
  `id_contenedor` bigint NOT NULL,
  `id_servidor_motor` int NOT NULL,
  `identificador_runtime` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `etiqueta` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('CREADO','EJECUTANDO','DETENIDO','PAUSADO','REINICIANDO','ELIMINADO','DESCONOCIDO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DESCONOCIDO',
  `politica_reinicio` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `puertos` json DEFAULT NULL,
  `etiquetas` json DEFAULT NULL,
  `fecha_creacion_runtime` datetime DEFAULT NULL,
  `ultima_sincronizacion` datetime DEFAULT NULL,
  `origen` enum('MANUAL','AUTOMATICO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MANUAL',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_operaciones`
--

CREATE TABLE `historial_operaciones` (
  `id_operacion` bigint NOT NULL,
  `id_usuario` int DEFAULT NULL,
  `id_servidor` int DEFAULT NULL,
  `id_contenedor` bigint DEFAULT NULL,
  `accion` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `resultado` enum('EXITOSO','ERROR','RECHAZADO') COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion_origen` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_operacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historial_operaciones`
--

INSERT INTO `historial_operaciones` (`id_operacion`, `id_usuario`, `id_servidor`, `id_contenedor`, `accion`, `descripcion`, `resultado`, `direccion_origen`, `fecha_operacion`) VALUES
(1, NULL, NULL, NULL, 'LOGIN', 'Intento fallido para usuario: noexiste', 'RECHAZADO', '127.0.0.1', '2026-12-11 15:43:00'),
(2, 1, NULL, NULL, 'LOGIN', 'Intento de acceso con hash placeholder sin configurar', 'RECHAZADO', '127.0.0.1', '2026-12-11 15:43:00'),
(3, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 15:51:40'),
(4, NULL, NULL, NULL, 'LOGIN', 'Intento fallido para usuario: noexiste', 'RECHAZADO', '127.0.0.1', '2026-12-11 15:59:50'),
(5, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 16:07:29'),
(6, NULL, NULL, NULL, 'LOGIN', 'Intento fallido para usuario: DANNY', 'RECHAZADO', '127.0.0.1', '2026-12-11 16:11:30'),
(7, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 16:14:08'),
(8, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 16:20:36'),
(9, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 17:05:26'),
(10, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 17:10:00'),
(11, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 17:10:58'),
(12, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 17:31:51'),
(13, 1, 6, NULL, 'ACTUALIZAR_SERVIDOR', 'Servidor actualizado: Banking Deb Dev (10.11.10.152)', 'EXITOSO', '127.0.0.1', '2026-12-11 17:40:20'),
(14, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 17:42:40'),
(15, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: djimenez (ID 1)', 'EXITOSO', '127.0.0.1', '2026-12-11 17:42:55'),
(16, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: mgomez (ID 3)', 'EXITOSO', '127.0.0.1', '2026-12-11 17:43:24'),
(17, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: djimenez (ID 1)', 'EXITOSO', '127.0.0.1', '2026-12-11 18:14:05'),
(18, 1, NULL, NULL, 'CREAR_USUARIO', 'Usuario creado: Prueba (ID 4)', 'EXITOSO', '127.0.0.1', '2026-12-11 18:15:35'),
(19, NULL, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 18:16:33'),
(20, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-11 20:26:36'),
(21, 1, 1, NULL, 'ACTUALIZAR_SERVIDOR', 'Servidor actualizado: GitLab (10.11.10.153)', 'EXITOSO', '127.0.0.1', '2026-12-11 20:28:55'),
(22, 1, 1, NULL, 'ACTUALIZAR_SERVIDOR', 'Servidor actualizado: GitLab (10.11.10.153)', 'EXITOSO', '127.0.0.1', '2026-12-11 20:29:11'),
(23, 1, 2, NULL, 'ACTUALIZAR_SERVIDOR', 'Servidor actualizado: Canales (10.11.10.157)', 'EXITOSO', '127.0.0.1', '2026-12-11 20:29:38'),
(52, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 11:10:00'),
(53, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: djimenez (ID 1)', 'EXITOSO', '127.0.0.1', '2026-12-14 11:11:30'),
(54, 1, NULL, NULL, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO', '127.0.0.1', '2026-12-14 11:21:36'),
(55, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 11:25:02'),
(56, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 11:45:03'),
(57, 1, NULL, NULL, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO', '127.0.0.1', '2026-12-14 12:24:06'),
(58, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 12:24:34'),
(59, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: mgomez (ID 3)', 'EXITOSO', '127.0.0.1', '2026-12-14 13:26:54'),
(60, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 15:10:07'),
(61, NULL, NULL, NULL, 'LOGIN', 'Intento fallido para usuario: djjjimenez', 'RECHAZADO', '127.0.0.1', '2026-12-14 15:50:52'),
(62, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 15:51:57'),
(63, 1, NULL, NULL, 'ELIMINAR_USUARIO', 'Usuario eliminado: Prueba (ID 4)', 'EXITOSO', '127.0.0.1', '2026-12-14 15:52:14'),
(64, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 15:53:09'),
(65, 1, NULL, NULL, 'ELIMINAR_USUARIO', 'Usuario eliminado: mgomez (ID 3)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:09:31'),
(66, 1, NULL, NULL, 'ELIMINAR_USUARIO', 'Usuario eliminado: cperez (ID 2)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:09:39'),
(67, 1, NULL, NULL, 'CREAR_USUARIO', 'Usuario creado: ppelegrino (ID 52)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:21:32'),
(68, 1, NULL, NULL, 'CREAR_USUARIO', 'Usuario creado: ccuevas (ID 53)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:24:10'),
(69, 1, NULL, NULL, 'CREAR_USUARIO', 'Usuario creado: pprueba (ID 54)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:26:11'),
(70, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: pprueba (ID 54)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:26:29'),
(71, 1, NULL, NULL, 'ACTUALIZAR_USUARIO', 'Usuario actualizado: pprueba (ID 54)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:33:25'),
(72, 1, NULL, NULL, 'ELIMINAR_USUARIO', 'Usuario eliminado: pprueba (ID 54)', 'EXITOSO', '127.0.0.1', '2026-12-14 16:33:29'),
(73, 1, NULL, NULL, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO', '127.0.0.1', '2026-12-14 18:25:49'),
(74, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 18:28:46'),
(75, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 18:29:54'),
(76, 1, NULL, NULL, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO', '127.0.0.1', '2026-12-14 19:38:16'),
(77, 1, NULL, NULL, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO', '127.0.0.1', '2026-12-14 19:38:56'),
(78, 1, NULL, NULL, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO', '127.0.0.1', '2026-12-14 19:39:30'),
(79, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 19:41:59'),
(80, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 20:13:02'),
(81, 1, NULL, NULL, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO', '127.0.0.1', '2026-12-14 20:20:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `motores_contenedores`
--

CREATE TABLE `motores_contenedores` (
  `id_motor` int NOT NULL,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `motores_contenedores`
--

INSERT INTO `motores_contenedores` (`id_motor`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'DOCKER', 'Motor de contenedores Docker', 1),
(2, 'PODMAN', 'Motor de contenedores Podman', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisos`
--

CREATE TABLE `permisos` (
  `id_permiso` int NOT NULL,
  `codigo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `modulo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `accion` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `permisos`
--

INSERT INTO `permisos` (`id_permiso`, `codigo`, `modulo`, `accion`, `descripcion`, `estado`, `fecha_creacion`) VALUES
(1, 'dashboard.ver', 'dashboard', 'ver', 'Consultar el panel principal', 1, '2026-12-14 16:49:45'),
(2, 'usuarios.ver', 'usuarios', 'ver', 'Consultar usuarios', 1, '2026-12-14 16:49:45'),
(3, 'usuarios.crear', 'usuarios', 'crear', 'Registrar usuarios', 1, '2026-12-14 16:49:45'),
(4, 'usuarios.editar', 'usuarios', 'editar', 'Modificar usuarios', 1, '2026-12-14 16:49:45'),
(5, 'usuarios.eliminar', 'usuarios', 'eliminar', 'Eliminar usuarios', 1, '2026-12-14 16:49:45'),
(6, 'usuarios.estado', 'usuarios', 'estado', 'Activar o desactivar usuarios', 1, '2026-12-14 16:49:45'),
(7, 'servidores.ver', 'servidores', 'ver', 'Consultar servidores', 1, '2026-12-14 16:49:45'),
(8, 'servidores.crear', 'servidores', 'crear', 'Registrar servidores', 1, '2026-12-14 16:49:45'),
(9, 'servidores.editar', 'servidores', 'editar', 'Modificar servidores', 1, '2026-12-14 16:49:45'),
(10, 'servidores.eliminar', 'servidores', 'eliminar', 'Eliminar servidores', 1, '2026-12-14 16:49:45'),
(11, 'servidores.estado', 'servidores', 'estado', 'Cambiar estado de servidores', 1, '2026-12-14 16:49:45'),
(12, 'contenedores.ver', 'contenedores', 'ver', 'Consultar contenedores', 1, '2026-12-14 16:49:45'),
(13, 'contenedores.crear', 'contenedores', 'crear', 'Registrar contenedores', 1, '2026-12-14 16:49:45'),
(14, 'contenedores.editar', 'contenedores', 'editar', 'Modificar contenedores', 1, '2026-12-14 16:49:45'),
(15, 'contenedores.eliminar', 'contenedores', 'eliminar', 'Eliminar contenedores', 1, '2026-12-14 16:49:45'),
(16, 'contenedores.iniciar', 'contenedores', 'iniciar', 'Iniciar contenedores', 1, '2026-12-14 16:49:45'),
(17, 'contenedores.detener', 'contenedores', 'detener', 'Detener contenedores', 1, '2026-12-14 16:49:45'),
(18, 'contenedores.reiniciar', 'contenedores', 'reiniciar', 'Reiniciar contenedores', 1, '2026-12-14 16:49:45'),
(19, 'auditoria.ver', 'auditoria', 'ver', 'Consultar historial de operaciones', 1, '2026-12-14 16:49:45'),
(20, 'auditoria.exportar', 'auditoria', 'exportar', 'Exportar registros de auditoría', 1, '2026-12-14 16:49:45'),
(21, 'perfiles.ver', 'perfiles', 'ver', 'Consultar perfiles', 1, '2026-12-14 16:49:45'),
(22, 'perfiles.crear', 'perfiles', 'crear', 'Crear perfiles', 1, '2026-12-14 16:49:45'),
(23, 'perfiles.editar', 'perfiles', 'editar', 'Modificar perfiles', 1, '2026-12-14 16:49:45'),
(24, 'perfiles.eliminar', 'perfiles', 'eliminar', 'Eliminar perfiles', 1, '2026-12-14 16:49:45'),
(25, 'perfiles.asignar_permisos', 'perfiles', 'asignar_permisos', 'Asignar permisos a perfiles', 1, '2026-12-14 16:49:45');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int NOT NULL,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'Root', 'Administración completa del sistema', 1),
(2, 'Administrador', 'Administración operativa autorizada', 1),
(3, 'Usuario', 'Consulta de servidores y contenedores', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol_permisos`
--

CREATE TABLE `rol_permisos` (
  `id_rol` int NOT NULL,
  `id_permiso` int NOT NULL,
  `fecha_asignacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servidores`
--

CREATE TABLE `servidores` (
  `id_servidor` int NOT NULL,
  `id_ambiente` int NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `puerto_ssh` smallint UNSIGNED NOT NULL DEFAULT '22',
  `usuario_ssh` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metodo_autenticacion` enum('KEY','PASSWORD','AGENT') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'KEY',
  `referencia_clave` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `huella_host_ssh` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sistema_operativo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('ACTIVO','INACTIVO','MANTENIMIENTO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVO',
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `servidores`
--

INSERT INTO `servidores` (`id_servidor`, `id_ambiente`, `nombre`, `direccion_ip`, `puerto_ssh`, `usuario_ssh`, `metodo_autenticacion`, `referencia_clave`, `huella_host_ssh`, `sistema_operativo`, `observaciones`, `estado`, `fecha_creacion`, `fecha_actualizacion`) VALUES
(1, 1, 'GitLab', '10.11.10.153', 22, 'ssh djimenez@10.11.10.153', 'PASSWORD', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 20:29:11'),
(2, 1, 'Canales', '10.11.10.157', 22, 'ssh djimenez@10.11.10.157', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 20:29:38'),
(3, 1, 'Banking', '10.11.10.158', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(4, 1, 'Bases de Datos', '10.11.10.159', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(5, 1, 'Server Oracle Dev', '10.11.10.150', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(6, 1, 'Banking Deb Dev', '10.11.10.152', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'MANTENIMIENTO', '2026-12-11 12:37:36', '2026-12-11 17:40:20'),
(7, 2, 'Servidor de Base de Datos Oracle', '10.11.10.110', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(8, 2, 'Servidor APP FITBANK', '10.11.10.111', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(9, 2, 'Internet Banking', '10.11.10.112', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(10, 2, 'Appibpro', '10.11.10.118', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(11, 2, 'App Canales Pro', '10.11.10.119', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36'),
(12, 2, 'Mysql dbib', '10.11.10.117', 22, 'djimenez', 'KEY', NULL, NULL, NULL, NULL, 'ACTIVO', '2026-12-11 12:37:36', '2026-12-11 12:37:36');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servidor_motores`
--

CREATE TABLE `servidor_motores` (
  `id_servidor_motor` int NOT NULL,
  `id_servidor` int NOT NULL,
  `id_motor` int NOT NULL,
  `version` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `socket_ruta` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_deteccion` enum('PENDIENTE','DETECTADO','NO_DISPONIBLE','ERROR') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDIENTE',
  `fecha_deteccion` datetime DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clave_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO','BLOQUEADO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVO',
  `ultimo_acceso` datetime DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `apellido`, `usuario`, `correo`, `clave_hash`, `estado`, `ultimo_acceso`, `fecha_creacion`) VALUES
(1, 'Danny', 'Jimenez', 'djimenez', 'djimenez@compass-bank.com', '$2y$10$VoK8r.fzvPRBSenlVakiquV753LQaNnjL8Aa1m3fSWrOUUTYnW.YK', 'ACTIVO', '2026-12-14 16:20:26', '2026-12-11 15:29:21'),
(52, 'Maria', 'Pelegrino', 'ppelegrino', 'ppelegrino@compass-bank.com', '$2y$10$6D2v8QSKskptmfLAg1pH6uXSkVkFNVSC9UQ6EIBZ1fJJtf2jLQY.6', 'ACTIVO', NULL, '2026-12-14 16:21:32'),
(53, 'Jose', 'Cuevas', 'ccuevas', 'ccuevas@compass-bank.com', '$2y$10$HZBzd2XUjS7aNePWvRAQJOhLsbuk2UEPBB5lzhLPjDAVqjXUCf4t.', 'ACTIVO', NULL, '2026-12-14 16:24:10');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_permisos`
--

CREATE TABLE `usuario_permisos` (
  `id_usuario` int NOT NULL,
  `id_permiso` int NOT NULL,
  `permitido` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_asignacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_roles`
--

CREATE TABLE `usuario_roles` (
  `id_usuario` int NOT NULL,
  `id_rol` int NOT NULL,
  `fecha_asignacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario_roles`
--

INSERT INTO `usuario_roles` (`id_usuario`, `id_rol`, `fecha_asignacion`) VALUES
(1, 1, '2026-12-14 11:11:30'),
(52, 2, '2026-12-14 16:21:32'),
(53, 3, '2026-12-14 16:24:10');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `ambientes`
--
ALTER TABLE `ambientes`
  ADD PRIMARY KEY (`id_ambiente`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `contenedores`
--
ALTER TABLE `contenedores`
  ADD PRIMARY KEY (`id_contenedor`),
  ADD UNIQUE KEY `uk_contenedor_runtime` (`id_servidor_motor`,`identificador_runtime`),
  ADD KEY `idx_contenedor_nombre` (`nombre`),
  ADD KEY `idx_contenedor_estado` (`estado`);

--
-- Indices de la tabla `historial_operaciones`
--
ALTER TABLE `historial_operaciones`
  ADD PRIMARY KEY (`id_operacion`),
  ADD KEY `fk_hist_usuario` (`id_usuario`),
  ADD KEY `fk_hist_servidor` (`id_servidor`),
  ADD KEY `fk_hist_contenedor` (`id_contenedor`),
  ADD KEY `idx_historial_fecha` (`fecha_operacion`),
  ADD KEY `idx_historial_accion` (`accion`);

--
-- Indices de la tabla `motores_contenedores`
--
ALTER TABLE `motores_contenedores`
  ADD PRIMARY KEY (`id_motor`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id_permiso`),
  ADD UNIQUE KEY `uk_permiso_codigo` (`codigo`),
  ADD UNIQUE KEY `uk_permiso_modulo_accion` (`modulo`,`accion`),
  ADD KEY `idx_permiso_modulo` (`modulo`),
  ADD KEY `idx_permiso_estado` (`estado`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `rol_permisos`
--
ALTER TABLE `rol_permisos`
  ADD PRIMARY KEY (`id_rol`,`id_permiso`),
  ADD KEY `idx_rol_permisos_permiso` (`id_permiso`);

--
-- Indices de la tabla `servidores`
--
ALTER TABLE `servidores`
  ADD PRIMARY KEY (`id_servidor`),
  ADD UNIQUE KEY `uk_servidor_ip` (`id_ambiente`,`direccion_ip`),
  ADD KEY `idx_servidor_nombre` (`nombre`);

--
-- Indices de la tabla `servidor_motores`
--
ALTER TABLE `servidor_motores`
  ADD PRIMARY KEY (`id_servidor_motor`),
  ADD UNIQUE KEY `uk_servidor_motor` (`id_servidor`,`id_motor`),
  ADD KEY `fk_sm_motor` (`id_motor`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `usuario` (`usuario`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- Indices de la tabla `usuario_permisos`
--
ALTER TABLE `usuario_permisos`
  ADD PRIMARY KEY (`id_usuario`,`id_permiso`),
  ADD KEY `idx_usuario_permisos_permiso` (`id_permiso`);

--
-- Indices de la tabla `usuario_roles`
--
ALTER TABLE `usuario_roles`
  ADD PRIMARY KEY (`id_usuario`,`id_rol`),
  ADD KEY `fk_ur_rol` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ambientes`
--
ALTER TABLE `ambientes`
  MODIFY `id_ambiente` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT de la tabla `contenedores`
--
ALTER TABLE `contenedores`
  MODIFY `id_contenedor` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `historial_operaciones`
--
ALTER TABLE `historial_operaciones`
  MODIFY `id_operacion` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT de la tabla `motores_contenedores`
--
ALTER TABLE `motores_contenedores`
  MODIFY `id_motor` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT de la tabla `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id_permiso` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT de la tabla `servidores`
--
ALTER TABLE `servidores`
  MODIFY `id_servidor` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT de la tabla `servidor_motores`
--
ALTER TABLE `servidor_motores`
  MODIFY `id_servidor_motor` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `contenedores`
--
ALTER TABLE `contenedores`
  ADD CONSTRAINT `fk_contenedor_motor` FOREIGN KEY (`id_servidor_motor`) REFERENCES `servidor_motores` (`id_servidor_motor`);

--
-- Filtros para la tabla `historial_operaciones`
--
ALTER TABLE `historial_operaciones`
  ADD CONSTRAINT `fk_hist_contenedor` FOREIGN KEY (`id_contenedor`) REFERENCES `contenedores` (`id_contenedor`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_hist_servidor` FOREIGN KEY (`id_servidor`) REFERENCES `servidores` (`id_servidor`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_hist_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL;

--
-- Filtros para la tabla `rol_permisos`
--
ALTER TABLE `rol_permisos`
  ADD CONSTRAINT `fk_rp_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rp_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `servidores`
--
ALTER TABLE `servidores`
  ADD CONSTRAINT `fk_servidor_ambiente` FOREIGN KEY (`id_ambiente`) REFERENCES `ambientes` (`id_ambiente`);

--
-- Filtros para la tabla `servidor_motores`
--
ALTER TABLE `servidor_motores`
  ADD CONSTRAINT `fk_sm_motor` FOREIGN KEY (`id_motor`) REFERENCES `motores_contenedores` (`id_motor`),
  ADD CONSTRAINT `fk_sm_servidor` FOREIGN KEY (`id_servidor`) REFERENCES `servidores` (`id_servidor`);

--
-- Filtros para la tabla `usuario_permisos`
--
ALTER TABLE `usuario_permisos`
  ADD CONSTRAINT `fk_up_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_up_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_roles`
--
ALTER TABLE `usuario_roles`
  ADD CONSTRAINT `fk_ur_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`),
  ADD CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
