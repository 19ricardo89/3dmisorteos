#!/usr/bin/env sh
set -e

# 1) Arranca el servicio de Ollama en background
ollama serve &

# 2) Espera a que el daemon quede listo
#    (intentamos hasta que responda /api/tags)
for i in $(seq 1 30); do
  if curl -s http://localhost:11434/api/tags >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

# 3) Precarga el modelo que quieres tener listo desde el inicio
#    -> gemma3 4B instruct con QAT (rápido y bueno para JSON)
ollama pull gemma3:4b-it-qat

# 4) Deja el contenedor “en foreground” (para que no se pare)
tail -f /dev/null
