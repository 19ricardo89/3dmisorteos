/* assets/js/ai_models_router.js
   Router de modelos para prompts MISORTEOS (conservador).
   Por defecto: Gemini 2.5 Flash.
   Excepción: experto_fechas -> Gemini 2.5 Pro (mayor precisión en fechas).
   Si tu backend usa otros alias de modelo, ajusta los strings en MODELS.
*/
(function(){
  // Aliases tal y como los entiende tu backend
  const MODELS = {
    GEMINI_FLASH:  'gemini-2.5-flash', // default para 5 prompts
    GEMINI_FECHAS: 'gemini-2.5-pro'    // <— FECHAS: Pro
  };

  // Mapa por prompt (coinciden con /config/prompts/*.txt)
  const BY_PROMPT = {
    'extractor_datos'    : MODELS.GEMINI_FLASH,
    'experto_cuentas'    : MODELS.GEMINI_FLASH,
    'experto_fechas'     : MODELS.GEMINI_FECHAS, // <— aquí va 2.5 Pro
    'experto_requisitos' : MODELS.GEMINI_FLASH,
    'experto_premios'    : MODELS.GEMINI_FLASH,
    'tasador_precios'    : MODELS.GEMINI_FLASH
  };

  function route(promptName){
    const key = String(promptName || '').trim().toLowerCase();
    return BY_PROMPT[key] || MODELS.GEMINI_FLASH;
  }

  // Exposición global
  window.AI_MODELS = { route, MODELS };
})();
