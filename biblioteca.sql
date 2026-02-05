-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 12-01-2025 a las 11:32:37
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `biblioteca`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL,
  `clave` varchar(50) NOT NULL,
  `valor` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`id`, `clave`, `valor`) VALUES
(1, 'nombre_aplicacion', 'Biblioteca Virtual'),
(2, 'tema_aplicacion', 'oscuro');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `libros`
--

CREATE TABLE `libros` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `autor` varchar(255) NOT NULL,
  `anio` int(11) NOT NULL,
  `stock` int(11) NOT NULL,
  `genero` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `libros`
--

INSERT INTO `libros` (`id`, `nombre`, `autor`, `anio`, `stock`, `genero`) VALUES
(1, 'El Quijote', 'Miguel de Cervantes', 1605, 10, 'Clásico'),
(2, '1984', 'George Orwell', 1949, 5, 'Distopía'),
(3, 'El Gran Gatsby', 'F. Scott Fitzgerald', 1925, 0, 'Ficción'),
(4, 'El Código Da Vinci', 'Dan Brown', 2003, 5, 'Misterio'),
(5, 'La Sombra del Viento', 'Carlos Ruiz Zafón', 2001, 3, 'Ficción'),
(6, 'Harry Potter y la Piedra Filosofal', 'J.K. Rowling', 1997, 3, 'Fantasía'),
(11, 'El Mago', 'Colm Tóibín', 1955, 6, 'Accion');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamos`
--

CREATE TABLE `prestamos` (
  `id` int(11) NOT NULL,
  `usuario_nombre_usuario` varchar(100) DEFAULT NULL,
  `libro_id` int(11) DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_devolucion` date DEFAULT NULL,
  `estado` enum('devuelto','reservado','en posesión') DEFAULT 'reservado'
) ;

--
-- Volcado de datos para la tabla `prestamos`
--

INSERT INTO `prestamos` (`id`, `usuario_nombre_usuario`, `libro_id`, `fecha_inicio`, `fecha_devolucion`, `estado`) VALUES
(2, 'ana456', 2, '2025-01-05', '2025-01-10', 'devuelto'),
(3, 'maria789', 3, NULL, NULL, 'reservado'),
(7, 'prueba1', 4, '2025-01-01', NULL, 'en posesión'),
(8, 'prueba1', 5, '2025-01-05', '2025-01-10', 'devuelto');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservar`
--

CREATE TABLE `reservar` (
  `id` int(11) NOT NULL,
  `libro_id` int(11) NOT NULL,
  `usuario_id` varchar(255) NOT NULL,
  `fecha_reserva` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_devoluciones`
--

CREATE TABLE `solicitudes_devoluciones` (
  `id` int(11) NOT NULL,
  `nombre_usuario` varchar(255) NOT NULL,
  `id_libro` int(11) NOT NULL,
  `estado` enum('pendiente','aceptado','denegado') DEFAULT 'pendiente',
  `fecha_solicitud` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitudes_devoluciones`
--

INSERT INTO `solicitudes_devoluciones` (`id`, `nombre_usuario`, `id_libro`, `estado`, `fecha_solicitud`) VALUES
(5, 'prueba2', 6, 'pendiente', '2025-01-12 00:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_prestamos`
--

CREATE TABLE `solicitudes_prestamos` (
  `id` int(11) NOT NULL,
  `nombre_usuario` varchar(255) NOT NULL,
  `id_libro` int(11) NOT NULL,
  `estado` enum('pendiente','aceptado','denegado') DEFAULT 'pendiente',
  `fecha_solicitud` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitudes_prestamos`
--

INSERT INTO `solicitudes_prestamos` (`id`, `nombre_usuario`, `id_libro`, `estado`, `fecha_solicitud`) VALUES
(7, 'prueba1', 6, 'pendiente', '2025-01-11 13:46:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `nombre_usuario` varchar(100) NOT NULL,
  `correo_electronico` varchar(255) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `tipo` enum('admin','bibliotecario','lector') DEFAULT 'lector'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`nombre_usuario`, `correo_electronico`, `contrasena`, `tipo`) VALUES
('ana456', 'ana@email.com', '5678', 'bibliotecario'),
('maria789', 'maria@email.com', 'abcd', 'admin'),
('prueba1', 'prueba@gmail.com', '123', 'lector'),
('prueba2', 'prueba2@gmail.com', '123', 'lector'),
('prueba3', 'prueba3@gmail.com', '123', 'bibliotecario'),
('prueba4', 'p4@gmail.com', '123', 'admin');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `libros`
--
ALTER TABLE `libros`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prestamos_ibfk_1` (`usuario_nombre_usuario`),
  ADD KEY `prestamos_ibfk_2` (`libro_id`);

--
-- Indices de la tabla `reservar`
--
ALTER TABLE `reservar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reservar_ibfk_1` (`libro_id`),
  ADD KEY `reservar_ibfk_2` (`usuario_id`);

--
-- Indices de la tabla `solicitudes_devoluciones`
--
ALTER TABLE `solicitudes_devoluciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `solicitudes_devoluciones_ibfk_1` (`nombre_usuario`),
  ADD KEY `solicitudes_devoluciones_ibfk_2` (`id_libro`);

--
-- Indices de la tabla `solicitudes_prestamos`
--
ALTER TABLE `solicitudes_prestamos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `solicitudes_prestamos_ibfk_1` (`nombre_usuario`),
  ADD KEY `solicitudes_prestamos_ibfk_2` (`id_libro`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`nombre_usuario`),
  ADD UNIQUE KEY `correo_electronico` (`correo_electronico`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `libros`
--
ALTER TABLE `libros`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservar`
--
ALTER TABLE `reservar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `solicitudes_devoluciones`
--
ALTER TABLE `solicitudes_devoluciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `solicitudes_prestamos`
--
ALTER TABLE `solicitudes_prestamos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD CONSTRAINT `prestamos_ibfk_1` FOREIGN KEY (`usuario_nombre_usuario`) REFERENCES `usuarios` (`nombre_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `prestamos_ibfk_2` FOREIGN KEY (`libro_id`) REFERENCES `libros` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reservar`
--
ALTER TABLE `reservar`
  ADD CONSTRAINT `reservar_ibfk_1` FOREIGN KEY (`libro_id`) REFERENCES `libros` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservar_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`nombre_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `solicitudes_devoluciones`
--
ALTER TABLE `solicitudes_devoluciones`
  ADD CONSTRAINT `solicitudes_devoluciones_ibfk_1` FOREIGN KEY (`nombre_usuario`) REFERENCES `usuarios` (`nombre_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `solicitudes_devoluciones_ibfk_2` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `solicitudes_prestamos`
--
ALTER TABLE `solicitudes_prestamos`
  ADD CONSTRAINT `solicitudes_prestamos_ibfk_1` FOREIGN KEY (`nombre_usuario`) REFERENCES `usuarios` (`nombre_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `solicitudes_prestamos_ibfk_2` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
