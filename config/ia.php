<?php
// config/ia.php
// Motor IA por defecto: OLLAMA (gemma3 4b-it-qat)
define('IA_ENGINE', 'ollama');
define('OLLAMA_URL', 'http://localhost:11435'); // cambia a 11434 si lo liberas
define('OLLAMA_MODEL', 'gemma3:4b-it-qat');

// Opciones recomendadas para JSON estable
define('IA_TEMPERATURE', 0.25);
define('IA_NUM_CTX', 4096);
define('IA_REPEAT_PENALTY', 1.1);
define('IA_TIMEOUT', 25);
