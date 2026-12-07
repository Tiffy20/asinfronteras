<?php
header('Content-Type: application/json');

// 1. Conectar a la base de datos de administración
require_once(__DIR__ . '/admin/api/database.php');

// 2. Obtener Configuraciones
$stmt = $pdo->query("SELECT key, value FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}
$bot_name = $settings['bot_name'] ?? 'Sofía';
$welcome_message = $settings['welcome_message'] ?? '¡Hola! Soy Sofía, tu asistente virtual de viajes de Amigos Sin Fronteras. ¿En qué puedo ayudarte hoy? ✈️🌎';

// Si es una petición GET, devolvemos la configuración básica
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    echo json_encode([
        'bot_name' => $bot_name,
        'welcome_message' => $welcome_message,
        'facebook_url' => $settings['facebook_url'] ?? '',
        'instagram_url' => $settings['instagram_url'] ?? '',
        'whatsapp_number' => $settings['whatsapp_number'] ?? ''
    ]);
    exit;
}

$api_key_stored = $settings['api_key'] ?? 'aqui-pega-tu-llave-de-openai';
$api_key = decrypt_api_key($api_key_stored);
if ($api_key === false || empty($api_key)) {
    $api_key = $api_key_stored; // Fallback por si acaso no está encriptada
}

$raw_system_prompt = $settings['system_prompt'] ?? "Eres un asistente virtual.";

// Reemplazar variables en el prompt
$raw_system_prompt = str_replace('{bot_name}', $bot_name, $raw_system_prompt);

// 3. Obtener Base de Conocimientos de SQLite
$knowledge_base = "";
// a) Textos generales (Descripción, Historia, etc.)
$stmtDesc = $pdo->query("SELECT answer FROM knowledge_base WHERE type = 'description'");
while ($row = $stmtDesc->fetch()) {
    $knowledge_base .= $row['answer'] . "\n\n";
}
// b) Preguntas Frecuentes (FAQ)
$knowledge_base .= "--- PREGUNTAS FRECUENTES Y RESPUESTAS OFICIALES ---\n";
$stmtFaq = $pdo->query("SELECT question, answer FROM knowledge_base WHERE type = 'faq'");
while ($row = $stmtFaq->fetch()) {
    $knowledge_base .= "P: " . $row['question'] . "\nR: " . $row['answer'] . "\n\n";
}
// c) Documentos cargados (TXT, PDF, etc.)
$stmtDocs = $pdo->query("SELECT question, answer FROM knowledge_base WHERE type = 'document'");
$hasDocs = false;
while ($row = $stmtDocs->fetch()) {
    if (!$hasDocs) {
        $knowledge_base .= "--- DOCUMENTOS Y GUÍAS ADICIONALES ---\n";
        $hasDocs = true;
    }
    $knowledge_base .= "Documento [" . $row['question'] . "]:\n" . $row['answer'] . "\n\n";
}
// d) Páginas web analizadas
$stmtPages = $pdo->query("SELECT question, answer FROM knowledge_base WHERE type = 'web_page'");
$hasPages = false;
while ($row = $stmtPages->fetch()) {
    if (!$hasPages) {
        $knowledge_base .= "--- INFORMACIÓN DE NUESTRA PÁGINA WEB ---\n";
        $hasPages = true;
    }
    $knowledge_base .= "Página Web (" . $row['question'] . "):\n" . $row['answer'] . "\n\n";
}

// 4. Leer los mensajes enviados desde JavaScript
$data = json_decode(file_get_contents('php://input'), true);
$user_messages = $data['messages'] ?? [];
$session_id = $data['session_id'] ?? md5($_SERVER['REMOTE_ADDR'] . date('Y-m-d')); 
// Obtener el último mensaje del usuario para el log
$last_user_message = "";
if (count($user_messages) > 0) {
    $last_msg = end($user_messages);
    if ($last_msg['role'] === 'user') {
        $last_user_message = $last_msg['content'];
    }
}

// 5. Unir el "Cerebro" (System Prompt) con la conversación
$system_prompt = [
    "role" => "system",
    "content" => $raw_system_prompt . "\n\n--- BASE DE CONOCIMIENTOS ---\n" . $knowledge_base
];
array_unshift($user_messages, $system_prompt);

// --- SIMULACIÓN (MOCK) ---
if (strpos($api_key, 'aqui-pega-tu-llave') !== false) {
    sleep(1);
    echo json_encode(['reply' => 'Este es un mensaje de prueba. Configura tu API KEY en el panel de administración.']);
    exit;
}

