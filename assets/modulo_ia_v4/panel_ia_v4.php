<?php
// assets/modulo_ia_v4/panel_ia_v4.php
// Panel modal para “Probar nueva IA v4”.
?>
<div id="panel-ia-v4" style="position:fixed;inset:0;display:none;z-index:9999;background:rgba(15,23,42,.8)">
  <div style="max-width:960px;margin:5vh auto;background:#0b0f19;border:1px solid #334155;border-radius:14px;padding:18px;box-shadow:0 10px 40px rgba(0,0,0,.5)">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
      <h2 style="margin:0;font:600 16px/1.2 system-ui,Segoe UI,Arial;color:#e5e7eb">Probar nueva IA v4</h2>
      <button id="close-ia-v4" class="js-close-ia-v4" style="border:1px solid #475569;border-radius:8px;background:#111827;color:#e5e7eb;padding:6px 10px;cursor:pointer">Cerrar</button>
    </div>

    <div style="margin-top:12px;color:#cbd5e1;font:13px/1.5 system-ui">
      <p style="margin:0 0 8px">
        Este es el contenedor del módulo IA v4. Aquí podrás insertar tu formulario y resultados.
      </p>

      <!-- Contenedor donde analizador_ia.js pinta resultados -->
      <div id="live-results-container" class="rounded-xl p-4"
           style="border:1px dashed #475569;background:#0f172a;color:#e5e7eb;white-space:pre-wrap;font:12px/1.5 ui-monospace, SFMono-Regular, Menlo, monospace"></div>

      <!-- Si quieres colocar aquí el input de imagen y botón, añade tus elementos -->
      <!-- Ejemplo minimal: 
      <div style="margin-top:12px;display:flex;gap:8px;align-items:center">
        <input id="ai-image-upload" type="file" accept="image/*" />
        <button type="button" onclick="startAnalysis()"
                style="border:1px solid #2563eb;border-radius:8px;background:#1e3a8a;color:#e5e7eb;padding:8px 12px;cursor:pointer">
          Empezar análisis
        </button>
      </div>
      -->
    </div>
  </div>
</div>
