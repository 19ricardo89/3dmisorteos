<?php
// assets/modulo_ia_v4/menu_ia_v4.php
// Script para abrir/cerrar el panel “Probar nueva IA v4” desde el menú.
?>
<script>
(() => {
  'use strict';

  const OPEN_SELECTORS  = ['#menu-ia-v4', '.js-open-ia-v4', '[data-open="ia-v4"]'];
  const CLOSE_SELECTORS = ['#close-ia-v4', '.js-close-ia-v4', '[data-close="ia-v4"]'];
  const PANEL_ID = 'panel-ia-v4';

  const $  = (s, r=document) => r.querySelector(s);
  const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));

  // Si no existe el panel porque no se incluyó el HTML, crea un placeholder mínimo
  function ensurePanel() {
    let panel = document.getElementById(PANEL_ID);
    if (!panel) {
      panel = document.createElement('div');
      panel.id = PANEL_ID;
      panel.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,.8);display:none;z-index:9999;';
      panel.innerHTML = `
        <div style="max-width:960px;margin:5vh auto;background:#0b0f19;border:1px solid #334155;border-radius:14px;padding:18px;box-shadow:0 10px 40px rgba(0,0,0,.5)">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <h2 style="margin:0;font:600 16px/1.2 system-ui,Segoe UI,Arial;color:#e5e7eb">Probar nueva IA v4</h2>
            <button id="close-ia-v4" class="js-close-ia-v4" style="border:1px solid #475569;border-radius:8px;background:#111827;color:#e5e7eb;padding:6px 10px;cursor:pointer">Cerrar</button>
          </div>
          <div style="margin-top:12px;color:#cbd5e1;font:13px/1.5 system-ui">
            <p>Placeholder del panel (no se encontró assets/modulo_ia_v4/panel_ia_v4.php). Puedes incluirlo para personalizar.</p>
            <div id="live-results-container" class="rounded-xl p-4" style="border:1px dashed #475569;background:#0f172a;color:#e5e7eb;white-space:pre-wrap;font:12px/1.5 ui-monospace, SFMono-Regular, Menlo, monospace"></div>
          </div>
        </div>
      `;
      document.body.appendChild(panel);
    }
    return panel;
  }

  function openPanel() {
    const panel = ensurePanel();
    panel.style.display = 'block';
    document.body.style.overflow = 'hidden';
  }

  function closePanel() {
    const panel = document.getElementById(PANEL_ID);
    if (panel) panel.style.display = 'none';
    document.body.style.overflow = '';
  }

  function bindOpeners() {
    let bound = false;
    for (const sel of OPEN_SELECTORS) {
      $$(sel).forEach(el => {
        if (el.__ia_bound_open) return;
        el.__ia_bound_open = true;
        el.addEventListener('click', (ev) => {
          if (ev) ev.preventDefault(); // evita navegaciones de <a href="#">
          openPanel();
        });
        bound = true;
      });
    }
    return bound;
  }

  function bindClosers() {
    let bound = false;
    for (const sel of CLOSE_SELECTORS) {
      $$(sel).forEach(el => {
        if (el.__ia_bound_close) return;
        el.__ia_bound_close = true;
        el.addEventListener('click', (ev) => {
          if (ev) ev.preventDefault();
          closePanel();
        });
        bound = true;
      });
    }
    return bound;
  }

  function bindBackdropClose() {
    const panel = ensurePanel();
    panel.addEventListener('click', (e) => {
      if (e.target === panel) closePanel();
    });
  }

  // Observa el DOM por si el menú/panel se inyecta tarde
  const obs = new MutationObserver(() => {
    bindOpeners();
    bindClosers();
  });

  document.addEventListener('DOMContentLoaded', () => {
    ensurePanel();
    bindBackdropClose();
    bindOpeners();
    bindClosers();
    obs.observe(document.body, { childList: true, subtree: true });
  });

  // Exponer por si quieres abrir/cerrar desde otros includes
  window.openIaV4Panel = openPanel;
  window.closeIaV4Panel = closePanel;
})();
</script>
