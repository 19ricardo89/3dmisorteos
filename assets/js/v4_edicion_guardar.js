/* assets/js/v4_edicion_guardar.js
   Botón "Guardar borrador" y "Publicar" para V4.
   - CORREGIDO v1.1: Escucha evento 'v4PanelRendered' y apunta a placeholder.
*/
(function(){
  let buttonsAdded = false; // Flag para evitar añadir botones múltiples veces

  function addButton(){
    // Buscamos el placeholder específico dentro del panel renderizado
    const placeholder = document.getElementById('v4_edicion_footer_placeholder');
    if (!placeholder || buttonsAdded) return; // Si no existe o ya añadimos, salir

    const footer = el('div', { id: 'v4_edicion_footer' }); // Usamos 'el' helper si está disponible

    const btnSave = el('button', { id: 'btn-guardar-borrador', type: 'button' }, ['💾 Guardar borrador']);
    const btnPublish = el('button', { id: 'btn-publicar', type: 'button' }, ['🚀 Publicar']);

    footer.appendChild(btnSave);
    footer.appendChild(btnPublish);

    // Reemplazamos el placeholder con el footer real
    placeholder.parentNode.replaceChild(footer, placeholder);
    buttonsAdded = true; // Marcamos que los botones ya están
    console.debug("[v4_edicion_guardar] Botones Guardar/Publicar añadidos.");

    // Añadimos listeners a los nuevos botones
    btnSave.addEventListener('click', () => doSave(false));
    btnPublish.addEventListener('click', () => doSave(true));
  }

  // Helper 'el' (copiado de v4_edicion_borrador para asegurar disponibilidad)
  const el = (t, a = {}, c = []) => {
    const n = document.createElement(t);
    Object.entries(a).forEach(([k,v]) => n[k]=v);
    (Array.isArray(c)?c:[c]).forEach(x=>x!=null&&n.appendChild(typeof x==='string'?document.createTextNode(x):x));
    return n;
  };

  async function doSave(publish){
    try{
      let sid = (window.V4?.lastSorteoId) || null; // Usar el ID guardado globalmente por el orquestador
      // Intentar obtener el ID desde el estado del editor si V4.lastSorteoId falla
      if (!sid && window.V4Edicion?.STATE?.sorteoId) {
          sid = window.V4Edicion.STATE.sorteoId;
      }

      if (!sid) {
        // Como último recurso, preguntar al usuario (aunque no debería ser necesario)
        const v = prompt('ID del sorteo a guardar:');
        if (!v) return;
        sid = parseInt(v, 10) || 0;
      }
      if (!sid) {
          alert("Error: No se pudo determinar el ID del sorteo a guardar.");
          return;
      }

      console.debug(`[v4_edicion_guardar doSave] Guardando sorteo ID: ${sid}, Publicar: ${publish}`);

      // --- Recolectar datos del formulario ---
      // Usamos una función similar a la de v4_edicion_borrador, pero adaptada
      const getUIValuesForSave = () => {
          const v = (id) => document.getElementById(id);
          const premioPrincipal = v("ed_premio_principal")?.value.trim() || null;
          const cuentasRaw = (v("ed_cuentas")?.value || "").split(/[\n,]+/).map(s=>s.trim()).filter(Boolean).map(x => x.startsWith('@') ? x : '@' + x);
          const valor = v("ed_valor")?.value || null;
          const categoriaKey = v("ed_categoria")?.value.trim() || null;
          const end_date_ui = v("ed_end_date")?.value.trim() || null; // dd/mm/aaaa
          const end_time_ui = v("ed_end_time")?.value.trim() || null; // hh:mm

          // Convertir dd/mm/aaaa a YYYY-MM-DD
          let end_date_iso = null;
          if (end_date_ui && /^\d{2}\/\d{2}\/\d{4}$/.test(end_date_ui)) {
              const parts = end_date_ui.split('/');
              end_date_iso = `${parts[2]}-${parts[1]}-${parts[0]}`;
          }

          // Convertir hh:mm a hh:mm:ss (o null)
          let end_time_hms = null;
          if (end_time_ui && /^\d{2}:\d{2}$/.test(end_time_ui)) {
              end_time_hms = end_time_ui + ':00';
          }

          const mencionesSel = v("ed_menciones")?.value || "0";
          const menciones = (mencionesSel === "5") ? 5 : parseInt(mencionesSel, 10) || 0; // Asumir 5 si es "5+"
          const compartir = v("ed_compartir")?.value || "desconocido"; // Valor del select

          return { premioPrincipal, cuentasRaw, valor, categoriaKey, end_date: end_date_iso, end_time: end_time_hms, menciones, compartir };
      };

      const uiData = getUIValuesForSave();

      // --- Construir Payload para sorteo_guardar.php ---
      // Usamos la estructura esperada por sorteo_guardar.php v1.1
      // No necesitamos leer los datos AI previos, solo enviamos lo editado.
      const payload = {
          sorteo_id: sid,
          publish: !!publish,
          // Datos editados (usamos los nombres de campo esperados por el backend)
          premios: { titulo: uiData.premioPrincipal }, // 'titulo' es esperado por el backend
          cuentas: { cuentasDetectadas: uiData.cuentasRaw }, // 'cuentasDetectadas' es esperado
          tasador: { valor: uiData.valor ? parseFloat(uiData.valor) : null }, // 'valor' es esperado
          categoriaKey: uiData.categoriaKey, // Enviamos la clave directamente
          end_date: uiData.end_date, // Formato YYYY-MM-DD
          end_time: uiData.end_time, // Formato hh:mm:ss
          requisitos: { // Estructura anidada esperada
              mentions_required: uiData.menciones,
              share_in_stories: uiData.compartir
          },
          // No enviamos extractor, fechas completas (end_at_utc/original), meta
          // porque este guardado es manual/edición. El backend los preservará si existen.
      };

      // --- Validaciones antes de enviar ---
      if (!payload.premios.titulo) return alert('El campo "Premio" es obligatorio.');
      if (!payload.cuentas.cuentasDetectadas.length) return alert("Debes indicar al menos una cuenta.");
      if (!payload.end_date) return alert("La Fecha fin es obligatoria.");
      // Hora fin podría ser opcional si el backend la pone a 23:59:59 por defecto
      // if (!payload.end_time) return alert("La Hora fin es obligatoria.");
      if (!payload.categoriaKey) return alert('Selecciona una categoría.');


      console.debug("[v4_edicion_guardar doSave] Enviando payload:", payload);

      // --- Llamada a la API ---
      const res = await fetch('/api/sorteo_guardar.php', {
        method: 'POST',
        headers: { 'Content-Type':'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });
      const out = await res.json();

      if (!res.ok || !out.ok) {
        throw new Error(out.error || `Error ${res.status} al guardar`);
      }

      alert(`Guardado OK${publish ? ' (publicado)' : ''}. ID: ${out.sorteo_id}`);

      // Opcional: Refrescar datos en el editor después de guardar
      if (window.V4Edicion?.leer) {
          await window.V4Edicion.leer(sid);
      }
      // Opcional: Refrescar el calendario principal si existe la función
      if (window.refrescarCalendario) {
          window.refrescarCalendario();
      }

    } catch(e){
      console.error('Guardar borrador falló:', e);
      alert('Error al guardar: ' + e.message);
    }
  }

  // --- Lógica de Inicialización ---
  function init(){
    // Intentar añadir botones inmediatamente
    addButton();
    // Escuchar el evento personalizado para reintentar si el panel se renderiza más tarde
    document.addEventListener('v4PanelRendered', addButton);
  }

  // Ejecutar init cuando el DOM esté listo o inmediatamente si ya lo está
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();