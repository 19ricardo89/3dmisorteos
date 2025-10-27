<?php
// lib/ollama_client.php
require_once __DIR__ . '/../config/ai_hosts.php';

function ollama_post(string $path, array $payload, int $timeout = 30): array {
  $url = OLLAMA_BASE_URL . $path;
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => $timeout,
  ]);
  $raw = curl_exec($ch);
  $errno = curl_errno($ch);
  $err   = curl_error($ch);
  $http  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  if ($errno) throw new RuntimeException("cURL($url) error $errno: $err");
  if ($http < 200 || $http >= 300) throw new RuntimeException("HTTP $http en $url: $raw");

  $json = json_decode($raw, true);
  return is_array($json) ? $json : ['raw' => $raw];
}
