/* ===========================================================================
 * MISORTEOS · analizador_ia.js (V4 multiprompt)
 * - Ejecuta 6 prompts sobre la misma imagen:
 *   requisitos, cuentas, premios, extractor, tasador  → Flash (auto en backend)
 *   fechas                                           → Pro (auto en backend)
 * - Backend: /api/analizar_prompt.php
 * - Muestra resultados en #live-results-container
 * - Expone window.startAnalysis() por compatibilidad
 * =========================================================================== */

(() => {
  'use strict';

  /* ---------------------------- Utilidades DOM ---------------------------- */

  function $(sel, root = document) { return root.querySelector(sel); }
  function $all(sel, root = document) { return Array.from(root.querySelectorAll(sel)); }

  // Intenta localizar el input de archivo de forma robusta
  function getImageInput() {
    return document.getElementById('ai-image-upload') ||
           document.getElementById('image-upload') ||
           $('input[type="file"]');
  }

  // Crea contenedor de resultados si no existe
  function ensureResultsHost() {
    let host = document.getElementById('live-results-container');
    if (!host) {
      host = document.createElement('div');
      host.id = 'live-results-container';
      host.className = 'rounded-xl p-4 border border-gray-700 bg-black/30 text-[12px] leading-relaxed whitespace-pre-wrap text-slate-200';
      // intenta colocarlo debajo de la zona de preview si existe
      const previewZone = document.getElementById('ai-preview') || document.body;
      previewZone.appendChild(host);
    }
    return host;
  }

  // Etiqueta pequeña de estado
  function setStatus(text, type = 'info') {
    let el = document.getElementById('ai-status');
    if (!el) {
      el = document.createElement('div');
      el.id = 'ai-status';
      el.className = 'text-xs mt-2';
      const host = ensureResultsHost();
      host.parentNode.insertBefore(el, host);
    }
    const color = type === 'error' ? '#ef4444' : type === 'ok' ? '#22c55e' : '#93c5fd';
    el.innerHTML = `<span style="display:inline-block;padding:.25rem .5rem;border:1px solid ${color};border-radius:.5rem;color:${color};opacity:.9">${text}</span>`;
  }

  /* ----------------------- Cliente de IA multiprompt ---------------------- */

  // Llama al backend con el prompt indicado
  async function analizarConPrompt(promptKey, fileObj) {
    if (!(fileObj instanceof File)) {
      throw new Error('analizarConPrompt: se esperaba un File válido');
    }
    const fd = new FormData();
    fd.append('imagen', fileObj);

    const url = `/api/analizar_prompt.php?prompt=${encodeURIComponent(promptKey)}`;
    const res = await fetch(url, { method: 'POST', body: fd });

    if (!res.ok) {
      const txt = await res.text().catch(() => '');
      throw new Error(`[${res.status}] Error backend analizar_prompt: ${txt || 'sin cuerpo'}`);
    }
    const json = await res.json().catch(() => null);
    if (!json || json.ok !== true) {
      throw new Error(`Respuesta IA inválida o ok:false => ${JSON.stringify(json)}`);
    }
    return json; // { ok, prompt, modelo, formato, max_tokens, model_limit, salida }
  }

  // Pinta una tarjeta con el resultado
  function pintarResultadosIA(hostEl, resp, titulo = null) {
    if (!hostEl) return;
    const header = titulo || `prompt: ${resp.prompt} · modelo: ${resp.modelo} · tokens: ${resp.max_tokens ?? 'auto'}`;
    const pretty = JSON.stringify(resp.salida ?? resp, null, 2);
    const card = document.createElement('div');
    card.className = 'rounded-xl p-3 border border-emerald-700 bg-emerald-900/15 mb-3';
    card.innerHTML = `
      <div class="text-xs opacity-70 mb-1">${header}</div>
      <pre class="text-[12px] leading-relaxed whitespace-pre-wrap">${pretty}</pre>
    `;
    hostEl.appendChild(card);
  }

  // Limpia el contenedor de resultados
  function clearResults(hostEl) {
    if (hostEl) hostEl.innerHTML = '';
  }

  /* ------------------------------ Orquestador ----------------------------- */

  // Lanza los 6 prompts secuencialmente sobre la misma imagen
  async function runAllPrompts(fileObj) {
    const host = ensureResultsHost();
    clearResults(host);

    const salidaGlobal = {};
    const prompts = [
      'requisitos', // Flash
      'cuentas',    // Flash
      'premios',    // Flash
      'extractor',  // Flash
      'tasador',    // Flash
      'fechas'      // Pro (lo decide backend)
    ];

    for (const key of prompts) {
      try {
        setStatus(`Analizando: ${key}…`);
        const r = await analizarConPrompt(key, fileObj);
        salidaGlobal[key] = r.salida ?? r;
        pintarResultadosIA(host, r);
      } catch (err) {
        console.warn(`Error en ${key}:`, err);
        const errCard = document.createElement('div');
        errCard.className = 'rounded-xl p-3 border border-red-700 bg-red-900/15 mb-3';
        errCard.innerHTML = `
          <div class="text-xs opacity-70 mb-1">Error en <b>${key}</b></div>
          <pre class="text-[12px] leading-relaxed whitespace-pre-wrap">${String(err)}</pre>
        `;
        host.appendChild(errCard);
      }
    }

    // Resumen final (agregado)
    pintarResultadosIA(host, {
      prompt: 'resumen',
      modelo: 'multi (flash+pro)',
      max_tokens: 'auto',
      salida: salidaGlobal
    }, 'Resumen agregado (multi-prompt)');
    setStatus('Análisis completo ✔', 'ok');
  }

  /* ---------------------------- Entrada de usuario ------------------------ */

  // Handler del botón "Empezar análisis"
  async function startAnalysis() {
    try {
      setStatus('Preparando análisis…');
      const input = getImageInput();
      if (!input || !input.files || !input.files[0]) {
        setStatus('Selecciona una imagen primero', 'error');
        console.warn('No se encontró input de imagen o no hay archivo.');
        return;
      }
      const file = input.files[0];

      // Puedes validar tamaño si quieres evitar miniaturas
      if (file.size < 2 * 1024) {
        setStatus('La imagen es demasiado pequeña (min 2 KB)', 'error');
        return;
      }

      await runAllPrompts(file);
    } catch (e) {
      console.error(e);
      setStatus('Error inesperado en el análisis', 'error');
      const host = ensureResultsHost();
      const errCard = document.createElement('div');
      errCard.className = 'rounded-xl p-3 border border-red-700 bg-red-900/15 mb-3';
      errCard.innerHTML = `
        <div class="text-xs opacity-70 mb-1">Fallo general</div>
        <pre class="text-[12px] leading-relaxed whitespace-pre-wrap">${String(e)}</pre>
      `;
      host.appendChild(errCard);
    }
  }

  /* --------------------------- Enlazado de eventos ------------------------ */

  // Intenta asociar al botón principal (varias opciones defensivas)
  function wireButton() {
    const candidates = [
      '#ai-start-btn',
      '#ai-start',
      '[data-ai-start]',
      'button.ai-start',
      'button[type="button"].start-analisis',
      'button:contains("Empezar Análisis")'
    ];
    for (const sel of candidates) {
      const btn = $(sel);
      if (btn) {
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          startAnalysis();
        });
        return true;
      }
    }
    return false;
  }

  // Fallback: expone la función global por si el HTML hace onclick="startAnalysis()"
  window.startAnalysis = startAnalysis;

  // Autowired cuando cargue el DOM
  document.addEventListener('DOMContentLoaded', () => {
    ensureResultsHost();
    wireButton(); // si no encuentra botón, puedes llamar a startAnalysis() manualmente
  });

})();
