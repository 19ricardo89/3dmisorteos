-- phpMyAdmin SQL Dump
-- version 4.9.11
-- https://www.phpmyadmin.net/
--
-- Servidor: db5018730203.hosting-data.io
-- Tiempo de generación: 19-10-2025 a las 17:32:22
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
  `imagen_path_rel` varchar(255) DEFAULT NULL,
  `imagen_url_abs` varchar(500) DEFAULT NULL,
  `imagen_mime` varchar(100) DEFAULT NULL,
  `imagen_ext` varchar(10) DEFAULT NULL,
  `imagen_sha1` char(40) DEFAULT NULL,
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

--
-- Volcado de datos para la tabla `sorteos`
--

INSERT INTO `sorteos` (`id`, `imagen_path_rel`, `imagen_url_abs`, `imagen_mime`, `imagen_ext`, `imagen_sha1`, `legacy_id`, `titulo`, `cuentas`, `mentions_required`, `share_in_stories`, `categoria`, `valor`, `end_date`, `end_time`, `end_at_utc`, `end_original`, `status`, `texto_original`, `analisis_json`, `fuente`, `imagen_url`, `imagen_principal_id`, `ia_confidence`, `etiquetas`, `created_at`, `updated_at`, `estado`, `source_hash`, `duplicate_of`, `analizado_en`, `prompts_json`) VALUES
(287, 'uploads/sorteos/287/original.png', 'https://www.misorteos.es/uploads/sorteos/287/original.png', 'image/png', 'png', 'cc1b107ab4ea2c18485e514ba4003a33d10dbd74', NULL, 'Portátil Lenovo IdeaPad Slim 3 Chromebook Gen 8', '@tp_spain', 1, 'opcional', NULL, '325.00', '2025-10-13', '23:59:00', '2025-10-13 23:59:00', '13/10/2025 at 11:59pm', '', '¡Participa hasta el 13 de Octubre! Participate until October 13! tp_spain COZY GIVEAWAY ✨ ? Autumn invites you to enjoy something warm while watching a movie wherever you like. If you want to win this laptop to watch it, follow the rules: 1 LIKE the post 2 FOLLOW US 3 TAG your tag your movie buddy ? Extra entry → share in your stories and mention us. Comment EXTRA when you do it. ⚠️ Participate until 13/10/2025 at 11:59pm. We are raffling a Lenovo IdeaPad Slim 3 Chromebook Gen 8* among all participants on Facebook and Instagram (a single prize will be awarded across both social networks). Shipping is limited to the peninsula only. If you\'re part of the TP team, please review the employee gift policy.', '{\"fechas_limite\":[\"13 de Octubre\",\"October 13\",\"13/10/2025\"],\"menciones\":[\"tp_spain\"],\"palabras_clave\":[\"GIVEAWAY\",\"sorteo\",\"raffle\",\"laptop\",\"Chromebook\",\"Lenovo IdeaPad Slim 3 Chromebook Gen 8\",\"Facebook\",\"Instagram\"],\"emojis\":[\"✨\",\"🍁\",\"🤩\",\"⚠️\"],\"acciones_requeridas\":[\"LIKE the post\",\"FOLLOW US\",\"TAG your movie buddy\",\"share in your stories\",\"mention us\",\"Comment EXTRA\"],\"plataformas\":[\"Facebook\",\"Instagram\"],\"premios\":[\"Lenovo IdeaPad Slim 3 Chromebook Gen 8\"],\"restricciones_envio\":[\"peninsula only\"],\"idiomas_detectados\":[\"es\",\"en\"],\"texto_adicional_irrelevante\":[\"If you\'re part of the TP team, please review the employee gift policy.\"]}', NULL, NULL, NULL, NULL, NULL, '2025-10-19 17:30:46', '2025-10-19 17:31:25', 'borrador', NULL, NULL, '2025-10-19 15:31:25', '{\"extractor\":{\"ok\":true,\"modelo\":\"gemini-2.5-flash\",\"ms\":12490,\"data\":{\"texto_original\":\"¡Participa hasta el 13 de Octubre! Participate until October 13! tp_spain COZY GIVEAWAY ✨ 🍁 Autumn invites you to enjoy something warm while watching a movie wherever you like. If you want to win this laptop to watch it, follow the rules: 1 LIKE the post 2 FOLLOW US 3 TAG your tag your movie buddy 🤩 Extra entry → share in your stories and mention us. Comment EXTRA when you do it. ⚠️ Participate until 13/10/2025 at 11:59pm. We are raffling a Lenovo IdeaPad Slim 3 Chromebook Gen 8* among all participants on Facebook and Instagram (a single prize will be awarded across both social networks). Shipping is limited to the peninsula only. If you\'re part of the TP team, please review the employee gift policy.\",\"analisis_json\":{\"fechas_limite\":[\"13 de Octubre\",\"October 13\",\"13/10/2025\"],\"menciones\":[\"tp_spain\"],\"palabras_clave\":[\"GIVEAWAY\",\"sorteo\",\"raffle\",\"laptop\",\"Chromebook\",\"Lenovo IdeaPad Slim 3 Chromebook Gen 8\",\"Facebook\",\"Instagram\"],\"emojis\":[\"✨\",\"🍁\",\"🤩\",\"⚠️\"],\"acciones_requeridas\":[\"LIKE the post\",\"FOLLOW US\",\"TAG your movie buddy\",\"share in your stories\",\"mention us\",\"Comment EXTRA\"],\"plataformas\":[\"Facebook\",\"Instagram\"],\"premios\":[\"Lenovo IdeaPad Slim 3 Chromebook Gen 8\"],\"restricciones_envio\":[\"peninsula only\"],\"idiomas_detectados\":[\"es\",\"en\"],\"texto_adicional_irrelevante\":[\"If you\'re part of the TP team, please review the employee gift policy.\"]}},\"saved_at\":\"2025-10-19T17:30:59+00:00\"},\"cuentas\":{\"ok\":true,\"modelo\":\"gemini-2.5-flash\",\"ms\":5191,\"data\":{\"cuentas\":[\"@tp_spain\"]},\"saved_at\":\"2025-10-19T17:31:05+00:00\"},\"fechas\":{\"ok\":true,\"modelo\":\"gemini-2.5-flash\",\"ms\":8094,\"data\":{\"date\":\"2025-10-13\",\"ends_at_time\":\"23:59h\",\"is_priority_time\":false,\"end_original\":\"13/10/2025 at 11:59pm\",\"end_at_utc\":\"2025-10-13T23:59:00Z\"},\"saved_at\":\"2025-10-19T17:31:13+00:00\"},\"requisitos\":{\"ok\":true,\"modelo\":\"gemini-2.5-flash\",\"ms\":3994,\"data\":{\"mentions_required\":1,\"share_in_stories\":\"opcional\"},\"saved_at\":\"2025-10-19T17:31:17+00:00\"},\"premios\":{\"ok\":true,\"modelo\":\"gemini-2.5-flash\",\"ms\":3383,\"data\":{\"titulo\":\"Portátil Lenovo IdeaPad Slim 3 Chromebook Gen 8\",\"categoria\":\"informatica\"},\"saved_at\":\"2025-10-19T17:31:20+00:00\"},\"tasador\":{\"ok\":true,\"modelo\":\"gemini-2.5-flash\",\"ms\":3887,\"data\":{\"valor\":325},\"saved_at\":\"2025-10-19T17:31:25+00:00\"}}');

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
  ADD KEY `fk_sorteos_imagen_principal` (`imagen_principal_id`),
  ADD KEY `idx_sorteos_imgsha1` (`imagen_sha1`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `sorteos`
--
ALTER TABLE `sorteos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=288;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
