<?php
require_once __DIR__.'/ai_hosts.php';
// config/ai_keys.php
// Configuración de la API Key de IA (Gemini)

/**
 * Tu API Key de Google AI Studio (Gemini).
 * Asegúrate de que esta clave tenga permisos para los modelos:
 * - 'gemini-2.5-pro'
 * - 'gemini-2.5-flash'
 */
define('GEMINI_API_KEY', 'AIzaSyDn0sXYLceyx8zpFumjrPCZQtQpLrG-hsk'); // <-- ¡REEMPLAZAR!

/**
 * Modelos de IA (Hoja de Ruta V4 - Corregidos)
 * Como solicitaste, apuntamos a las versiones 2.5.
 */
define('GEMINI_MODEL_PRO', 'gemini-2.5-pro');   // Para 'experto_fechas'
define('GEMINI_MODEL_FLASH', 'gemini-2.5-flash'); // Para el resto de prompts

?>
