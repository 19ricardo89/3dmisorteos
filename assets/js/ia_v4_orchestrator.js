// assets/js/ia_v4_orchestrator.js (v1.4 - Auto Publish & Summary)
(() => {
  'use strict';

  const $  = (s, r=document) => r.querySelector(s);
  const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));

  // --- Funciones auxiliares y de estado (sin cambios) ---
  function listOverlays(){ /* ... (igual que antes) ... */
    return Array.from(document.querySelectorAll(
      '#ai-fullscreen-view, .fullscreen-ia-v4, #ia_v4_fullscreen, .ia-v4-overlay'
    ));
  }
  function isShown(el){ /* ... (igual que antes) ... */
     if (!el) return false;
    const cs = getComputedStyle(el);
    if (cs.display === 'none' || cs.visibility === 'hidden' || Number(cs.opacity) === 0) return false;
    const r = el.getBoundingClientRect();
    return r.width > 0 && r.height > 0;
  }
  function getVisibleOverlay(){ /* ... (igual que antes) ... */
    const list = listOverlays();
    if (!list.length) return null;
    return list.find(n =>
      !n.classList.contains('hidden') &&
      n.getAttribute('aria-hidden') !== 'true' &&
      isShown(n)
    ) || list[0] || null;
  }

  const MAX_FILES = 1000;
  const CHIP_KEYS = ['cuentas','fechas','requisitos','premios','tasador','extractor'];
  const EXECUTION_ORDER = [5, 0, 1, 2, 3, 4]; // extractor → ... → tasador
  const keyByChipIndex = (i) => CHIP_KEYS[i];
  const PROMPT_FILES = { extractor: 'extractor_datos', cuentas: 'experto_cuentas', fechas: 'experto_fechas', requisitos: 'experto_requisitos', premios: 'experto_premios', tasador: 'tasador_precios' };

  // Endpoints
  const API = {
    // Los endpoints de analizar_prompt se generan dinámicamente
    crearBorrador:  'api/sorteo_crear_borrador.php',
    guardarPrompt:  'api/prompt_guardar.php',
    guardarSorteo:  'api/sorteo_guardar.php', // Usaremos este para publicar también
  };
  const endpointFor = (key) => `api/analizar_prompt.php?prompt=${encodeURIComponent(key)}`;

  const state = {
    files: [],
    currentIndex: -1,
    mode: 'manual',
    isPaused: false,
    sorteoByIndex: {}, // Guarda el ID del sorteo para cada índice de archivo
    imageUrlByIndex: {}, // Guarda la URL de la imagen si se creó borrador
    resultsCollector: [], // Para el resumen final
    isAnalysisRunning: false, // Flag para evitar solapamientos
  };

  const DEFAULT_COUNTDOWN_MS = 5000;
  let countdownId = null;
  let remainingMs  = 0;

  // --- Funciones UI (sin cambios significativos, excepto closeFullscreen y backToInitialView) ---
  function closeSideMenu() { /* ... (igual que antes) ... */
    const navMenu = $('#nav-menu');
    const overlay = $('#menu-overlay');
    const closeBtn = $('#close-nav-menu');
    if (closeBtn) { try { closeBtn.click(); } catch(_){} }
    if (navMenu) { navMenu.classList.remove('is-open','open','show'); navMenu.style.transform=''; navMenu.style.display=''; }
    if (overlay) { overlay.classList.add('hidden'); overlay.style.display='none'; }
  }
  function openFullscreen() { /* ... (igual que antes) ... */
     closeSideMenu();
    const list = listOverlays();
    let root = getVisibleOverlay() || list[0] || document.querySelector('#ai-fullscreen-view');
    if (!root) {
        console.error("No se encontró el elemento raíz del overlay de IA.");
        return;
    }
    list.forEach(n => {
      n.classList.remove('is-hidden','d-none','closed','collapsed');
      n.classList.add('hidden');
      n.setAttribute('aria-hidden', 'true');
      n.style.display = 'none';
    });
    root.classList.remove('hidden');
    root.setAttribute('aria-hidden', 'false');
    root.style.display    = 'block'; // Asegurar display block
    // Forzar estilos importantes
    root.style.position   = 'fixed'; root.style.inset = '0';
    root.style.width      = '100vw'; root.style.height = '100vh';
    root.style.overflowY  = 'auto'; root.style.overflowX = 'hidden';
    root.style.visibility = 'visible'; root.style.opacity = '1';
    root.style.zIndex     = 999999;

    document.body.classList.add('ia-v4-open');
    if (window.V4Edicion?.mount) window.V4Edicion.mount(); // Montar editor flotante si existe
    console.log("Fullscreen IA abierto.");
  }
  function closeFullscreen() {
    console.log("Cerrando Fullscreen IA...");
    listOverlays().forEach(n => {
      n.classList.add('hidden');
      n.setAttribute('aria-hidden', 'true');
      n.style.display = 'none';
    });
    document.body.classList.remove('ia-v4-open');
    // Asegurarse de limpiar estado al cerrar completamente
    state.isAnalysisRunning = false;
    state.isPaused = false;
    clearCountdown();
    resetUIState();
    if (window.V4Edicion?.hide) window.V4Edicion.hide(); // Ocultar editor flotante
  }
  function setMode(next) { /* ... (igual que antes) ... */
    state.mode = next;
    $('#ai-mode-manual')?.classList.toggle('ai-tab--active', next === 'manual');
    $('#ai-mode-auto')?.classList.toggle('ai-tab--active',   next === 'auto');
  }
  function enable(el)  { el?.removeAttribute('disabled'); }
  function disable(el) { el?.setAttribute('disabled',''); }

  function renderQueue() { /* ... (igual que antes) ... */
     const queue = $('#ai-queue');
    if (!queue) return;
    $$('img[data-blob]', queue).forEach(img => URL.revokeObjectURL(img.getAttribute('data-blob')));
    queue.innerHTML = '';

    state.files.forEach((f, i) => {
      const url  = URL.createObjectURL(f);
      const card = document.createElement('div');
      card.className = 'ai-thumb';
      card.innerHTML = `<img src="${url}" data-blob="${url}" alt="img-${i}" loading="lazy">`; // Añadido loading lazy
      card.title = f.name;
      // Eliminamos el listener de click para evitar cambios manuales durante auto
      // card.addEventListener('click', () => { /* ... */ });
      queue.appendChild(card);
    });

    const cap = document.createElement('div');
    cap.style.cssText = 'margin-top:6px; opacity:.7; font-size:12px; grid-column: 1 / -1;'; // Ocupa todo el ancho
    cap.textContent = `${state.files.length} / ${MAX_FILES} imágenes`;
    queue.appendChild(cap);
  }
  function addFiles(list) { /* ... (igual que antes) ... */
    const incoming = Array.from(list || []).filter(f => f.type.startsWith('image/'));
    if (!incoming.length) return;
    const remaining = MAX_FILES - state.files.length;
    if (remaining <= 0) { alert(`Has alcanzado el máximo de ${MAX_FILES} imágenes.`); return; }
    const toAdd = incoming.slice(0, Math.max(0, remaining));
    if (toAdd.length < incoming.length) alert(`Solo se añaden ${toAdd.length} imágenes (máximo ${MAX_FILES}).`);
    state.files.push(...toAdd);
    if (state.currentIndex === -1) state.currentIndex = 0;
    renderQueue();
    enable($('#ai-start'));
    enable($('#ai-next')); // Habilitar 'Siguiente' aquí también podría tener sentido
  }
  function paintAnalysisImage() { /* ... (igual que antes) ... */
    const img = $('#analysis-image-preview');
    const i = state.currentIndex;
    const f = state.files[i];
    if (!img || i < 0 || i >= state.files.length) {
      if(img) img.src = ''; // Limpiar si no hay imagen válida
      return;
    }
    const urlFromServer = state.imageUrlByIndex[i];
    if (urlFromServer) { img.src = urlFromServer; return; }
    const url = URL.createObjectURL(f);
    img.src = url;
    // No revocar URL inmediatamente, puede ser necesaria si hay reintentos rápidos
    // img.onload = () => URL.revokeObjectURL(url);
    // Podríamos revocarla al pasar a la siguiente imagen o al cerrar.
  }

  // --- Funciones de cambio de vista ---
  function showView(viewId) {
    const root = getVisibleOverlay() || document;
    $$('.ai-view', root).forEach(v => v.classList.add('hidden'));
    const targetView = root.querySelector(`#${viewId}`);
    if (targetView) {
        targetView.classList.remove('hidden');
        console.debug(`Mostrando vista: ${viewId}`);
    } else {
        console.error(`No se encontró la vista con ID: ${viewId}`);
    }
  }

  function backToInitialView() {
    console.log("Volviendo a la vista inicial...");
    showView('ai-initial-view'); // Usa la función showView
    clearCountdown();
    // No resetear currentIndex aquí, podría ser útil mantenerlo
    state.isAnalysisRunning = false; // Detener análisis activo si lo hubiera
    state.isPaused = false;
    resetUIState(); // Restablece botones y contadores
    if (window.V4Edicion?.hide) window.V4Edicion.hide(); // Ocultar editor flotante
  }

  // --- Funciones UI específicas del análisis ---
  function fmtSeconds(ms){ const s = Math.max(0, ms) / 1000; return s.toFixed(1) + 's'; }
  function setCountUI(pct, ms){ /* ... (igual que antes) ... */
    const root = getVisibleOverlay() || document;
    const bar = root.querySelector('#countdown-5s .ai-countbar > span');
    const num = root.querySelector('#countdown-5s .ai-countnum');
    if (bar) bar.style.width = `${Math.min(100, Math.max(0, pct*100))}%`;
    if (num) num.textContent = fmtSeconds(ms);
  }
  function resetCountUI(){ setCountUI(1, 0); } // Inicia en 0s (o el total si prefieres)
  function clearCountdown(){ if (countdownId){ clearInterval(countdownId); countdownId = null; } resetCountUI(); }

  function stepEl(i) { /* ... (igual que antes) ... */
     const root = getVisibleOverlay() || document;
    return root.querySelector(`#progress-6prompts .ai-step[data-step="${i+1}"]`);
  }
  function setStepState(i, stateStr) { /* ... (igual que antes) ... */
    const el = stepEl(i);
    if (!el) return;
    el.classList.remove('is-active','is-ok','is-err');
    if (stateStr === 'active') el.classList.add('is-active');
    else if (stateStr === 'ok') el.classList.add('is-ok');
    else if (stateStr === 'err') el.classList.add('is-err');
  }
  function resetAllSteps() { for (let i=0; i<6; i++) setStepState(i, 'idle'); }

  const RESULTS = {}; // Almacena resultados del prompt actual
  function upsertResultCard(chipIndex, payload) { /* ... (igual que antes) ... */
    const root = getVisibleOverlay() || document;
    const wrap = root.querySelector('#live-results-container');
    if (!wrap) return;
    const key  = keyByChipIndex(chipIndex);
    RESULTS[key] = payload; // Guardar resultado para el resumen

    // Crear/actualizar tarjeta visual
    let card = wrap.querySelector(`[data-result-card="${key}"]`);
    if (!card) {
      card = document.createElement('div');
      card.dataset.resultCard = key;
      card.style.cssText = 'border:1px solid #2a2f45; border-radius:10px; padding:8px; margin-bottom:8px; background:#0b1220;';
      wrap.appendChild(card);
    }
    const { ok=true, ms=0, model='-', data={} } = payload || {};
    const status = ok ? '✅ OK' : '⚠️ ERROR';
    const pretty = JSON.stringify(data, null, 2);
    card.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
        <strong style="text-transform:uppercase;">${key}</strong>
        <div style="opacity:.8;font-size:12px;">${status} • ${ms}ms • ${model}</div>
      </div>
      <pre style="margin:6px 0;white-space:pre-wrap; font-size: 11px; max-height: 150px; overflow-y: auto;">${pretty}</pre>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button class="ai-ghost" style="font-size:11px; padding: 4px 8px;" data-retry="${chipIndex}">Reintentar</button>
      </div>
    `;
  }
  function clearResultsUI(){ /* ... (igual que antes) ... */
     const root = getVisibleOverlay() || document;
    const wrap = root.querySelector('#live-results-container');
    if (wrap) wrap.innerHTML = ''; // Limpiar tarjetas visuales
    for (const k of CHIP_KEYS) delete RESULTS[k]; // Limpiar resultados en memoria
    // No llamamos a renderSummary aquí, se llama después de procesar prompts
  }

  // --- Funciones de Lógica de Análisis ---

  async function persistPrompt({ sorteoId, promptName, ok, model, ms, data }) { /* ... (igual que antes) ... */
     if (!sorteoId) { console.warn("persistPrompt: No hay sorteoId para", promptName); return; }
    try {
      const payload = {
          sorteo_id: sorteoId, prompt: promptName, ok: !!ok,
          modelo: model || 'gemini-2.5-flash', ms: ms || 0,
          result: data || {} // Asegura que 'result' siempre sea un objeto/array
      };
      // console.debug("Persistiendo prompt:", payload); // Log para depurar
      const res = await fetch(API.guardarPrompt, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Sorteo-Id': String(sorteoId), 'X-Prompt': promptName },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });
      const respJson = await res.json().catch(() => ({})); // Captura errores de JSON
      if (!res.ok || !respJson.ok) {
           console.warn(`Persistencia fallida para ${promptName}: ${res.status}`, respJson.error || await res.text().catch(()=>''));
      } else {
           console.debug(`Prompt ${promptName} persistido OK para sorteo ${sorteoId}`);
      }
    } catch (e) {
      console.warn(`Error de red al persistir ${promptName}:`, e);
    }
  }

  async function callPromptOnChip(chipIndex){ /* ... (igual que antes) ... */
     const chipKey = keyByChipIndex(chipIndex);
    const fileKey = PROMPT_FILES[chipKey] || chipKey; // Asegura usar el nombre de archivo correcto
    setStepState(chipIndex, 'active');
    console.log(`Llamando prompt: ${chipKey}`);

    // Forzar FLASH siempre, como se decidió
    const routeModel = () => 'gemini-2.5-flash';
    const loadPromptText = async () => {
      try {
        if (window.PROMPTS?.get) return await window.PROMPTS.get(fileKey);
      } catch (e) { console.error(`Error cargando texto del prompt ${fileKey}:`, e); }
      return null; // Devuelve null si falla la carga
    };

    const t0 = performance.now();
    let modelUsed = 'gemini-2.5-flash'; // Default model
    const sorteoIdCurrent = state.sorteoByIndex[state.currentIndex] || null;

    try {
      // Validar que tenemos ID de sorteo antes de llamar
      if (!sorteoIdCurrent) {
        throw new Error("No se ha creado el borrador del sorteo aún.");
      }

      const url = endpointFor(chipKey); // Usa el endpoint correcto para el prompt
      const promptText = await loadPromptText();
      if (!promptText) throw new Error(`Texto del prompt '${fileKey}' no pudo ser cargado.`);

      // Preparamos payload específico para analizar_prompt.php
      const bodyPayload = {
        sorteo_id: sorteoIdCurrent // Ya no necesita prompt ni nada más aquí si va en URL
      };

      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json', // Importante: enviar como JSON
          // Podríamos quitar X-Sorteo-Id y X-Prompt si ya van en URL/body, pero no molestan
          'X-Sorteo-Id': String(sorteoIdCurrent),
          'X-Prompt': chipKey
        },
        body: JSON.stringify(bodyPayload), // Enviar el ID en el cuerpo JSON
        credentials: 'same-origin',
        cache: 'no-store'
      });

      const raw = await res.text();
      let responseJson;
      try { responseJson = JSON.parse(raw); }
      catch { throw new Error(`HTTP ${res.status} — Cuerpo de respuesta no es JSON válido: ${raw.substring(0, 100)}`); }

      if (!res.ok || !responseJson.ok) {
        throw new Error(responseJson.error || `HTTP ${res.status}`);
      }

      // Extraer datos y modelo usado de la respuesta de analizar_prompt.php
      const data = responseJson.json || responseJson.salida || {}; // Buscar en 'json' o 'salida'
      modelUsed = responseJson.modelo || modelUsed; // Actualizar modelo si viene en respuesta

      // --- Persistencia y UI ---
      const ms = Math.round(performance.now() - t0);
      setStepState(chipIndex, 'ok');
      upsertResultCard(chipIndex, { ok:true, ms, model: modelUsed, data });

      // Persistir el resultado usando prompt_guardar.php
      await persistPrompt({
          sorteoId: sorteoIdCurrent, promptName: chipKey, ok: true,
          model: modelUsed, ms: responseJson.ms || ms, // Usar latencia de API si está disponible
          data: data
      });
      return true;

    } catch (err) {
      console.error(`Error en prompt ${chipKey}:`, err);
      const ms = Math.round(performance.now() - t0);
      setStepState(chipIndex, 'err');
      const errorData = { error: String(err.message || err) };
      upsertResultCard(chipIndex, { ok:false, ms, model: modelUsed, data: errorData });

      // Persistir el error
      await persistPrompt({ sorteoId: sorteoIdCurrent, promptName: chipKey, ok: false, model: modelUsed, ms, data: errorData });
      return false;
    }
  }

  async function runAllPromptsSequential() {
    state.isAnalysisRunning = true; // Marcar inicio
    let allOk = true;
    for (const chipIndex of EXECUTION_ORDER) {
        const success = await callPromptOnChip(chipIndex);
        if (!success) {
            allOk = false;
            // Podrías decidir si continuar con los siguientes prompts o detenerte aquí
            // break; // Descomenta si quieres parar al primer error
        }
    }
    // renderSummary(); // El resumen ahora se muestra al final del ciclo completo
    state.isAnalysisRunning = false; // Marcar fin
    return allOk; // Devuelve si todos los prompts tuvieron éxito
  }

  async function retryStep(chipIndex) { /* ... (igual que antes) ... */
    if (state.isAnalysisRunning) return; // Evitar reintentos mientras corre el ciclo
    setStepState(chipIndex, 'idle');
    await callPromptOnChip(chipIndex);
    // renderSummary(); // El resumen ahora se muestra al final
    // No necesitamos llamar a afterPanelMounted aquí usualmente
  }

  async function ensureDraftFor(index){ /* ... (igual que antes) ... */
    if (index < 0 || index >= state.files.length) {
       throw new Error(`Índice de archivo inválido: ${index}`);
    }
    if (state.sorteoByIndex[index]) return state.sorteoByIndex[index]; // Ya existe

    const f = state.files[index];
    if (!f) throw new Error(`No hay archivo en el índice ${index}`);

    console.log(`Creando borrador para imagen ${index + 1}...`);
    const fd = new FormData();
    fd.append('image', f, f.name); // Asegurar que el nombre de archivo se envíe

    try {
        const res = await fetch(API.crearBorrador, { method: 'POST', body: fd, credentials: 'same-origin' });
        if (!res.ok) {
            const errorText = await res.text().catch(() => `HTTP ${res.status}`);
            throw new Error(`Error ${res.status} al crear borrador: ${errorText}`);
        }
        const json = await res.json();
        if (!json.ok || !json.sorteo_id) {
            throw new Error(json.error || 'Respuesta inválida al crear borrador');
        }

        state.sorteoByIndex[index] = json.sorteo_id;
        console.log(`Borrador creado ID: ${json.sorteo_id} para imagen ${index + 1}`);

        // Guardar URL de imagen si existe y actualizar preview
        if (json.url_abs) {
            state.imageUrlByIndex[index] = json.url_abs;
            if (state.currentIndex === index) { // Solo si es la imagen actual
                paintAnalysisImage(); // Actualiza la imagen en la UI
            }
        }
        // Exponer último ID globalmente (útil para el editor)
        window.V4 = window.V4 || {};
        window.V4.lastSorteoId = json.sorteo_id;

        return json.sorteo_id;
    } catch (e) {
        console.error("Fallo al crear borrador:", e);
        throw e; // Relanzar para que se maneje arriba
    }
  }

  // *** NUEVA FUNCIÓN para publicar ***
  async function publishSorteo(sorteoId) {
    if (!sorteoId) {
        console.warn("publishSorteo: ID de sorteo no válido.");
        return false;
    }
    console.log(`Intentando publicar sorteo ID: ${sorteoId}`);
    try {
      const res = await fetch(API.guardarSorteo, { // Reutilizamos guardarSorteo
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ sorteo_id: sorteoId, publish: true }) // Payload simple
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.ok) {
        console.error(`Error al publicar sorteo ${sorteoId}: ${res.status}`, json.error || await res.text().catch(()=>''));
        return false;
      }
      console.log(`Sorteo ID: ${sorteoId} publicado OK.`);
      return true;
    } catch (e) {
      console.error(`Error de red al publicar sorteo ${sorteoId}:`, e);
      return false;
    }
  }

  // *** NUEVA FUNCIÓN para mostrar el resumen final ***
  function showFinalSummary() {
    showView('ai-summary-view'); // Cambia a la vista de resumen

    const summaryContainer = $('#ai-summary'); // Usa el ID correcto de tu HTML
    if (!summaryContainer) {
        console.error("No se encontró el contenedor del resumen final (#ai-summary).");
        return;
    }

    // Calcular totales del colector de resultados
    let added = 0;
    let errors = 0;
    let duplicates = 0; // Podríamos añadir más categorías si las guardamos en state.resultsCollector

    state.resultsCollector.forEach(result => {
        if (result.allPromptsOk && result.published) {
            added++;
        } else {
            errors++; // Simplificado: cualquier cosa no añadida/publicada es error/descarte
        }
        // Aquí podrías verificar `result.promptsData` para contar duplicados, etc. si lo necesitas
    });

    const totalProcessed = state.resultsCollector.length;

    summaryContainer.innerHTML = `
        <h3 style="font-size: 1.5em; text-align: center; margin-bottom: 1em;">Resumen del Análisis Automático</h3>
        <ul style="list-style: none; padding: 0; font-size: 1.1em; line-height: 1.6;">
            <li>Imágenes Procesadas: <strong>${totalProcessed} / ${state.files.length}</strong></li>
            <li>✅ Sorteos Añadidos y Publicados: <strong>${added}</strong></li>
            <li>❌ Errores o Descartados: <strong>${errors}</strong></li>
            </ul>
        <p style="text-align: center; margin-top: 1.5em; font-size: 0.9em; opacity: 0.8;">
            Puedes cerrar esta ventana o volver a la vista inicial.
        </p>
    `;

    // Deshabilitar botones de control al finalizar
    disable($('#ai-start'));
    disable($('#ai-pause'));
    disable($('#ai-next'));
    // Habilitar el botón de cerrar resumen si existe (o usar el general del header)
    enable($('#ai-summary-close-btn'));
  }

  // --- Lógica del Countdown Modificada ---
  function startCountdown(totalMs = DEFAULT_COUNTDOWN_MS){
    clearCountdown();
    remainingMs = totalMs;
    setCountUI(1 - (remainingMs / totalMs), remainingMs); // Actualiza UI inicial

    countdownId = setInterval(async () => {
      if (state.isPaused || state.isAnalysisRunning) return; // Pausar si está pausado o analizando

      remainingMs -= 100;
      const pct = 1 - (remainingMs / totalMs);
      setCountUI(pct, remainingMs);

      if (remainingMs <= 0){
        clearCountdown();
        setCountUI(1, 0);

        if (state.mode === 'auto') {
          // --- Comprobar si hemos terminado ---
          if (state.currentIndex >= state.files.length - 1) {
             console.log("Modo automático: Fin de la cola.");
             state.isAnalysisRunning = false; // Asegurar que paramos
             showFinalSummary(); // Mostrar el resumen final
             // No llamamos a startCountdown de nuevo
          } else {
             // --- No es la última, pasar a la siguiente ---
             state.currentIndex++; // Avanzar índice ANTES de procesar
             console.log(`Modo automático: Pasando a imagen ${state.currentIndex + 1} de ${state.files.length}`);
             paintAnalysisImage(); // Mostrar la nueva imagen

             try {
                // 1. Asegurar/Crear el borrador para la NUEVA imagen
                await ensureDraftFor(state.currentIndex);
                // 2. Limpiar UI y ejecutar todos los prompts
                clearResultsUI();
                resetAllSteps();
                const allPromptsOk = await runAllPromptsSequential(); // Esperar a que terminen

                // 3. Recolectar resultado
                const currentSorteoId = state.sorteoByIndex[state.currentIndex];
                let published = false;
                if (currentSorteoId && allPromptsOk) { // Solo publica si todos los prompts fueron OK
                   published = await publishSorteo(currentSorteoId); // Publicar automáticamente
                }
                state.resultsCollector.push({
                    index: state.currentIndex,
                    sorteoId: currentSorteoId,
                    fileName: state.files[state.currentIndex]?.name || 'N/A',
                    allPromptsOk: allPromptsOk,
                    published: published,
                    promptsData: { ...RESULTS } // Copia de los resultados de esta imagen
                });

                // 4. Reiniciar countdown para la transición a la SIGUIENTE
                startCountdown(DEFAULT_COUNTDOWN_MS);

             } catch (e) {
                 // Error grave (ej: no se pudo crear borrador)
                 console.error(`Error crítico procesando imagen ${state.currentIndex + 1}:`, e);
                 alert(`Error procesando imagen ${state.currentIndex + 1}: ${e.message}. Deteniendo modo automático.`);
                 state.isAnalysisRunning = false; // Detener en caso de error grave
                 backToInitialView(); // Volver a la vista inicial
             }
          }
        }
      }
    }, 100);
  }

  // --- Resetear Estado UI (Botones, etc.) ---
  function resetUIState() {
      // Habilitar/deshabilitar botones según corresponda
      enable($('#ai-start')); // Siempre habilitar 'Iniciar' al resetear
      enable($('#ai-mode-manual'));
      enable($('#ai-mode-auto'));
      enable($('#ai-file-input')?.closest('label')); // Habilitar selector de archivos

      // Deshabilitar controles de pausa/siguiente si no hay análisis activo
      disable($('#ai-pause'));
      disable($('#ai-next'));

      // Resetear texto del botón de pausa
      const pauseBtn = $('#ai-pause');
      if (pauseBtn) pauseBtn.textContent = '⏸ Pausa';

      resetCountUI(); // Poner contador a 0s (o valor inicial)
      resetAllSteps(); // Limpiar estado visual de los prompts
  }

  // --- Lógica de Botones Principales ---
  function wireBasicUI() {
    // Abrir/Cerrar Fullscreen y Escape
    $('#menu-ia-v4')?.addEventListener('click', (e) => { e.preventDefault(); openFullscreen(); resetUIState(); state.files = []; state.currentIndex = -1; renderQueue(); }); // Resetear cola al abrir
    $$('#ai-fullscreen-view [data-ai-close], .fullscreen-ia-v4 [data-ai-close]').forEach(el => el.addEventListener('click', closeFullscreen));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeFullscreen(); });

    // Selección de Modo
    $('#ai-mode-manual')?.addEventListener('click', () => setMode('manual'));
    $('#ai-mode-auto')?.addEventListener('click',   () => setMode('auto'));

    // Carga de Archivos (Dropzone y Botón)
    const fileInput = $('#ai-file-input');
    const dropzone  = $('#ai-dropzone');
    fileInput?.addEventListener('change', (e) => addFiles(e.target.files));
    if (dropzone) { /* ... (listeners drag/drop igual que antes) ... */
        dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('is-over'); });
        dropzone.addEventListener('dragleave', ()  => dropzone.classList.remove('is-over'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault(); dropzone.classList.remove('is-over'); addFiles(e.dataTransfer.files);
        });
    }


    // Botones de Control: Iniciar, Pausa, Siguiente
    const startBtn = $('#ai-start');
    const pauseBtn = $('#ai-pause');
    const nextBtn  = $('#ai-next');

    startBtn?.addEventListener('click', async () => {
      if (state.isAnalysisRunning) return; // Evitar doble click
      if (!state.files.length) { alert("Añade imágenes primero."); return; }

      state.isAnalysisRunning = true; // Marcar como iniciado
      state.currentIndex = 0; // Empezar desde la primera imagen
      state.resultsCollector = []; // Limpiar resultados anteriores
      disable(startBtn); // Deshabilitar 'Iniciar' mientras corre
      disable($('#ai-mode-manual')); // Deshabilitar cambio de modo
      disable($('#ai-mode-auto'));
      disable($('#ai-file-input')?.closest('label')); // Deshabilitar añadir más archivos

      showView('interactive-analysis-container'); // Cambiar a vista de análisis
      paintAnalysisImage(); // Mostrar primera imagen
      enable(pauseBtn);
      enable(nextBtn); // Habilitar Pausa y Siguiente

      try {
          // 1. Crear borrador para la PRIMERA imagen
          await ensureDraftFor(state.currentIndex);
          // 2. Limpiar UI y ejecutar prompts para la PRIMERA imagen
          clearResultsUI();
          resetAllSteps();
          const allPromptsOk = await runAllPromptsSequential();

          // 3. Recolectar resultado de la PRIMERA imagen
          const currentSorteoId = state.sorteoByIndex[state.currentIndex];
          let published = false;
          if (currentSorteoId && allPromptsOk) {
              if (state.mode === 'auto') { // Solo publica en auto
                  published = await publishSorteo(currentSorteoId);
              } else {
                   // En modo manual, podríamos abrir el editor aquí
                   if (window.V4Edicion?.leer) await window.V4Edicion.leer(currentSorteoId);
                   if (window.V4Edicion?.show) window.V4Edicion.show();
              }
          }
          state.resultsCollector.push({
              index: state.currentIndex, sorteoId: currentSorteoId,
              fileName: state.files[state.currentIndex]?.name || 'N/A',
              allPromptsOk: allPromptsOk, published: published,
              promptsData: { ...RESULTS }
          });


          // 4. Iniciar countdown SOLO si estamos en modo automático
          if (state.mode === 'auto'){
            state.isPaused = false; pauseBtn.textContent = '⏸ Pausa';
            startCountdown(DEFAULT_COUNTDOWN_MS); // Inicia el ciclo automático
          } else {
            // Modo manual: Paramos aquí, no iniciamos countdown. Habilitamos controles.
            state.isAnalysisRunning = false; // Fin del análisis manual de esta imagen
            // Podríamos querer habilitar 'Iniciar' de nuevo si el usuario quiere re-analizar la misma? O mejor no.
            // enable(startBtn); // Opcional: ¿permitir re-analizar la misma imagen?
          }
      } catch (e) {
          console.error("Error al iniciar análisis:", e);
          alert("Error al iniciar análisis: " + e.message);
          state.isAnalysisRunning = false; // Asegurar reseteo del flag
          backToInitialView(); // Volver a inicio en caso de error grave al empezar
      }
    });

    pauseBtn?.addEventListener('click', () => { /* ... (lógica de pausa igual que antes) ... */
       if (state.mode !== 'auto') return; // Pausa solo relevante en modo auto

      // Si no hay countdown activo y el análisis no está corriendo (ej. después de error o fin), no hacer nada
      if (!countdownId && !state.isAnalysisRunning) return;

      if (!countdownId && state.isAnalysisRunning) {
          // Si el análisis está corriendo (ej. prompts) pero no hay countdown,
          // simplemente cambiamos el estado de pausa para que el próximo countdown no inicie.
          state.isPaused = !state.isPaused;
          pauseBtn.textContent = state.isPaused ? '▶ Reanudar' : '⏸ Pausa';
          console.log(`Pausa ${state.isPaused ? 'activada' : 'desactivada'} durante análisis.`);
          return;
      }

      // Si hay countdown activo (entre imágenes)
      if (countdownId) {
          state.isPaused = !state.isPaused;
          pauseBtn.textContent = state.isPaused ? '▶ Reanudar' : '⏸ Pausa';
          console.log(`Countdown ${state.isPaused ? 'pausado' : 'reanudado'}.`);
      }
    });

    nextBtn?.addEventListener('click', async () => { /* ... (lógica de siguiente igual que antes, pero con publish en auto) ... */
      if (state.isAnalysisRunning) return; // Evitar si ya está procesando
      if (state.currentIndex >= state.files.length - 1) {
          alert("Ya estás en la última imagen.");
          return; // No hacer nada si es la última
      }

      state.isAnalysisRunning = true; // Marcar inicio
      disable(nextBtn); disable(pauseBtn); // Deshabilitar mientras procesa

      state.currentIndex++;
      console.log(`Botón Siguiente: Pasando a imagen ${state.currentIndex + 1}`);
      paintAnalysisImage();

      try {
          // 1. Crear borrador
          await ensureDraftFor(state.currentIndex);
          // 2. Ejecutar prompts
          clearResultsUI(); resetAllSteps();
          const allPromptsOk = await runAllPromptsSequential();
          // 3. Recolectar y Publicar (si auto) / Abrir editor (si manual)
          const currentSorteoId = state.sorteoByIndex[state.currentIndex];
          let published = false;
          if (currentSorteoId && allPromptsOk) {
              if (state.mode === 'auto') {
                  published = await publishSorteo(currentSorteoId);
              } else {
                  if (window.V4Edicion?.leer) await window.V4Edicion.leer(currentSorteoId);
                  if (window.V4Edicion?.show) window.V4Edicion.show();
              }
          }
           state.resultsCollector.push({
              index: state.currentIndex, sorteoId: currentSorteoId,
              fileName: state.files[state.currentIndex]?.name || 'N/A',
              allPromptsOk: allPromptsOk, published: published,
              promptsData: { ...RESULTS }
          });


          // 4. Si es modo auto, reiniciar countdown
          if (state.mode === 'auto') {
              clearCountdown(); // Limpiar el anterior (si lo había)
              state.isPaused = false; pauseBtn.textContent = '⏸ Pausa';
              // Solo iniciar si NO es la última imagen
              if (state.currentIndex < state.files.length - 1) {
                  startCountdown(DEFAULT_COUNTDOWN_MS);
              } else {
                  // Si era la última, mostrar resumen
                  showFinalSummary();
              }
          }
      } catch (e) {
          console.error(`Error procesando siguiente imagen (${state.currentIndex + 1}):`, e);
          alert(`Error al procesar la imagen ${state.currentIndex + 1}: ${e.message}`);
          // Podríamos volver a la vista inicial o solo mostrar error y parar
          backToInitialView();
      } finally {
          state.isAnalysisRunning = false; // Marcar fin
          // Habilitar botones de nuevo (quizás condicionalmente si es la última imagen)
          enable(nextBtn); enable(pauseBtn);
      }
    });

    // Listeners para Reintentar prompts (igual que antes)
    const resultsWrap = $('#live-results-container');
    resultsWrap?.addEventListener('click', async (ev) => { /* ... (lógica reintentar igual) ... */
       const btn = ev.target.closest('[data-retry]');
        if (!btn || state.isAnalysisRunning) return; // No hacer nada si está ocupado
        const chipIndex = Number(btn.getAttribute('data-retry'));
        if (!Number.isInteger(chipIndex) || chipIndex < 0 || chipIndex >= CHIP_KEYS.length) return;

        state.isAnalysisRunning = true; // Bloquear otros clics
        disable(btn); // Deshabilitar botón temporalmente

        await retryStep(chipIndex); // Ejecutar reintento

        state.isAnalysisRunning = false; // Desbloquear
        enable(btn);

        // Si estamos en modo manual, podríamos querer abrir el editor después de reintentar
        if (state.mode === 'manual') {
            const currentSorteoId = state.sorteoByIndex[state.currentIndex];
            if (currentSorteoId && window.V4Edicion?.leer) {
                 await window.V4Edicion.leer(currentSorteoId);
                 if (window.V4Edicion?.show) window.V4Edicion.show();
            }
        }
    });

     // Listener para cerrar el resumen final
     const summaryCloseBtn = $('#ai-summary-close-btn');
     summaryCloseBtn?.addEventListener('click', () => {
         backToInitialView(); // Volver a la vista inicial al cerrar el resumen
     });
  }

  // --- Inicialización ---
  document.addEventListener('DOMContentLoaded', () => {
      wireBasicUI();
      // Asegurarse de que el editor flotante esté listo
      if (window.V4Edicion?.mount) window.V4Edicion.mount();
      // Opcional: Cargar prompts al inicio si se usan globalmente
      // if (window.PROMPTS?.loadAll) window.PROMPTS.loadAll();
  });

})();

// --- Patch Vinculación Editor (sin cambios) ---
/* ===== MISORTEOS · V4 — Patch de vinculación del editor (v2: rellena TODO) ===== */
(function(){ /* ... (el código del patch v2 que ya tienes) ... */
    'use strict';

  function pick(){
    for (const sel of arguments) {
      const el = document.querySelector(sel);
      if (el) return el;
    }
    return null;
  }
  function setValIfPresent(el, v){
    if (!el) return;
    // Permitir string vacío, pero no null/undefined
    if (v === null || v === undefined) {
      if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT') { el.value = ''; }
      else { el.textContent = ''; }
      return;
    }
    // Asignar valor
    if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT') {
      el.value = v;
      // Disparar eventos para frameworks reactivos si fuera necesario
      // el.dispatchEvent(new Event('input', {bubbles:true}));
      // el.dispatchEvent(new Event('change', {bubbles:true}));
    } else {
      el.textContent = v;
    }
  }
  function setChecked(el, on){
    if (!el) return;
    el.checked = !!on;
    // el.dispatchEvent(new Event('change', {bubbles:true}));
  }

  function ensureCategoriaOptions(selectEl){
    if (!selectEl) return;
    // Poblar solo si está vacío Y window.CATEGORY_INFO está disponible
    const categories = window.CATEGORY_INFO || {};
    const categoryKeys = Object.keys(categories).filter(k => k !== 'all');

    if (selectEl.options.length <= 1 && categoryKeys.length > 0) {
        selectEl.innerHTML = ''; // Limpiar ('Cargando...')
        selectEl.appendChild(el("option", { value: "" }, ["Selecciona categoría…"]));
        categoryKeys.forEach(k => {
            const name = categories[k]?.name || k;
            const emoji = categories[k]?.emoji ? categories[k].emoji + " " : "";
            selectEl.appendChild(el("option", { value: k }, [emoji + name]));
        });
        console.debug("[V4Edicion ensureCategoriaOptions] Dropdown poblado.");
    } else if (categoryKeys.length === 0) {
         console.warn("[V4Edicion ensureCategoriaOptions] window.CATEGORY_INFO no encontrado.");
         selectEl.innerHTML = ''; // Limpiar
         selectEl.appendChild(el("option", { value: "" }, ["Error: No hay categorías"]));
    }
  }

  window.V4Edicion = window.V4Edicion || {};

  window.V4Edicion.applyFromDB = function(s){
    if (!s || typeof s !== 'object') {
        console.warn("[V4Edicion applyFromDB] No hay datos válidos para aplicar.");
        return; // No rellenar si no hay datos
    }
    const editorPanel = document.getElementById('v4_edicion_panel');
    if (!editorPanel) {
        console.warn("[V4Edicion applyFromDB] El panel del editor (v4_edicion_panel) no está renderizado.");
        return; // No rellenar si el DOM no está listo
    }

    console.debug("[V4Edicion applyFromDB] Aplicando datos al formulario:", s);

    // Usa los IDs correctos identificados previamente
    const iPremio   = editorPanel.querySelector("#ed_premio_principal");
    const tCuentas  = editorPanel.querySelector("#ed_cuentas");
    const iValor    = editorPanel.querySelector("#ed_valor");
    const sCategoria= editorPanel.querySelector("#ed_categoria");
    const iFechaFin = editorPanel.querySelector("#ed_end_date");
    const iHoraFin  = editorPanel.querySelector("#ed_end_time");
    const selMent   = editorPanel.querySelector("#ed_menciones");
    const selShare  = editorPanel.querySelector("#ed_compartir");

    // Rellenar campos simples
    setValIfPresent(iPremio, s.titulo || '');
    setValIfPresent(tCuentas, s.cuentas || ''); // Viene como string separado por comas
    if (typeof s.valor === 'number' && s.valor !== null) {
        setValIfPresent(iValor, s.valor.toFixed(2));
    } else {
        setValIfPresent(iValor, ''); // Limpiar si no es número válido
    }
    setValIfPresent(iFechaFin, s.end_date_ui || ''); // Usar la fecha formateada dd/mm/aaaa
    setValIfPresent(iHoraFin, s.end_time_ui || ''); // Usar la hora formateada hh:mm

    // Categoría - Poblado + Selección robusta
    if (sCategoria) {
        ensureCategoriaOptions(sCategoria); // Asegura que las opciones estén creadas
        const categoryValue = s.categoria || '';
        sCategoria.value = categoryValue;
        // Verificación final
        if (sCategoria.value !== categoryValue && categoryValue !== '') {
            console.warn(`[V4Edicion applyFromDB] Categoría "${categoryValue}" no se pudo seleccionar. Reseteando.`);
            sCategoria.value = '';
        } else if (categoryValue === '') {
             sCategoria.value = '';
        }
         console.debug(`[V4Edicion applyFromDB] Categoría seleccionada: ${sCategoria.value}`);
    } else {
        console.warn("[V4Edicion applyFromDB] No se encontró el <select> de categoría (ed_categoria).");
    }

    // Menciones
    if (selMent) {
        const menciones = s.mentions_required ?? 0;
        selMent.value = (menciones >= 5) ? "5" : String(menciones);
    }

    // Compartir
    if (selShare) {
        const shareValue = String(s.share_in_stories || 'desconocido').toLowerCase();
        selShare.value = ['si', 'no', 'opcional', 'desconocido'].includes(shareValue) ? shareValue : 'desconocido';
    }

    console.debug("[V4Edicion applyFromDB] Rellenado completado.");
  };

  // La función leer ya llama a _renderContent que a su vez llama a applyFromDB
  // Ya no necesitamos llamar applyFromDB explícitamente desde fuera
  // window.V4Edicion.leer = async function(sorteoId){ /* ... */ }; // (Sin cambios en leer)

})();