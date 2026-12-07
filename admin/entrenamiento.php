<?php
session_start();
if(!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true){
    header("Location: index.php");
    exit;
}

require_once 'api/database.php';

$success_msg = '';
$error_msg = '';

// Manejar Entrenamiento Estándar (Preguntas Fallidas Generales)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'train_bot') {
    $log_id = (int)$_POST['log_id'];
    $question = trim($_POST['question']);
    $answer = trim($_POST['answer']);
    
    if (!empty($question) && !empty($answer)) {
        try {
            $pdo->beginTransaction();
            
            // 1. Agregar a la base de conocimiento
            $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES ('faq', ?, ?)");
            $stmt->execute([$question, $answer]);
            
            // 2. Marcar el log como entrenado
            $stmt = $pdo->prepare("UPDATE chat_logs SET status = 'answered' WHERE id = ?");
            $stmt->execute([$log_id]);
            
            $pdo->commit();
            $success_msg = "¡Entrenamiento exitoso! La IA ahora sabe cómo responder a esta pregunta.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Error al entrenar al bot: " . $e->getMessage();
        }
    } else {
        $error_msg = "Debes proporcionar la respuesta para entrenar a la IA.";
    }
}

// Manejar Respuesta a Consultas de Clientes (con redirección a WhatsApp + entrenamiento)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'answer_consultation') {
    $consult_id = (int)$_POST['consult_id'];
    $question = trim($_POST['question']);
    $answer = trim($_POST['answer']);
    
    if (!empty($question) && !empty($answer)) {
        try {
            $pdo->beginTransaction();
            
            // 1. Entrenar a la IA agregando la pregunta y respuesta a knowledge_base
            $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES ('faq', ?, ?)");
            $stmt->execute([$question, $answer]);
            
            // 2. Actualizar el estado de la consulta a respondida
            $stmt = $pdo->prepare("UPDATE pending_consultations SET answer = ?, status = 'answered' WHERE id = ?");
            $stmt->execute([$answer, $consult_id]);
            
            // Obtener los detalles del cliente para WhatsApp
            $stmt = $pdo->prepare("SELECT session_id, nombre, whatsapp FROM pending_consultations WHERE id = ?");
            $stmt->execute([$consult_id]);
            $consult = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($consult) {
                // 3. Marcar también los logs fallidos correspondientes como respondidos
                $stmt = $pdo->prepare("UPDATE chat_logs SET status = 'answered' WHERE session_id = ? AND user_message = ?");
                $stmt->execute([$consult['session_id'], $question]);
            }
            
            $pdo->commit();
            
            // Generar enlace a WhatsApp
            if ($consult && !empty($consult['whatsapp'])) {
                $phone = preg_replace('/[^\d]/', '', $consult['whatsapp']);
                if (strlen($phone) === 10) {
                    $phone = '52' . $phone;
                }
                $nombre = $consult['nombre'];
                $msg_wa = "Hola {$nombre}, sobre tu pregunta: \"{$question}\", te comento: {$answer}";
                
                $_SESSION['open_wa_url'] = "https://wa.me/{$phone}?text=" . urlencode($msg_wa);
            }
            
            $success_msg = "¡Respuesta guardada e IA entrenada! Redirigiendo al chat de WhatsApp del cliente...";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Error al guardar y entrenar: " . $e->getMessage();
        }
    } else {
        $error_msg = "Todos los campos son obligatorios.";
    }
}

// Obtener consultas pendientes de clientes (con datos capturados)
$pending_stmt = $pdo->query("SELECT * FROM pending_consultations WHERE status = 'pending' ORDER BY created_at DESC");
$pending_consults = $pending_stmt->fetchAll();

