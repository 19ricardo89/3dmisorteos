-- phpMyAdmin SQL Dump
-- version 4.9.11
-- https://www.phpmyadmin.net/
--
-- Servidor: db5018730203.hosting-data.io
-- Tiempo de generación: 18-10-2025 a las 17:08:26
-- Versión del servidor: 10.11.14-MariaDB-log
-- Versión de PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `dbs14818859`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sorteos`
--

CREATE TABLE `sorteos` (
  `id` int(10) UNSIGNED NOT NULL,
  `legacy_id` varchar(64) DEFAULT NULL,
  `titulo` varchar(255) NOT NULL,
  `cuentas` varchar(255) DEFAULT NULL,
  `mentions_required` tinyint(3) UNSIGNED DEFAULT NULL,
  `share_in_stories` enum('si','no','opcional','desconocido') DEFAULT 'desconocido',
  `categoria` varchar(64) DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `end_at_utc` datetime DEFAULT NULL,
  `end_original` varchar(64) DEFAULT NULL,
  `status` enum('active','ended','foreign','hidden') NOT NULL DEFAULT 'active',
  `texto_original` text DEFAULT NULL,
  `analisis_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`analisis_json`)),
  `fuente` varchar(50) DEFAULT NULL,
  `imagen_url` text DEFAULT NULL,
  `imagen_principal_id` int(10) UNSIGNED DEFAULT NULL,
  `ia_confidence` decimal(5,2) DEFAULT NULL,
  `etiquetas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `estado` enum('borrador','publicado','descartado','limbo') NOT NULL DEFAULT 'borrador',
  `source_hash` char(64) DEFAULT NULL,
  `duplicate_of` int(11) DEFAULT NULL,
  `analizado_en` timestamp NULL DEFAULT NULL,
  `prompts_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`prompts_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sorteos_ai`
--

CREATE TABLE `sorteos_ai` (
  `sorteo_id` int(10) UNSIGNED NOT NULL,
  `extractor_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extractor_json`)),
  `cuentas_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cuentas_json`)),
  `fechas_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`fechas_json`)),
  `requisitos_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`requisitos_json`)),
  `premios_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`premios_json`)),
  `tasador_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tasador_json`)),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sorteos_imagenes`
--

CREATE TABLE `sorteos_imagenes` (
  `id` int(10) UNSIGNED NOT NULL,
  `sorteo_id` int(10) UNSIGNED DEFAULT NULL,
  `is_principal` tinyint(1) NOT NULL DEFAULT 0,
  `sha256` char(64) NOT NULL,
  `mime` varchar(64) NOT NULL,
  `size_bytes` int(10) UNSIGNED NOT NULL,
  `width` smallint(5) UNSIGNED DEFAULT NULL,
  `height` smallint(5) UNSIGNED DEFAULT NULL,
  `origin_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `data` longblob NOT NULL,
  `url_abs` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sorteos_prompts_historial`
--

CREATE TABLE `sorteos_prompts_historial` (
  `id` int(10) UNSIGNED NOT NULL,
  `sorteo_id` int(10) UNSIGNED NOT NULL,
  `prompt` enum('extractor','cuentas','fechas','requisitos','premios','tasador') NOT NULL,
  `ok` tinyint(1) NOT NULL DEFAULT 0,
  `modelo` varchar(100) DEFAULT NULL,
  `latencia_ms` int(10) UNSIGNED DEFAULT NULL,
  `resultado_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`resultado_json`)),
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_sorteos_imagenes`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_sorteos_imagenes` (
`id` int(10) unsigned
,`sorteo_id` int(10) unsigned
,`is_principal` tinyint(1)
,`sha256` char(64)
,`mime` varchar(64)
,`size_bytes` int(10) unsigned
,`width` smallint(5) unsigned
,`height` smallint(5) unsigned
,`origin_url` text
,`created_at` timestamp
,`data` longblob
,`url_abs` varchar(53)
,`url_abs_sid` varchar(68)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `v_sorteos_imagenes`
--
DROP TABLE IF EXISTS `v_sorteos_imagenes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`o14818859`@`%` SQL SECURITY DEFINER VIEW `v_sorteos_imagenes`  AS SELECT `si`.`id` AS `id`, `si`.`sorteo_id` AS `sorteo_id`, `si`.`is_principal` AS `is_principal`, `si`.`sha256` AS `sha256`, `si`.`mime` AS `mime`, `si`.`size_bytes` AS `size_bytes`, `si`.`width` AS `width`, `si`.`height` AS `height`, `si`.`origin_url` AS `origin_url`, `si`.`created_at` AS `created_at`, `si`.`data` AS `data`, concat('https://www.misorteos.es/api/imagen.php?id=',`si`.`id`) AS `url_abs`, concat('https://www.misorteos.es/api/imagen.php?id=',`si`.`id`,'&sid=',`si`.`sorteo_id`) AS `url_abs_sid` FROM `sorteos_imagenes` AS `si``si` ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `sorteos`
--
ALTER TABLE `sorteos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `legacy_id` (`legacy_id`),
  ADD UNIQUE KEY `source_hash` (`source_hash`),
  ADD KEY `idx_end_at` (`end_at_utc`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_categoria` (`categoria`),
  ADD KEY `fk_sorteos_imagen_principal` (`imagen_principal_id`);

--
-- Indices de la tabla `sorteos_ai`
--
ALTER TABLE `sorteos_ai`
  ADD PRIMARY KEY (`sorteo_id`);

--
-- Indices de la tabla `sorteos_imagenes`
--
ALTER TABLE `sorteos_imagenes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sorteo_id` (`sorteo_id`),
  ADD KEY `idx_sha256` (`sha256`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indices de la tabla `sorteos_prompts_historial`
--
ALTER TABLE `sorteos_prompts_historial`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sorteo_prompt` (`sorteo_id`,`prompt`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `sorteos`
--
ALTER TABLE `sorteos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=264;

--
-- AUTO_INCREMENT de la tabla `sorteos_imagenes`
--
ALTER TABLE `sorteos_imagenes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT de la tabla `sorteos_prompts_historial`
--
ALTER TABLE `sorteos_prompts_historial`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=206;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `sorteos`
--
ALTER TABLE `sorteos`
  ADD CONSTRAINT `fk_sorteos_imagen_principal` FOREIGN KEY (`imagen_principal_id`) REFERENCES `sorteos_imagenes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `sorteos_ai`
--
ALTER TABLE `sorteos_ai`
  ADD CONSTRAINT `fk_ai_sorteo` FOREIGN KEY (`sorteo_id`) REFERENCES `sorteos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `sorteos_imagenes`
--
ALTER TABLE `sorteos_imagenes`
  ADD CONSTRAINT `fk_img_sorteo` FOREIGN KEY (`sorteo_id`) REFERENCES `sorteos` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `sorteos_prompts_historial`
--
ALTER TABLE `sorteos_prompts_historial`
  ADD CONSTRAINT `fk_hist_sorteo` FOREIGN KEY (`sorteo_id`) REFERENCES `sorteos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