// 6. Petición a OpenAI
$url = 'https://api.openai.com/v1/chat/completions';
$post_fields = json_encode([
    "model" => "gpt-4o-mini",
    "messages" => $user_messages,
    "temperature" => 0.2
]);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $api_key
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 7. Enviar y Guardar Respuesta
// 7. Enviar y Guardar Respuesta
if ($http_code == 200) {
    $result = json_decode($response, true);
    $reply = $result['choices'][0]['message']['content'];
    
    // Módulo 4: Detección Automática de fallos y derivaciones
    // Comprobamos si la IA usó la frase clave (o una variación)
    $status = 'answered';
    $is_fallback = (stripos($reply, 'Lo consultaré con nuestro equipo') !== false || stripos($reply, 'ellos te contactarán') !== false);
    
    if ($is_fallback) {
        $status = 'failed';
    } elseif (stripos($reply, 'lo siento, no tengo esa informaci') !== false || stripos($reply, 'no tengo esa informaci') !== false) {
        $status = 'failed';
    } elseif (stripos($reply, 'WhatsApp') !== false && (stripos($reply, 'asesor') !== false || stripos($reply, 'contacta') !== false)) {
        $status = 'referred';
    }

    // Módulo 3: Guardar en el Log
    if (!empty($last_user_message)) {
        $stmt = $pdo->prepare("INSERT INTO chat_logs (session_id, user_message, bot_reply, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$session_id, $last_user_message, $reply, $status]);
    }



    // B) REGISTRAR CONSULTA PENDIENTE SI LA IA NO SABE LA RESPUESTA
    if ($is_fallback) {
        try {
            // Buscar si ya existe un lead registrado para obtener datos de contacto reales
            $lead_stmt = $pdo->prepare("SELECT nombre, whatsapp FROM leads WHERE session_id = ?");
            $lead_stmt->execute([$session_id]);
            $lead_info = $lead_stmt->fetch(PDO::FETCH_ASSOC);
            
            $nombre_cliente = $lead_info['nombre'] ?? 'Cliente Anónimo';
            $whatsapp_cliente = $lead_info['whatsapp'] ?? '';
            
            // Verificar duplicados para no registrar la misma duda de la misma sesión varias veces
            $check_consult = $pdo->prepare("SELECT COUNT(*) FROM pending_consultations WHERE session_id = ? AND question = ? AND status = 'pending'");
            $check_consult->execute([$session_id, $last_user_message]);
            
            if ($check_consult->fetchColumn() == 0) {
                $ins_consult = $pdo->prepare("INSERT INTO pending_consultations (session_id, nombre, whatsapp, question) VALUES (?, ?, ?, ?)");
                $ins_consult->execute([$session_id, $nombre_cliente, $whatsapp_cliente, $last_user_message]);
                
                // NOTIFICAR AL WHATSAPP DEL ADMIN
                $admin_phone = $settings['whatsapp_number'] ?? '';
                if (!empty($admin_phone)) {
                    $clean_admin = preg_replace('/[^\d]/', '', $admin_phone);
                    if (strlen($clean_admin) === 10) {
                        $clean_admin = '521' . $clean_admin;
                    }
                    
                    $clean_client = preg_replace('/[^\d]/', '', $whatsapp_cliente);
                    if (strlen($clean_client) === 10) {
                        $clean_client = '521' . $clean_client;
                    }
                    $wa_link = !empty($clean_client) ? "https://wa.me/" . $clean_client : "No proporcionado";
                    
                    $admin_url = $settings['admin_panel_url'] ?? ('http://' . $_SERVER['HTTP_HOST'] . '/admin/');
                    
                    $msg_text = "*Nueva Consulta (Duda no resuelta)*\n\n"
                              . "*Cliente:* " . $nombre_cliente . "\n"
                              . "*Pregunta:* " . $last_user_message . "\n\n"
                              . "*Opciones de atención:*\n"
                              . "👉 *Chatear con el cliente:* " . $wa_link . "\n"
                              . "👉 *Ingresar al Panel Administrativo:* " . $admin_url . "\n\n"
                              . "_Responde desde el panel para que la IA aprenda la respuesta para futuros clientes._";
                    
                    $callmebot_apikey = $settings['callmebot_apikey'] ?? '123456';
                    $callmebot_url = "https://api.callmebot.com/whatsapp.php?phone=" . urlencode($clean_admin) . "&text=" . urlencode($msg_text) . "&apikey=" . urlencode($callmebot_apikey);
                    
                    $ch = curl_init($callmebot_url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
                    curl_exec($ch);
                    curl_close($ch);
                }
            }
        } catch (Exception $e) {
            // Ignorar fallas silenciosamente
        }
    }

    // EXTRAER Y GUARDAR DATOS DEL CLIENTE SI SE OBTIENE WHATSAPP O SE DERIVA
    // Comprobar si ya tenemos guardado un número de WhatsApp calificado en la sesión
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE session_id = ? AND whatsapp != ''");
    $check_stmt->execute([$session_id]);
    $has_complete_lead = ($check_stmt->fetchColumn() > 0);
    
    // Si no tenemos un lead con número de teléfono, o si se deriva, ejecutamos la extracción
    if (!$has_complete_lead || $status === 'referred') {
        try {
            $extract_url = 'https://api.openai.com/v1/chat/completions';
            
            // Construir el historial para enviarlo al extractor
            $history_text = "";
            foreach ($user_messages as $msg) {
                if (isset($msg['role']) && $msg['role'] !== 'system') {
                    $history_text .= ucfirst($msg['role']) . ": " . $msg['content'] . "\n";
                }
            }
            $history_text .= "Assistant: " . $reply . "\n";

            $extract_messages = [
                [
                    "role" => "system",
                    "content" => "Analiza la conversación de chat y extrae la información de calificación de leads en formato JSON. Si algún campo no está presente o no se menciona, pon un string vacío.\n\nFormato JSON requerido:\n{\n  \"nombre\": \"Nombre del cliente\",\n  \"whatsapp\": \"Número de teléfono o WhatsApp\",\n  \"destino\": \"Destino de interés\",\n  \"fecha\": \"Fecha o época aproximada\",\n  \"personas\": \"Número de personas\",\n  \"viajo_extranjero\": \"¿Ha viajado antes al extranjero? (Sí/No)\",\n  \"presupuesto\": \"Presupuesto estimado\"\n}"
                ],
                [
                    "role" => "user",
                    "content" => $history_text
                ]
            ];
            
            $extract_ch = curl_init($extract_url);
            curl_setopt($extract_ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($extract_ch, CURLOPT_POST, true);
            curl_setopt($extract_ch, CURLOPT_POSTFIELDS, json_encode([
                "model" => "gpt-4o-mini",
                "messages" => $extract_messages,
                "response_format" => ["type" => "json_object"],
                "temperature" => 0.0
            ]));
            curl_setopt($extract_ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $api_key
            ]);
            
            $extract_response = curl_exec($extract_ch);
            $extract_http_code = curl_getinfo($extract_ch, CURLINFO_HTTP_CODE);
            curl_close($extract_ch);
            
            if ($extract_http_code == 200) {
                $extract_result = json_decode($extract_response, true);
                $lead_data = json_decode($extract_result['choices'][0]['message']['content'], true);
                
                $extracted_whatsapp = trim($lead_data['whatsapp'] ?? '');
                
                 // Registramos o actualizamos el lead si se logró extraer al menos el número de WhatsApp
                 if (!empty($extracted_whatsapp)) {
                     // Verificar si ya existe un lead para esta sesión y obtener los flags de notificación
                     $exist_stmt = $pdo->prepare("SELECT notified_lead, notified_complete FROM leads WHERE session_id = ?");
                     $exist_stmt->execute([$session_id]);
                     $existing_lead = $exist_stmt->fetch(PDO::FETCH_ASSOC);
                     
                     $notified_lead = $existing_lead['notified_lead'] ?? 0;
                     $notified_complete = $existing_lead['notified_complete'] ?? 0;
                     
                     // Limpiar lead temporal anterior
                     $del_stmt = $pdo->prepare("DELETE FROM leads WHERE session_id = ?");
                     $del_stmt->execute([$session_id]);
                     
                     $lead_stmt = $pdo->prepare("INSERT INTO leads (session_id, nombre, whatsapp, destino, fecha, personas, viajo_extranjero, presupuesto, notified_lead, notified_complete) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                     $lead_stmt->execute([
                         $session_id,
                         trim($lead_data['nombre'] ?? 'Cliente Anónimo'),
                         $extracted_whatsapp,
                         trim($lead_data['destino'] ?? ''),
                         trim($lead_data['fecha'] ?? ''),
                         trim($lead_data['personas'] ?? ''),
                         trim($lead_data['viajo_extranjero'] ?? ''),
                         trim($lead_data['presupuesto'] ?? ''),
                         $notified_lead,
                         $notified_complete
                     ]);

                     // C) NOTIFICACIÓN DE WHATSAPP CAPTURADO (Se envía solo una vez)
                     if ($notified_lead == 0) {
                         try {
                             $admin_phone = $settings['whatsapp_number'] ?? '';
                             if (!empty($admin_phone)) {
                                 $clean_admin = preg_replace('/[^\d]/', '', $admin_phone);
                                 if (strlen($clean_admin) === 10) {
                                     $clean_admin = '521' . $clean_admin;
                                 }
                                 
                                 $clean_client = preg_replace('/[^\d]/', '', $extracted_whatsapp);
                                 if (strlen($clean_client) === 10) {
                                     $clean_client = '521' . $clean_client;
                                 }
                                 $wa_link = !empty($clean_client) ? "https://wa.me/" . $clean_client : "No proporcionado";
                                 
                                 $msg_cap = "*¡WhatsApp del cliente capturado!* 📱\n\n"
                                          . "*Cliente:* " . ($lead_data['nombre'] ?? 'Cliente Anónimo') . "\n"
                                          . "*WhatsApp:* " . $extracted_whatsapp . "\n\n"
                                          . "_Sofía continuará calificando sus intereses de viaje. Puedes chatear con él en cualquier momento:_ \n"
                                          . "👉 *Chatear por WhatsApp:* " . $wa_link;
                                 
                                 $callmebot_apikey = $settings['callmebot_apikey'] ?? '123456';
                                 $callmebot_url = "https://api.callmebot.com/whatsapp.php?phone=" . urlencode($clean_admin) . "&text=" . urlencode($msg_cap) . "&apikey=" . urlencode($callmebot_apikey);
                                 
                                 $ch = curl_init($callmebot_url);
                                 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                 curl_setopt($ch, CURLOPT_TIMEOUT, 2);
                                 curl_exec($ch);
                                 curl_close($ch);
                                 
                                 // Marcar como notificado
                                 $up_stmt = $pdo->prepare("UPDATE leads SET notified_lead = 1 WHERE session_id = ?");
                                 $up_stmt->execute([$session_id]);
                             }
                         } catch (Exception $e) {}
                     }
                     
                     // D) NOTIFICACIÓN DE REGISTRO COMPLETO (Se envía cuando todos los campos clave están listos y no se ha notificado la completitud)
                     $is_complete = (!empty($lead_data['nombre']) && !empty($lead_data['destino']) && !empty($lead_data['fecha']) && !empty($lead_data['presupuesto']));
                     if ($is_complete && $notified_complete == 0) {
                         try {
                             $admin_phone = $settings['whatsapp_number'] ?? '';
                             if (!empty($admin_phone)) {
                                 $clean_admin = preg_replace('/[^\d]/', '', $admin_phone);
                                 if (strlen($clean_admin) === 10) {
                                     $clean_admin = '521' . $clean_admin;
                                 }
                                 
                                 $clean_client = preg_replace('/[^\d]/', '', $extracted_whatsapp);
                                 if (strlen($clean_client) === 10) {
                                     $clean_client = '521' . $clean_client;
                                 }
                                 $wa_link = !empty($clean_client) ? "https://wa.me/" . $clean_client : "No proporcionado";
                                 
                                 $msg_lead = "*¡Nuevo Lead Calificado Registrado!* ✈️\n\n"
                                           . "*Cliente:* " . ($lead_data['nombre'] ?? 'Cliente Anónimo') . "\n"
                                           . "*WhatsApp:* " . $extracted_whatsapp . "\n"
                                           . "*Destino:* " . ($lead_data['destino'] ?? 'No especificado') . "\n"
                                           . "*Fecha:* " . ($lead_data['fecha'] ?? 'No especificada') . "\n"
                                           . "*Personas:* " . ($lead_data['personas'] ?? 'No especificado') . "\n"
                                           . "*Presupuesto:* " . ($lead_data['presupuesto'] ?? 'No especificado') . "\n\n"
                                           . "👉 *Chatear con el cliente por WhatsApp:* " . $wa_link . "\n"
                                           . "👉 *Ver en el CRM:* " . ($settings['admin_panel_url'] ?? ('http://' . $_SERVER['HTTP_HOST'] . '/admin/clientes.php'));
                                 
                                 $callmebot_apikey = $settings['callmebot_apikey'] ?? '123456';
                                 $callmebot_url = "https://api.callmebot.com/whatsapp.php?phone=" . urlencode($clean_admin) . "&text=" . urlencode($msg_lead) . "&apikey=" . urlencode($callmebot_apikey);
                                 
                                 $ch = curl_init($callmebot_url);
                                 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                 curl_setopt($ch, CURLOPT_TIMEOUT, 2);
                                 curl_exec($ch);
                                 curl_close($ch);
                                 
                                 // Marcar como completado
                                 $up_stmt = $pdo->prepare("UPDATE leads SET notified_complete = 1 WHERE session_id = ?");
                                 $up_stmt->execute([$session_id]);
                             }
                         } catch (Exception $e) {}
                     }
                 }
             }
        } catch (Exception $e) {
            // Ignorar silenciosamente
        }
    }

    echo json_encode(['reply' => $reply]);
} else {
    $error_msg = json_decode($response, true);
    $msg = isset($error_msg['error']['message']) ? "Error de OpenAI: " . $error_msg['error']['message'] : 'Fallo de conexión.';
    echo json_encode(['reply' => $msg]);
}
?>
