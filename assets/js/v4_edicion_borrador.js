/* assets/js/v4_edicion_borrador.js
   Ventana flotante dentro del fullscreen V4:
   - Usa el catálogo de categorías del INDEX (window.CATEGORY_INFO) tal cual.
   - Muestra: Premio, Cuentas, Valor (sin moneda), Categoría (desplegable INDEX),
     Fecha fin (date), Hora fin (time), Menciones, Compartir.
   - Guarda TODOS los bloques en BD, preservando lo no editado, via v4_edicion_guardar.js.
   - CORREGIDO v1.3: Descomentado dispatchEvent('v4PanelRendered') para sincronizar botones.
*/
(function () {
  // =========================================================
  // Estado
  // =========================================================
  const STATE = {
    sorteoId: null,
    data: null, // Datos leídos desde sorteo_leer.php
    mounted: false,
    visible: false,
    container: null,
    content: null,
    dock: null,
    lastAutoLoaded: null,
    dragging: null,
    dragOffset: { x: 0, y: 0 },
    isRendered: false, // Flag para saber si el contenido del editor está pintado
  };

  // =========================================================
  // Utils
  // =========================================================
  const el = (t, a = {}, c = []) => {
    const n = document.createElement(t);
    for (const [k, v] of Object.entries(a)) {
      if (k === "class") n.className = v;
      else if (k === "style") n.setAttribute("style", v);
      else if (k === "dataset" && v && typeof v === "object") {
        Object.entries(v).forEach(([dk, dv]) => (n.dataset[dk] = dv));
      } else if (k === 'htmlFor') n.setAttribute('for', v); // Para <label>
      else if (k in n) n[k] = v;
      else n.setAttribute(k, v);
    }
    (Array.isArray(c) ? c : [c]).forEach((x) =>
      x == null ? null : n.appendChild(typeof x === "string" ? document.createTextNode(x) : x)
    );
    return n;
  };

  const parseMaybeJSON = (s) => {
    if (s == null) return null;
    if (typeof s === "object") return s; // Ya es objeto/array
    try { return JSON.parse(s); }
    catch { return s; } // Devuelve string si no es JSON válido
  };

  const isNum = (v) => v !== null && v !== undefined && v !== "" && !Number.isNaN(Number(v));

  function isOverlayOpen() {
    const nodes = document.querySelectorAll(
      '#ai-fullscreen-view, .fullscreen-ia-v4, #ia_v4_fullscreen, .ia-v4-overlay'
    );
    for (const n of nodes) {
      if (!n || typeof n.matches !== 'function') continue; // Asegurarse que es un Elemento
      const cs = getComputedStyle(n);
      const r = n.getBoundingClientRect();
      if (
        !n.classList.contains("hidden") &&
        n.getAttribute("aria-hidden") !== "true" &&
        cs.display !== "none" &&
        cs.visibility !== "hidden" &&
        Number(cs.opacity) !== 0 &&
        r.width > 0 &&
        r.height > 0
      ) return true;
    }
    return false;
  }

  // =========================================================
  // Dock (Botón Minimizado)
  // =========================================================
  function ensureDock() {
    if (STATE.dock && document.body.contains(STATE.dock)) {
      STATE.dock.style.display = isOverlayOpen() ? "flex" : "none";
      return STATE.dock;
    }
    const dock = el( "button", { id: "v4_editor_dock", style: "position:fixed;right:18px;bottom:18px;z-index:2147483647;display:none;align-items:center;gap:8px;padding:10px 14px;border-radius:999px;border:1px solid #334155;background:#0b1220;color:#e5e7eb;cursor:pointer;box-shadow:0 8px 30px rgba(0,0,0,.35);", }, ["📝 Editor borrador"] );
    dock.addEventListener("click", () => show());
    document.body.appendChild(dock);
    STATE.dock = dock;
    STATE.dock.style.display = isOverlayOpen() ? "flex" : "none";
    return dock;
  }
  function showDock() { ensureDock(); STATE.dock && (STATE.dock.style.display = isOverlayOpen() ? "flex" : "none"); }
  function hideDock() { STATE.dock && (STATE.dock.style.display = "none"); }

  // =========================================================
  // Ventana flotante del Editor
  // =========================================================
  function mount() {
    if (STATE.mounted) return STATE.container;

    // CSS (solo una vez)
    if (!document.getElementById("v4_float_css")) {
      const style = el("style", { id: "v4_float_css" }, `
        #v4_float_editor{ position:fixed; right:22px; bottom:90px; width:560px; height:70vh; max-width:96vw; max-height:86vh; background:#0b0f14; color:#e5e7eb; border:2px solid #334155; border-radius:14px; box-shadow:0 20px 80px rgba(0,0,0,.6); display:none; z-index:2147483647; overflow:hidden; }
        #v4_float_editor .v4fe-header{ display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 12px; background:#0e1726; border-bottom:1px solid #1f2937; cursor:move; user-select:none; }
        #v4_float_editor .v4fe-title{ font-weight:700; font-size:14px; }
        #v4_float_editor .v4fe-actions{ display:flex; gap:8px; }
        #v4_float_editor .v4fe-btn{ background:#111827; color:#e5e7eb; border:1px solid #374151; border-radius:8px; padding:6px 10px; cursor:pointer; font-size:12px; }
        #v4_float_editor .v4fe-btn:hover{ filter:brightness(1.1); }
        #v4_float_editor .v4fe-content{ height:calc(100% - 48px); overflow:auto; padding:12px; }
        #v4_float_editor .v4fe-resize{ position:absolute; width:14px; height:14px; right:2px; bottom:2px; cursor:nwse-resize; background:linear-gradient(135deg, transparent 50%, #334155 0) bottom right / 100% 100% no-repeat; opacity:.7; }
        #v4_edicion_panel .block{ padding:10px; border:1px solid rgba(255,255,255,.08); border-radius:10px; background:#0b0f15; margin-bottom: 10px; }
        #v4_edicion_panel label{ font-size:12px; opacity:.8; margin-bottom: 4px; display: block; }
        #v4_edicion_panel input, #v4_edicion_panel select, #v4_edicion_panel textarea{ background:#0a0d12; color:#e5e7eb; border:1px solid #1f2937; border-radius:8px; padding:6px; width:100%; font-size: 13px; }
        #v4_edicion_panel .row{ display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        #v4_edicion_panel .checkbox-label { display: flex; align-items: center; gap: 8px; margin-top: 6px; }
        #v4_edicion_panel .checkbox-label input { width: auto; }
        #v4_edicion_panel .checkbox-label span { font-size: 13px; opacity: 1; margin-bottom: 0; }
        #v4_edicion_panel #ed_menciones_n { margin-top: 6px; }
        /* Estilos para el footer añadido por v4_edicion_guardar.js */
        #v4_edicion_footer { margin-top:10px; display:flex; gap:8px; flex-wrap:wrap; padding: 10px; border-top: 1px solid rgba(255,255,255,.08);}
        #v4_edicion_footer button { background:#1e3a8a; color:#e5e7eb; border:none; border-radius:8px; padding:8px 12px; cursor:pointer; font-size: 13px; }
        #v4_edicion_footer button#btn-publicar { background:#14532d; }
        #v4_edicion_footer button:hover { filter: brightness(1.1); }
      `);
      document.head.appendChild(style);
    }

    const win = el("div", { id: "v4_float_editor" });
    const head = el("div", { class: "v4fe-header" }, [
      el("div", { class: "v4fe-title" }, ["Edición de borrador — snapshot IA"]),
      el("div", { class: "v4fe-actions" }, [
        el("button", { class: "v4fe-btn", id: "v4_edicion_refrescar" }, ["🔄 Actualizar"]),
        el("button", { class: "v4fe-btn", id: "v4fe-min" }, ["🔽 Minimizar"]),
        el("button", { class: "v4fe-btn", id: "v4fe-hide" }, ["✕ Cerrar"]),
      ]),
    ]);
    const body = el("div", { class: "v4fe-content" });
    const grip = el("div", { class: "v4fe-resize" });

    win.appendChild(head);
    win.appendChild(body);
    win.appendChild(grip);
    document.body.appendChild(win);

    STATE.container = win;
    STATE.content = body;
    STATE.mounted = true;

    // --- Event Listeners Drag, Resize, Header Buttons ---
    let isDragging = false, dragStartX, dragStartY, initialLeft, initialTop;
    head.addEventListener("mousedown", (e) => { isDragging = true; const rect = win.getBoundingClientRect(); dragStartX = e.clientX; dragStartY = e.clientY; initialLeft = rect.left; initialTop = rect.top; win.style.cursor = 'grabbing'; e.preventDefault(); });
    document.addEventListener("mousemove", (e) => { if (!isDragging) return; const dx = e.clientX - dragStartX; const dy = e.clientY - dragStartY; win.style.left = `${initialLeft + dx}px`; win.style.top = `${initialTop + dy}px`; win.style.right = "auto"; win.style.bottom = "auto"; });
    document.addEventListener("mouseup", () => { if (isDragging) { isDragging = false; win.style.cursor = 'move'; } });
    let isResizing = false, resizeStartX, resizeStartY, initialWidth, initialHeight;
    grip.addEventListener("mousedown", (e) => { isResizing = true; const rect = win.getBoundingClientRect(); resizeStartX = e.clientX; resizeStartY = e.clientY; initialWidth = rect.width; initialHeight = rect.height; win.style.cursor = 'nwse-resize'; e.preventDefault(); });
    document.addEventListener("mousemove", (e) => { if (!isResizing) return; const dx = e.clientX - resizeStartX; const dy = e.clientY - resizeStartY; win.style.width = Math.max(340, initialWidth + dx) + "px"; win.style.height = Math.max(300, initialHeight + dy) + "px"; });
    document.addEventListener("mouseup", () => { if (isResizing) { isResizing = false; win.style.cursor = 'default'; } });
    win.querySelector("#v4_edicion_refrescar").addEventListener("click", () => { if (!STATE.sorteoId && window.V4?.lastSorteoId) STATE.sorteoId = window.V4.lastSorteoId; if (!STATE.sorteoId) return alert("No hay sorteo_id cargado."); leer(STATE.sorteoId); });
    win.querySelector("#v4fe-min").addEventListener("click", () => { hide(); showDock(); });
    win.querySelector("#v4fe-hide").addEventListener("click", () => { hide(); showDock(); });

    ensureDock();
    return win;
  }

  function show() {
    if (!STATE.mounted) mount();
    if (!isOverlayOpen()) { ensureDock(); hide(); return; }
    STATE.container.style.display = "block";
    STATE.visible = true;
    hideDock();
    if (!STATE.isRendered && STATE.data) { _renderContent(); }
  }

  function hide() {
    if (!STATE.mounted) return;
    STATE.container.style.display = "none";
    STATE.visible = false;
    showDock();
  }

  // =========================================================
  // Renderizado del Contenido del Editor
  // =========================================================
  function _renderContent() {
    if (!STATE.mounted) mount();
    const box = STATE.content;
    STATE.isRendered = false;

    if (!STATE.data?.sorteo) {
      box.innerHTML = '<div style="opacity:.66;font-size:13px;">Sin datos. Pulsa “Actualizar” o espera el análisis.</div>';
      return;
    }

    const sorteoData = STATE.data.sorteo;

    const premioInput = el("input", { id: "ed_premio_principal", type: "text", placeholder: "Premio principal"});
    const cuentasInput = el("textarea", { id: "ed_cuentas", placeholder: "@cuentaA, @cuentaB", rows: 2 });
    const valorInput = el("input", { id: "ed_valor", type: "number", step: "0.01", min: "0", placeholder: "Valor (ej: 49.99)" });
    const catSel = el("select", { id: "ed_categoria" }, [el("option", { value: "" }, ["Cargando categorías…"])]);
    const end_date = el("input", { id: "ed_end_date", type: "text", placeholder: "dd/mm/aaaa"});
    const end_time = el("input", { id: "ed_end_time", type: "text", placeholder: "hh:mm" });
    const mencSel = el("select", { id: "ed_menciones" }, [
        el("option", { value: "0" }, ["No exige"]), el("option", { value: "1" }, ["1 mención"]),
        el("option", { value: "2" }, ["2 menciones"]), el("option", { value: "3" }, ["3 menciones"]),
        el("option", { value: "4" }, ["4 menciones"]), el("option", { value: "5" }, ["5+ menciones"]),
    ]);
    const compartirSel = el("select", { id: "ed_compartir" }, [
        el("option", { value: "desconocido" }, ["Desconocido"]), el("option", { value: "si" }, ["Sí, obligatorio"]),
        el("option", { value: "no" }, ["No requiere"]), el("option", { value: "opcional" }, ["Opcional"]),
    ]);

    const block = (title, content) => el("div", { class: "block" }, [el("label", {}, [title]), content]);
    const grid2 = (a, b) => el("div", { class: "row" }, [a, b]);

    const layout = el("div", { id: "v4_edicion_panel" }, [ // Este es el contenedor principal del form
      block("Premio", premioInput),
      block("Cuentas (separadas por coma)", cuentasInput),
      grid2( block("Valor (€)", valorInput), block("Categoría", catSel) ),
      grid2( block("Fecha fin (dd/mm/aaaa)", end_date), block("Hora fin (hh:mm)", end_time) ),
      grid2( block("Menciones Requeridas", mencSel), block("Compartir en Stories", compartirSel) ),
      // Placeholder DIV para los botones que añadirá v4_edicion_guardar.js
      el("div", { id: "v4_edicion_footer_placeholder" })
    ]);

    box.innerHTML = "";
    box.appendChild(layout);
    STATE.isRendered = true;
    applyFromDB(sorteoData);

    // *** ¡AQUÍ! Disparamos el evento DESPUÉS de renderizar ***
    console.debug("[V4Edicion _renderContent] Disparando evento v4PanelRendered");
    document.dispatchEvent(new CustomEvent('v4PanelRendered'));
  }

  // =========================================================
  // Rellenar Campos (applyFromDB) - (Sin cambios respecto a v1.2)
  // =========================================================
  function applyFromDB(s) {
    if (!STATE.isRendered || !s || typeof s !== 'object') {
        console.warn("[V4Edicion applyFromDB] No renderizado o sin datos válidos.");
        return;
    }
    console.debug("[V4Edicion applyFromDB] Aplicando datos:", s);

    const iPremio   = document.getElementById("ed_premio_principal");
    const tCuentas  = document.getElementById("ed_cuentas");
    const iValor    = document.getElementById("ed_valor");
    const sCategoria= document.getElementById("ed_categoria");
    const iFechaFin = document.getElementById("ed_end_date");
    const iHoraFin  = document.getElementById("ed_end_time");
    const selMent   = document.getElementById("ed_menciones");
    const selShare  = document.getElementById("ed_compartir");

    if (iPremio) iPremio.value = s.titulo || '';
    if (tCuentas) tCuentas.value = s.cuentas || '';
    if (iValor && typeof s.valor === 'number' && s.valor !== null) { iValor.value = s.valor.toFixed(2); }
    else if (iValor) { iValor.value = ''; }
    if (iFechaFin) iFechaFin.value = s.end_date_ui || '';
    if (iHoraFin) iHoraFin.value = s.end_time_ui || '';

    if (sCategoria) {
        const categories = window.CATEGORY_INFO || {};
        const categoryKeys = Object.keys(categories).filter(k => k !== 'all');
        if (sCategoria.options.length <= 1 && categoryKeys.length > 0) {
            sCategoria.innerHTML = '';
            sCategoria.appendChild(el("option", { value: "" }, ["Selecciona categoría…"]));
            categoryKeys.forEach(k => {
                const name = categories[k]?.name || k;
                const emoji = categories[k]?.emoji ? categories[k].emoji + " " : "";
                sCategoria.appendChild(el("option", { value: k }, [emoji + name]));
            });
            console.debug("[V4Edicion applyFromDB] Dropdown de categorías poblado.");
        } else if (categoryKeys.length === 0) {
            console.warn("[V4Edicion applyFromDB] window.CATEGORY_INFO no encontrado.");
            sCategoria.innerHTML = '';
            sCategoria.appendChild(el("option", { value: "" }, ["Error: No hay categorías"]));
        }
        const categoryValue = s.categoria || '';
        sCategoria.value = categoryValue;
        if (sCategoria.value !== categoryValue && categoryValue !== '') {
            console.warn(`[V4Edicion applyFromDB] Categoría "${categoryValue}" no se pudo seleccionar. Reseteando.`);
            sCategoria.value = '';
        } else if (categoryValue === '') { sCategoria.value = ''; }
         console.debug(`[V4Edicion applyFromDB] Categoría seleccionada: ${sCategoria.value}`);
    } else {
        console.warn("[V4Edicion applyFromDB] No se encontró <select> de categoría.");
    }

    if (selMent) {
        const menciones = s.mentions_required ?? 0;
        selMent.value = (menciones >= 5) ? "5" : String(menciones);
    }
    if (selShare) {
        const shareValue = String(s.share_in_stories || 'desconocido').toLowerCase();
        selShare.value = ['si', 'no', 'opcional', 'desconocido'].includes(shareValue) ? shareValue : 'desconocido';
    }
    console.debug("[V4Edicion applyFromDB] Rellenado completado.");
  }

  // =========================================================
  // Cargar sorteo desde API
  // =========================================================
  async function leer(id) {
    try {
      if (!id) throw new Error("ID de sorteo no válido.");
      STATE.sorteoId = id;
      console.debug(`[V4Edicion leer] Iniciando lectura para sorteo ID: ${id}`);
      if (STATE.content) STATE.content.innerHTML = '<div style="padding:20px; text-align:center; opacity:0.7;">Cargando datos...</div>';

      const res = await fetch(`/api/sorteo_leer.php?id=${encodeURIComponent(id)}`, { cache: "no-store", credentials: 'same-origin' });
      if (!res.ok) throw new Error(`HTTP ${res.status} al leer sorteo`);
      const json = await res.json();
      if (!json.ok) throw new Error(json.error || "Error en API sorteo_leer");

      STATE.data = json;
      console.debug("[V4Edicion leer] Datos recibidos:", STATE.data);

      if (!STATE.mounted) mount();
      _renderContent(); // Renderiza y aplica datos
      show();

      return { ok: true, sorteo: json.sorteo };

    } catch (e) {
      console.error("[V4Edicion leer] Error:", e);
      alert("No se pudo leer el sorteo: " + e.message);
      STATE.data = null;
      STATE.isRendered = false;
      if(STATE.content) STATE.content.innerHTML = `<div style="padding:20px; color:red;">Error: ${e.message}</div>`;
      return { ok: false, error: e.message };
    }
  }

  // =========================================================
  // Exposición pública
  // =========================================================
  window.V4Edicion = {
    ensureDock,
    mount,
    leer,
    show,
    hide,
  };

})();