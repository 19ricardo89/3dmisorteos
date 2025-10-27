<?php
// lib/ia_prompts.php
function load_prompt(string $basename): string {
    // Busca primero en config/prompts/ (tu carpeta habitual)
    $paths = [
        __DIR__ . '/../config/prompts/' . $basename . '.txt',
        __DIR__ . '/../config/' . $basename . '.txt', // fallback si los guardaste aquí
    ];
    foreach ($paths as $p) if (is_file($p)) return file_get_contents($p);
    throw new RuntimeException("No encuentro el prompt $basename (.txt)");
}

function build_prompt_with_text(string $basename, string $texto): string {
    $tpl = load_prompt($basename);
    // Añadimos el bloque final con el texto del sorteo
    $texto_block = "\n\n# TEXTO DEL SORTEO\n".$texto;
    return $tpl . $texto_block;
}
