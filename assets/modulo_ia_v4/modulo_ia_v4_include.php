<section id="ai-fullscreen-view" class="ai-fullscreen-view hidden" aria-hidden="true">
  <div class="ai-overlay" data-ai-close></div>

  <div class="ai-shell" role="dialog" aria-modal="true" aria-labelledby="ai-title">
    <header class="ai-header">
      <h2 id="ai-title" class="ai-title">Análisis con IA — V4 (beta)</h2>
      <button class="ai-iconbtn" title="Cerrar" aria-label="Cerrar" data-ai-close>✕</button>
    </header>

    <nav class="ai-topbar">
      <button id="ai-mode-manual"   class="ai-tab ai-tab--active" type="button">Manual</button>
      <button id="ai-mode-auto"     class="ai-tab"                type="button">Automático</button>

      <div class="ai-spacer"></div>

      <label class="ai-filebtn">
        <input id="ai-file-input" type="file" accept="image/*" multiple hidden>
        <span>Elegir imágenes</span>
      </label>
      <button id="ai-start"  class="ai-cta" type="button" disabled>Iniciar</button>
      <button id="ai-pause"  class="ai-ghost" type="button" disabled>⏸ Pausa</button>
      <button id="ai-next"   class="ai-ghost" type="button" disabled>⏭ Siguiente</button>
    </nav>

    <main class="ai-main">
      <!-- Vista inicial -->
      <section id="ai-initial-view" class="ai-view">
        <div class="ai-dropzone" id="ai-dropzone">
          <p>Arrastra aquí tus imágenes o usa “Elegir imágenes”.</p>
        </div>
        <div id="ai-queue" class="ai-queue"></div>
      </section>

      <!-- Vista análisis -->
      <section id="interactive-analysis-container" class="ai-view hidden">
        <div class="ai-columns">
          <div class="ai-left">
            <div class="ai-imagebox">
              <img id="analysis-image-preview" alt="Vista previa">
            </div>

            <!-- Progreso 6 prompts -->
            <div id="progress-6prompts" class="ai-steps">
              <div class="ai-step" data-step="1">Cuentas</div>
              <div class="ai-step" data-step="2">Fechas</div>
              <div class="ai-step" data-step="3">Requisitos</div>
              <div class="ai-step" data-step="4">Premios</div>
              <div class="ai-step" data-step="5">Tasador</div>
              <div class="ai-step" data-step="6">Extractor</div>
            </div>

            <!-- Countdown auto -->
            <div id="countdown-5s" class="ai-countdown" aria-live="polite">
              <div class="ai-countbar"><span style="width:0%"></span></div>
              <div class="ai-countnum">5.0s</div>
            </div>
          </div>

          <div class="ai-right">
            <div id="live-results-container" class="ai-results"></div>
          </div>
        </div>
      </section>

      <!-- Vista resumen -->
      <section id="ai-summary-view" class="ai-view hidden">
        <div id="ai-summary" class="ai-summary">Sin resultados todavía.</div>
        <div class="ai-actions">
          <button id="ai-save-draft" class="ai-cta" type="button" disabled>Guardar borrador</button>
        </div>
      </section>
    </main>
  </div>
</section>
