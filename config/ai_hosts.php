<?php
// config/ai_hosts.php — Windows + Docker-aware
if (!defined('OLLAMA_BASE_URL')) {
  $dockerDefault = 'http://ollama:11434';      // PHP en contenedor, misma red
  $hostDefault   = 'http://localhost:11434';   // PHP en host Windows

  $phpInDocker = is_readable('/proc/1/cgroup') && strpos(@file_get_contents('/proc/1/cgroup'), 'docker') !== false;

  $base = getenv('OLLAMA_BASE_URL') ?: ($phpInDocker ? $dockerDefault : $hostDefault);
  define('OLLAMA_BASE_URL', rtrim($base, '/'));
}
