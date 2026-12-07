<?php
/**
 * Extractor de contenido de páginas web (Puro PHP)
 * Descarga HTML de una URL y extrae el texto informativo limpio.
 */
function scrape_website_text($url) {
    // Validar URL
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Evitar problemas de certificados SSL locales/autofirmados
    
    $html = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200 || !$html) {
        return false;
    }

    // Remover comentarios HTML
    $html = preg_replace('/<!--.*?-->/ms', '', $html);

    // Remover scripts de Javascript y estilos CSS
    $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', "", $html);
    $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', "", $html);

    // Remover secciones de navegación y pie de página que no aportan información del destino
    $html = preg_replace('/<head\b[^>]*>(.*?)<\/head>/is', "", $html);
    $html = preg_replace('/<nav\b[^>]*>(.*?)<\/nav>/is', "", $html);
    $html = preg_replace('/<footer\b[^>]*>(.*?)<\/footer>/is', "", $html);
    $html = preg_replace('/<header\b[^>]*>(.*?)<\/header>/is', "", $html);
    $html = preg_replace('/<form\b[^>]*>(.*?)<\/form>/is', "", $html);
    $html = preg_replace('/<svg\b[^>]*>(.*?)<\/svg>/is', "", $html);

    // Reemplazar saltos de bloque comunes por saltos de línea para mantener estructura de párrafos
    $html = preg_replace('/<(p|div|h1|h2|h3|h4|h5|h6|li|tr)[^>]*>/i', "\n", $html);

    // Limpiar todas las etiquetas HTML restantes
    $text = strip_tags($html);

    // Decodificar entidades HTML (ej: &nbsp; o &aacute;)
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Limpiar espacios horizontales duplicados
    $text = preg_replace('/[ \t]+/', ' ', $text);

    // Limpiar saltos de línea múltiples para evitar bloques vacíos grandes
    $text = preg_replace('/(?:\r?\n)+/', "\n", $text);

    return trim($text);
}
?>
