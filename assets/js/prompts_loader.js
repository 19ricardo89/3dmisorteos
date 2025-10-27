/* assets/js/prompts_loader.js
   Cargador conservador de prompts desde /config/prompts/*.txt
   - Lee y cachea el contenido de cada .txt
   - Devuelve el texto crudo (tal cual está en archivo)
*/
(function(){
  const BASE = '/config/prompts'; // ajusta si tu carpeta pública cambia

  // Mapa de archivos exactamente como viven en config/prompts
  const FILES = {
    'extractor_datos'    : 'extractor_datos.txt',
    'experto_cuentas'    : 'experto_cuentas.txt',
    'experto_fechas'     : 'experto_fechas.txt',
    'experto_requisitos' : 'experto_requisitos.txt',
    'experto_premios'    : 'experto_premios.txt',
    'tasador_precios'    : 'tasador_precios.txt'
  };

  const CACHE = new Map();

  async function fetchText(url){
    const res = await fetch(url, { cache:'no-store' });
    if (!res.ok) throw new Error(`HTTP ${res.status} al cargar ${url}`);
    return await res.text();
  }

  async function get(name){
    const key = String(name || '').trim().toLowerCase();
    const file = FILES[key];
    if (!file) throw new Error(`PROMPTS: nombre desconocido "${name}"`);
    if (CACHE.has(key)) return CACHE.get(key);

    const url = `${BASE}/${file}`;
    const txt = await fetchText(url);

    // Validación mínima: que no venga vacío
    const normalized = (txt || '').trim();
    if (!normalized) {
      console.error(`[PROMPTS] ${file} está vacío o no legible.`);
    }
    CACHE.set(key, normalized);
    return normalized;
  }

  async function loadAll(){
    const names = Object.keys(FILES);
    await Promise.all(names.map(n => get(n).catch(e => {
      console.error(`[PROMPTS] Error al cargar ${n}:`, e);
    })));
    return true;
  }

  // Exposición global
  window.PROMPTS = { get, loadAll, FILES, BASE };
})();