// Obtener otras preguntas fallidas generales (excluyendo aquellas de sesiones que tienen consultas pendientes)
$failed_stmt = $pdo->query("SELECT * FROM chat_logs WHERE status = 'failed' AND session_id NOT IN (SELECT session_id FROM pending_consultations WHERE status = 'pending') ORDER BY created_at DESC");
$failed_logs = $failed_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrenamiento IA - Panel IA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar  -->
        <nav id="sidebar">
            <div class="sidebar-header text-center">
                <img src="../images/logo-amigos-sin-fronteras.png" alt="Amigos sin Fronteras" class="img-fluid py-2" style="max-height: 70px; object-fit: contain;">
            </div>
            <ul class="list-unstyled components">
                <li>
                    <a href="dashboard.php"><i class="fa-solid fa-chart-pie me-2"></i> Dashboard</a>
                </li>
                <li>
                    <a href="clientes.php"><i class="fa-solid fa-user-tag me-2"></i> Clientes / Leads</a>
                </li>
                <li>
                    <a href="conocimiento.php"><i class="fa-solid fa-book me-2"></i> Base de Datos (IA)</a>
                </li>
                <li>
                    <a href="historial.php"><i class="fa-solid fa-comments me-2"></i> Historial CRM</a>
                </li>
                <li class="active">
                    <a href="entrenamiento.php"><i class="fa-solid fa-dumbbell me-2"></i> Entrenamiento</a>
                </li>
                <li>
                    <a href="configuracion.php"><i class="fa-solid fa-gear me-2"></i> Configuración</a>
                </li>
                <li class="mt-4">
                    <a href="api/logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i> Salir</a>
                </li>
            </ul>
        </nav>

        <!-- Page Content  -->
        <div id="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 style="font-weight: 700; color: var(--primary);">Centro de Entrenamiento</h2>
                <span><i class="fa-regular fa-user-circle me-1"></i> <?php echo $_SESSION['admin_email']; ?></span>
            </div>

            <?php if($success_msg): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle me-2"></i><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <?php if($error_msg): ?>
                <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <!-- SECCIÓN 1: Consultas de Tarifas / Dudas Pendientes (Con datos de cliente) -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h5 class="mb-0"><i class="fa-solid fa-hourglass-half text-warning me-2"></i>Consultas de Clientes Pendientes</h5>
                    <p class="text-muted small mt-2">Dudas sobre tarifas o itinerarios que la IA no supo responder pero capturó el contacto del cliente. Escribe la respuesta correcta para: 1. Guardarla en la base de datos (entrenar al bot) y 2. Redirigirte a WhatsApp para responderle directamente.</p>
                </div>
                <div class="card-body">
                    <?php if(count($pending_consults) == 0): ?>
                        <div class="text-center p-5 text-muted">
                            <i class="fa-solid fa-circle-check fa-4x mb-3 text-success opacity-50"></i>
                            <h4>¡Excelente trabajo!</h4>
                            <p>No hay consultas de clientes pendientes de respuesta.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach($pending_consults as $consult): 
                                $cleanPhone = preg_replace('/[^\d]/', '', $consult['whatsapp']);
                                if (strlen($cleanPhone) === 10) {
                                    $cleanPhone = '521' . $cleanPhone;
                                }
                            ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card border border-warning border-opacity-50 h-100 shadow-sm" style="border-radius: 8px;">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex justify-content-between mb-3 align-items-center">
                                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-user me-1"></i><?php echo htmlspecialchars($consult['nombre']); ?></span>
                                                <small class="text-muted"><i class="fa-regular fa-clock me-1"></i><?php echo date('d M Y, H:i', strtotime($consult['created_at'] . ' UTC')); ?></small>
                                            </div>
                                            
                                            <div class="chat-bubble chat-user border border-light w-100 mb-3" style="background-color: var(--teal-light); color: var(--primary);">
                                                <strong>Duda del Cliente:</strong><br>
                                                "<?php echo htmlspecialchars($consult['question']); ?>"
                                            </div>
                                            
                                            <form method="POST" class="mt-auto">
                                                <input type="hidden" name="action" value="answer_consultation">
                                                <input type="hidden" name="consult_id" value="<?php echo $consult['id']; ?>">
                                                <input type="hidden" name="question" value="<?php echo htmlspecialchars($consult['question']); ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold text-success"><i class="fa-solid fa-pen-nib me-1"></i>Respuesta Correcta:</label>
                                                    <textarea name="answer" class="form-control" rows="3" placeholder="Escribe el precio o información para responder al cliente..." required></textarea>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <?php if (!empty($cleanPhone)): ?>
                                                        <a href="https://wa.me/<?php echo $cleanPhone; ?>" target="_blank" class="btn btn-outline-success btn-sm d-inline-flex align-items-center justify-content-center px-3" title="Chatear sin responder">
                                                            <i class="fab fa-whatsapp"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-dumbbell me-2"></i>Responder y Entrenar IA</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SECCIÓN 2: Preguntas Fallidas Generales (Sin datos de contacto directos) -->
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h5 class="mb-0"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Otras preguntas que la IA no supo responder</h5>
                    <p class="text-muted small mt-2">Dudas detectadas en el CRM pero que no pertenecían a un registro completo o no tenían datos de contacto directos en la sesión. Respóndelas para nutrir el cerebro de la IA.</p>
                </div>
                <div class="card-body">
                    <?php if(count($failed_logs) == 0): ?>
                        <div class="text-center p-5 text-muted">
                            <i class="fa-solid fa-check-double fa-4x mb-3 text-success opacity-50"></i>
                            <h4>¡Todo en orden!</h4>
                            <p>No hay preguntas generales pendientes de entrenamiento.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach($failed_logs as $log): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card border border-danger border-opacity-25 h-100 shadow-sm" style="border-radius: 8px;">
                                        <div class="card-body d-flex flex-column">
                                            <div class="mb-3">
                                                <small class="text-muted"><i class="fa-regular fa-clock me-1"></i><?php echo date('d M Y, H:i', strtotime($log['created_at'] . ' UTC')); ?></small>
                                            </div>
                                            <div class="chat-bubble chat-user border border-light w-100 mb-3">
                                                <strong>Cliente:</strong><br>
                                                <?php echo htmlspecialchars($log['user_message']); ?>
                                            </div>
                                            
                                            <form method="POST" class="mt-auto">
                                                <input type="hidden" name="action" value="train_bot">
                                                <input type="hidden" name="log_id" value="<?php echo $log['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold text-success"><i class="fa-solid fa-robot me-1"></i>Enseñar a la IA cómo responder:</label>
                                                    <input type="text" name="question" class="form-control mb-2" value="<?php echo htmlspecialchars($log['user_message']); ?>" required placeholder="Pregunta modelo">
                                                    <textarea name="answer" class="form-control" rows="3" placeholder="Escribe la respuesta correcta aquí..." required></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-danger w-100"><i class="fa-solid fa-dumbbell me-2"></i>Entrenar IA</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['open_wa_url'])): ?>
    <script>
        // Abrir enlace de WhatsApp en una pestaña nueva
        window.open(<?php echo json_encode($_SESSION['open_wa_url']); ?>, '_blank');
    </script>
    <?php unset($_SESSION['open_wa_url']); endif; ?>
</body>
</html>>
</body>
</html>
