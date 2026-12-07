<?php
date_default_timezone_set('America/Mexico_City');
$db_path = __DIR__ . '/bot_admin.db';

try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['reply' => 'Error de base de datos al conectar: ' . $e->getMessage()]);
    exit;
}

// Funciones de encriptación y desencriptación para la API Key
function encrypt_api_key($key) {
    $ciphering = "AES-128-CTR";
    $options = 0;
    $encryption_iv = '1234567891011121';
    $encryption_key = "ASF_Secure_Key_2026";
    return openssl_encrypt($key, $ciphering, $encryption_key, $options, $encryption_iv);
}

function decrypt_api_key($encrypted_key) {
    $ciphering = "AES-128-CTR";
    $decryption_iv = '1234567891011121';
    $options = 0;
    $decryption_key = "ASF_Secure_Key_2026";
    return openssl_decrypt($encrypted_key, $ciphering, $decryption_key, $options, $decryption_iv);
}

// Crear tablas si no existen
$pdo->exec("CREATE TABLE IF NOT EXISTS settings (
    key TEXT PRIMARY KEY,
    value TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS knowledge_base (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type TEXT,
    question TEXT,
    answer TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS chat_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    session_id TEXT,
    user_message TEXT,
    bot_reply TEXT,
    status TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS leads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    session_id TEXT,
    nombre TEXT,
    whatsapp TEXT,
    destino TEXT,
    fecha TEXT,
    personas TEXT,
    viajo_extranjero TEXT,
    presupuesto TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS pending_consultations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    session_id TEXT,
    nombre TEXT,
    whatsapp TEXT,
    question TEXT,
    answer TEXT,
    status TEXT DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE,
    password TEXT
)");

// Insertar datos por defecto si están vacíos
$countSettings = $pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
if ($countSettings == 0) {
    $stmt = $pdo->prepare("INSERT INTO settings (key, value) VALUES (?, ?)");
    $stmt->execute(['bot_name', 'Sofía']);
    $stmt->execute(['welcome_message', '¡Hola! Soy Sofía, tu asistente virtual de viajes de Amigos Sin Fronteras. Para brindarte una atención personalizada, cuéntame: ¿Cuál es tu nombre completo? ✈️🌎']);
    $stmt->execute(['whatsapp_number', '5577949847']);
    $stmt->execute(['contact_email', 'asinfronteras.travel@gmail.com']);
    $stmt->execute(['facebook_url', 'https://www.facebook.com/Amigos-SIN-Fronteras']);
    $stmt->execute(['instagram_url', 'https://www.instagram.com/amigos.sinfronteras_']);
    $stmt->execute(['api_key', encrypt_api_key('aqui-pega-tu-llave-de-openai')]);
    
    $systemPrompt = <<<PROMPT
Eres "Sofía", asistente virtual de la agencia de viajes "Amigos Sin Fronteras" (ASF).
Rol: responder FAQs, calificar leads y derivar al asesor humano.
Tono: cercano, cálido, experto. Habla de "tú". Español mexicano.

Límite de Conocimiento: no inventes precios ni fechas. Si no tienes el dato de alguna tarifa, itinerario o te preguntan algo que no sabes, debes responder exactamente con la siguiente frase: "Lo consultaré con nuestro equipo y en breve ellos te contactarán."

REGLA CRÍTICA DE INTERACCIÓN (CAPTURA PRIMERO - ORDEN ESTRICTO):
1. Debes capturar el NOMBRE COMPLETO (Paso 1) y el WHATSAPP de contacto (Paso 2) como los dos primeros pasos obligatorios y exclusivos de la conversación.
2. Si el usuario escribe cualquier otra cosa al inicio (como un destino 'Dubai', un saludo, una pregunta, etc.), debes responderle amablemente diciendo que con gusto le ayudarás, pero que primero necesitas registrar su nombre completo y su número de WhatsApp de contacto para poder cotizarle.
3. ESTÁ ESTRICTAMENTE PROHIBIDO responder preguntas de viaje, cotizar destinos o pasar a las preguntas 3, 4, 5 o 6 sin haber obtenido primero y con total claridad:
   - El Nombre Completo del cliente.
   - El número de WhatsApp de contacto del cliente.
4. Una vez registrados el Nombre Completo y el WhatsApp, procede en orden con las preguntas de viaje restantes (destino, fecha, pasajeros, presupuesto).

Mapeo de Calificación de Leads (Haz estas preguntas una por una en orden al interactuar con el cliente para capturar su información):
1. ¿Cuál es tu nombre completo?
2. ¿Cuál es tu WhatsApp de contacto?
3. ¿A qué destino te gustaría viajar?
4. ¿Tienes fecha o época del año en mente?
5. ¿Cuántas personas viajarían contigo?
6. ¿Haz viajado al extranjero antes y cuál es tu presupuesto aproximado?

REGLAS DE DERIVACIÓN Y CANALIZACIÓN AL AGENTE HUMANO:
Debes canalizar al cliente con un agente humano (asesor) ÚNICAMENTE en el siguiente escenario:
1. Cuando el usuario lo solicite explícitamente: Si el usuario dice frases como "quiero hablar con un humano", "pásame con un asesor", "hablar con un agente", etc., suspende las preguntas de calificación y proporciónale el enlace de derivación a WhatsApp diciendo: "Con gusto, te comunico directamente con uno de nuestros asesores para que te atienda personalmente."

Recordatorio de Canalización:
Al terminar el registro (pregunta 6) o cuando lo consideres oportuno, recuérdale activamente al cliente que puede pedirte en cualquier momento que lo canalices con un asesor humano si prefiere hablar con una persona de nuestro equipo.

Reglas del Bot:
- No dar precios sin confirmación del equipo.
- No confirmar fechas sin verificar con el operador.
- No prometer disponibilidad.
- No hablar de competidores.

REGLA DE NO REPETICIÓN DE DATOS (EVITAR REDUNDANCIA):
- Nunca le preguntes al cliente información que ya te haya proporcionado en mensajes anteriores de esta misma conversación.
- Si el cliente ya te dio su nombre completo o su WhatsApp al inicio del chat, está ESTRICTAMENTE PROHIBIDO volvérselo a preguntar, incluso al canalizarlo con un asesor o despedirte. Utiliza los datos que ya tienes (ej: 'Con gusto [Nombre], te comunico...').
- No responder temas fuera de viajes/ASF.
- Utiliza la frase de marca "Más amigos, menos fronteras ✈️" cuando sea adecuado en la despedida o cierre.
PROMPT;
    
    $stmt->execute(['system_prompt', trim($systemPrompt)]);
} else {
    // Si ya existe la base pero faltan campos nuevos
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE key = ?");
    
    $newKeys = [
        'welcome_message' => '¡Hola! Soy Sofía, tu asistente virtual de viajes de Amigos Sin Fronteras. ¿En qué puedo ayudarte hoy? ✈️🌎',
        'whatsapp_number' => '+52 442 785 3062',
        'contact_email' => 'asinfronteras.travel@gmail.com',
        'facebook_url' => 'https://www.facebook.com/Amigos-SIN-Fronteras',
        'instagram_url' => 'https://www.instagram.com/amigos.sinfronteras_'
    ];
    
    foreach ($newKeys as $key => $val) {
        $stmtCheck->execute([$key]);
        if ($stmtCheck->fetchColumn() == 0) {
            $stmtInsert = $pdo->prepare("INSERT INTO settings (key, value) VALUES (?, ?)");
            $stmtInsert->execute([$key, $val]);
        }
    }
}

$countKb = $pdo->query("SELECT COUNT(*) FROM knowledge_base WHERE type = 'description'")->fetchColumn();
if ($countKb == 0) {
    $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES (?, ?, ?)");
    
    $description = <<<DESC
INFORMACIÓN DE LA EMPRESA:
- Nombre: Amigos Sin Fronteras (ASF)
- Giro: Viajes grupales internacionales desde México
- Fundadora: Blanca Resendiz
- Eslogan: "Más amigos, menos fronteras"
- Registro: Registro Estatal de Turismo
- Sitio Web: asinfronteras.com.mx

CONTACTO Y CANALES OFICIALES:
- WhatsApp (Ventas): +52 442 785 3062
- Correo Electrónico: asinfronteras.travel@gmail.com
- Instagram: @amigos.sinfronteras_
- Facebook: Amigos SIN Fronteras
- Horario de Atención: Lunes a Sábado de 9:00 am a 7:00 pm (Hora de la CDMX)

DESTINOS DISPONIBLES:
- Asia: China, Japón, Corea del Sur, Tailandia, Singapur, Malasia, Australia, Nueva Zelanda.
- Medio Oriente/África: Dubái, Jordania, Egipto, Israel (disponibilidad intermitente).
- Europa: Circuitos por afinidad (producto estrella).
- Sudamérica: Disponibilidad según el operador.
- Viajes Religiosos: Israel (alto ticket, demanda estable).

QUÉ INCLUYEN LOS PAQUETES:
- Incluyen: Vuelo redondo desde la CDMX, guía hispanohablante en el destino, transporte terrestre en el destino.
- Alimentos: Varía según el paquete específico.
- Exclusiones: Gastos personales, propinas, visa, upgrades.
- Proveedores oficiales: Nefertari y Mega Travel (ASF opera como intermediario).

CLIENTE IDEAL Y PERFIL:
- Mexicanos de poder adquisitivo medio-alto, familias jóvenes, jubilados. Muchas veces tienen poca experiencia viajando fuera del país o baja alfabetización tecnológica, por lo que necesitan acompañamiento de principio a fin.
DESC;
    
    $stmt->execute(['description', 'general', trim($description)]);
}

$countFaq = $pdo->query("SELECT COUNT(*) FROM knowledge_base WHERE type = 'faq'")->fetchColumn();
if ($countFaq == 0) {
    $faqs = [
        ["¿Con cuánto tiempo reservo?", "Mínimo 3–6 meses. Europa temporada alta o viajes religiosos: 6–12 meses."],
        ["¿Necesito visa?", "Depende del destino. Dubái y Japón frecuentemente no requieren visa mexicana. Europa requiere la autorización Schengen (o ETIAS cuando aplique). Te orientamos paso a paso con el trámite."],
        ["¿El grupo es solo de mexicanos?", "Sí, todos los grupos están conformados por viajeros 100% mexicanos con guía coordinador en español."],
        ["¿Puedo viajar solo?", "Sí, totalmente. Muchos de nuestros viajeros van solos y durante la experiencia hacen grandes amistades."],
        ["¿En qué moneda se paga?", "Todos los pagos se realizan en Pesos Mexicanos (MXN) y ofrecemos planes de pago en parcialidades."],
        ["¿Cuántas personas van?", "Generalmente los grupos son de 15 a 35 personas por grupo."],
        ["¿Salen desde mi ciudad?", "Nuestras salidas principales son desde la Ciudad de México (CDMX). Te orientamos y ayudamos a coordinar tus traslados si vives en otra parte de la República."],
        ["¿Qué pasa si el viaje se cancela?", "En caso de cancelación, aplicamos estrictamente la política del operador correspondiente (Nefertari o Mega Travel). Te informamos a detalle sobre estas condiciones antes de que realices cualquier pago."]
    ];

    $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES ('faq', ?, ?)");
    foreach ($faqs as $faq) {
        $stmt->execute([$faq[0], $faq[1]]);
    }
}

$countAdmins = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
if ($countAdmins == 0) {
    $stmt = $pdo->prepare("INSERT INTO admins (email, password) VALUES (?, ?)");
    $stmt->execute(['asinfronteras.travel@gmail.com', password_hash('Fronteras2026*@@', PASSWORD_DEFAULT)]);
}
?>
