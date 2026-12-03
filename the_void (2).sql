-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 03-12-2026 a las 11:34:39
-- Versión del servidor: 9.7.4
-- Versión de PHP: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `the_void`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

DROP TABLE IF EXISTS `pedidos`;
CREATE TABLE IF NOT EXISTS `pedidos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `destinatario` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `envio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL,
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En espera',
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id`, `usuario_id`, `destinatario`, `direccion`, `envio`, `total`, `estado`, `fecha`) VALUES
(1, 1, 'Saúl ismael', 'a, Col. a, a, C.P. a (Ref: a)', 600.00, 3000600.00, 'Entregado', '2026-12-03 16:53:27'),
(2, 1, 'Saúl ismael', 'a, Col. aaaa, aaaa, C.P. aaaa (Ref: aaaa)', 160.00, 995.61, 'En espera', '2026-12-03 16:54:51'),
(3, 1, 'Saúl ismael', 'a, Col. lomas del manantial, guadalajara, C.P. 45402', 410.00, 477.67, 'En espera', '2026-12-03 17:12:06');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

DROP TABLE IF EXISTS `productos`;
CREATE TABLE IF NOT EXISTS `productos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `categoria` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `imagen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `nombre`, `descripcion`, `precio`, `categoria`, `imagen`) VALUES
(1, 'oreja de van goh', 'oreja real', 78.05, 'Reliquias Históricas', 'assets/images/productos/void_6b1050d227bc7.png'),
(2, 'bigote de adolph hittler', 'es un bigote real arrancado del cadaver del mismisimo fUrer', 9000.00, 'Reliquias Históricas', 'assets/images/productos/void_6b1058c51c356.png'),
(3, 'fruta gomu gomu no mi', 'cortada y encontrada en el parque agua azul', 67.67, 'Seres y Objetos Multidimensionales', 'assets/images/productos/void_6b10590c2d4d4.png'),
(4, 'sombrero de napoleon', 'sombrero arrancado del cadaver original de napoleon', 689.89, 'Reliquias Históricas', 'assets/images/productos/void_6b105e0ea4186.png'),
(5, 'vampiro gay yaoi', 'se pone en venta este especimen hijo de luz y fer, tiene un aura mistica que emana desde hace 67 años, puede ayudarte con todo menos con matematicas', 100000.00, 'Seres y Objetos Multidimensionales', 'assets/images/productos/void_6b10f0677c802.png'),
(6, 'ian altamar', 'hizo galletas', 1000000.00, 'Reliquias Históricas', 'assets/images/productos/void_6b10f2fc9053b.png');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`) VALUES
(1, 'admin'),
(2, 'cliente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol_id` int NOT NULL DEFAULT '2',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `rol_id` (`rol_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol_id`) VALUES
(1, 'Saúl ismael', 'saulstark69@gmail.com', '$2y$12$PyibMCU.t7OIwHC17V.vDukNrk4SbvvXvQXefHxmidSl0L7zTerb.', 1),
(2, 'liam gallagher', 'liamgallagher@olaquetal.com', '$2y$12$sg4vYcMr6Dkzz2Gs2PmQuu4Mm7yVveQg1GOAE/4Msyiq/7ZVH9LBu', 2),
(3, 'tapia tesillos', 'tapiaquesillos@gmail.com', '$2y$12$jnR1WJ0vJs1XyLToq8BLuOyH7Sx4Lkl3O/T9cKW0ycr0hFTMmvCw2', 2),
(4, 'ana elba', 'anaelba@gmail.com', '$2y$12$o2fwjQu3VrjRtZAp3fChLeTMU3uzSfpT8mou2PtYb3TX1NeKsPouS', 2),
(5, 'saul palacio', 'saulpalacio69@gmail.com', '$2y$12$qYp8eo2op9bfzSs.TNVy5eokDeVlw5uES58ZDunlor4lLaxG2cnoa', 1),
(6, 'ian altamar', 'ianreyessecu@gmail.com', '$2y$12$MGJN2oMy4atJXVAacH6dfekPnX8do2CepZdu2sEX4NZ3Xxu4HR.s2', 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

DROP TABLE IF EXISTS `ventas`;
CREATE TABLE IF NOT EXISTS `ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int DEFAULT NULL,
  `usuario_id` int NOT NULL,
  `producto_id` int NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `total` decimal(10,2) NOT NULL,
  `fecha_venta` datetime DEFAULT CURRENT_TIMESTAMP,
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En espera',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `producto_id` (`producto_id`)
) ENGINE=MyISAM AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id`, `pedido_id`, `usuario_id`, `producto_id`, `cantidad`, `total`, `fecha_venta`, `estado`) VALUES
(1, NULL, 2, 1, 4, 312.20, '2026-12-02 11:19:41', 'En espera'),
(2, NULL, 2, 2, 9, 81000.00, '2026-12-02 11:48:49', 'En espera'),
(3, NULL, 2, 3, 24, 1624.08, '2026-12-02 11:49:16', 'En espera'),
(4, NULL, 2, 2, 10, 90000.00, '2026-12-02 11:51:43', 'En espera'),
(5, NULL, 3, 1, 2, 156.10, '2026-12-02 11:59:26', 'En espera'),
(6, NULL, 4, 1, 5, 390.25, '2026-12-02 12:04:32', 'En espera'),
(7, NULL, 2, 4, 20, 13797.80, '2026-12-02 12:06:46', 'En espera'),
(8, NULL, 2, 3, 1, 67.67, '2026-12-02 12:19:29', 'En espera'),
(9, NULL, 2, 4, 2, 1379.78, '2026-12-02 12:19:29', 'En espera'),
(10, NULL, 2, 2, 1, 9000.00, '2026-12-02 12:19:29', 'En espera'),
(11, NULL, 2, 1, 1, 78.05, '2026-12-02 12:19:29', 'En espera'),
(12, NULL, 2, 3, 3, 203.01, '2026-12-02 12:22:22', 'En espera'),
(13, NULL, 2, 4, 2, 1379.78, '2026-12-02 12:22:22', 'En espera'),
(14, NULL, 5, 6, 5, 5000000.00, '2026-12-02 22:42:35', 'En espera'),
(15, NULL, 6, 6, 3, 3000000.00, '2026-12-02 22:44:14', 'En espera'),
(16, NULL, 6, 2, 1, 9000.00, '2026-12-02 22:44:14', 'En espera'),
(17, NULL, 1, 3, 4, 270.68, '2026-12-03 10:30:03', 'En espera'),
(18, NULL, 1, 3, 1, 67.67, '2026-12-03 10:31:20', 'En espera'),
(19, NULL, 1, 3, 1, 67.67, '2026-12-03 10:33:17', 'En espera'),
(20, NULL, 1, 1, 1, 78.05, '2026-12-03 10:33:17', 'Entregado'),
(21, NULL, 1, 3, 1, 67.67, '2026-12-03 10:47:19', 'En espera'),
(22, NULL, 1, 3, 1, 67.67, '2026-12-03 10:49:35', 'En espera'),
(23, 1, 1, 6, 3, 3000000.00, '2026-12-03 10:53:27', 'En espera'),
(24, 2, 1, 1, 1, 78.05, '2026-12-03 10:54:51', 'En espera'),
(25, 2, 1, 3, 1, 67.67, '2026-12-03 10:54:51', 'En espera'),
(26, 2, 1, 4, 1, 689.89, '2026-12-03 10:54:51', 'En espera'),
(27, 3, 1, 3, 1, 67.67, '2026-12-03 11:12:06', 'En espera');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
