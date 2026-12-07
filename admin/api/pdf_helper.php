<?php
/**
 * Extractor de texto para archivos PDF (Puro PHP)
 * Extrae texto de PDFs con texto seleccionable.
 */
function extract_pdf_text($filepath) {
    if (!file_exists($filepath)) {
        return '';
    }

    $pdf = file_get_contents($filepath);
    if (empty($pdf)) {
        return '';
    }

    $result = '';

    // Buscar todos los bloques de 'stream'
    preg_match_all("/stream(.*?)endstream/is", $pdf, $streams);

    foreach ($streams[1] as $stream) {
        $data = trim($stream);
        
        // Intentar descomprimir el flujo si está comprimido con FlateDecode
        $decoded = @gzuncompress($data);
        if ($decoded === false) {
            // Algunos PDFs tienen caracteres basura al inicio de la compresión, intentar limpiar
            $cleaned = preg_replace("/^[^\\x78]/", "", $data);
            $decoded = @gzuncompress($cleaned);
        }

        if ($decoded !== false) {
            $data = $decoded;
        }

        // Extraer texto dentro de bloques BT (Begin Text) y ET (End Text)
        preg_match_all("/BT(.*?)ET/is", $data, $text_blocks);
        foreach ($text_blocks[1] as $block) {
            // Buscar texto entre paréntesis (las cadenas de texto en PDF)
            preg_match_all("/\((.*?)\)/s", $block, $matches);
            foreach ($matches[1] as $match) {
                // Limpiar caracteres de escape de PDF
                $clean = stripcslashes($match);
                // Si parece codificado en octales o hexadecimales raros, omitir o limpiar
                $clean = preg_replace('/\\\(\d{3})/', '', $clean);
                $result .= $clean . " ";
            }
        }
    }

    // Si no se pudo extraer nada usando streams (tal vez el PDF no está comprimido o tiene otra estructura),
    // hacer una extracción cruda basada en paréntesis.
    if (empty(trim($result))) {
        preg_match_all("/\((.*?)\)/s", $pdf, $matches);
        foreach ($matches[1] as $match) {
            $clean = stripcslashes($match);
            if (strlen($clean) > 2 && !preg_match('/[^a-zA-Z0-9\s\p{L}.,;:!?()\-]/u', $clean)) {
                $result .= $clean . " ";
            }
        }
    }

    // Limpiar espacios duplicados y caracteres raros
    $result = preg_replace('/\s+/', ' ', $result);
    return trim($result);
}
?>
