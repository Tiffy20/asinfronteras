<?php
session_start();
if(!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true){
    header("Location: index.php");
    exit;
}

require_once 'api/database.php';

// Obtener historial de conversaciones (agrupado por session_id, uniendo con leads para obtener el nombre)
$stmt = $pdo->query("SELECT cl.session_id, MIN(cl.created_at) as started_at, MAX(cl.created_at) as last_activity, COUNT(cl.id) as messages_count, l.nombre
                     FROM chat_logs cl
                     LEFT JOIN leads l ON cl.session_id = l.session_id
                     GROUP BY cl.session_id 
                     ORDER BY last_activity DESC");
$sessions = $stmt->fetchAll();

// Si se seleccionó una sesión para ver detalles
$active_session = isset($_GET['session']) ? $_GET['session'] : (count($sessions) > 0 ? $sessions[0]['session_id'] : null);
$chat_details = [];

if ($active_session) {
    $detail_stmt = $pdo->prepare("SELECT * FROM chat_logs WHERE session_id = ? ORDER BY created_at ASC");
    $detail_stmt->execute([$active_session]);
    $chat_details = $detail_stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial CRM - Panel IA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .session-list { height: calc(100vh - 180px); overflow-y: auto; }
        .session-item { 
            border-left: 4px solid transparent; 
            cursor: pointer; 
            transition: 0.2s; 
            color: #2D2522 !important;
        }
        .session-item h6 {
            color: #2D2522 !important;
            font-weight: 600 !important;
        }
        .session-item p, .session-item small {
            color: #495057 !important;
        }
        .session-item:hover { background-color: var(--light); }
        .session-item.active { 
            border-left-color: var(--primary) !important; 
            background-color: #d8e6e7 !important; 
            color: #1F4247 !important; 
        }
        .session-item.active h6, .session-item.active p, .session-item.active small {
            color: #1F4247 !important;
        }
        .chat-container { height: calc(100vh - 180px); overflow-y: auto; background-color: #fff; border-radius: 12px; border: 1px solid #e9ecef; }
    </style>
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
                <li class="active">
                    <a href="historial.php"><i class="fa-solid fa-comments me-2"></i> Historial CRM</a>
                </li>
                <li>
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
                <h2 style="font-weight: 700; color: var(--primary);">Historial de Conversaciones</h2>
                <span><i class="fa-regular fa-user-circle me-1"></i> <?php echo $_SESSION['admin_email']; ?></span>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                        <div class="card-header bg-white border-0 pt-3 pb-2">
                            <h6 class="mb-0 text-muted fw-bold">Sesiones Recientes</h6>
                        </div>
                        <div class="list-group list-group-flush session-list">
                            <?php foreach($sessions as $session): ?>
                            <a href="?session=<?php echo $session['session_id']; ?>" class="list-group-item list-group-item-action session-item p-3 <?php echo $active_session == $session['session_id'] ? 'active' : ''; ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><i class="fa-regular fa-user me-2"></i><?php echo htmlspecialchars($session['nombre'] ? $session['nombre'] : 'Usuario Anónimo'); ?></h6>
                                    <small class="text-muted"><?php echo date('d M H:i', strtotime($session['last_activity'] . ' UTC')); ?></small>
                                </div>
                                <p class="mb-1 text-muted small"><i class="fa-regular fa-message me-1"></i><?php echo $session['messages_count']; ?> mensajes</p>
                                <small class="text-muted">ID: <?php echo substr($session['session_id'], 0, 8); ?>...</small>
                            </a>
                            <?php endforeach; ?>
                            <?php if(count($sessions) == 0): ?>
                                <div class="p-4 text-center text-muted">No hay conversaciones registradas.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <?php if($active_session): ?>
                    <div class="chat-container p-4 shadow-sm">
                        <div class="text-center mb-4 pb-3 border-bottom">
                            <h6 class="text-muted">Conversación ID: <?php echo $active_session; ?></h6>
                        </div>
                        
                        <!-- Bot Initial Welcome Message -->
                        <?php 
                        // Obtener saludo inicial desde base de datos o fallback
                        $welcome_stmt = $pdo->query("SELECT value FROM settings WHERE key = 'welcome_message'");
                        $welcome_msg = $welcome_stmt ? $welcome_stmt->fetchColumn() : null;
                        if (!$welcome_msg) {
                            $welcome_msg = '¡Hola! Soy Sofía, tu asistente virtual de viajes de Amigos Sin Fronteras. Para brindarte una atención personalizada, cuéntame: ¿Cuál es tu nombre? ✈️🌎';
                        }
                        
                        $started_timestamp = count($chat_details) > 0 ? strtotime($chat_details[0]['created_at'] . ' UTC') : time();
                        $welcome_time = $started_timestamp - 10; // 10 segundos antes del primer mensaje
                        ?>
                        <div class="d-flex flex-column align-items-start mb-3">
                            <div class="chat-bubble chat-bot shadow-sm">
                                <?php echo nl2br(htmlspecialchars($welcome_msg)); ?>
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                IA <span class="text-primary">(Saludo Inicial)</span> &bull; <?php echo date('d M, H:i', $welcome_time); ?>
                            </small>
                        </div>

                        <?php foreach($chat_details as $chat): ?>
                            <!-- User Message -->
                            <div class="d-flex flex-column align-items-end mb-3">
                                <div class="chat-bubble chat-user shadow-sm">
                                    <?php echo htmlspecialchars($chat['user_message']); ?>
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;"><?php echo date('d M, H:i', strtotime($chat['created_at'] . ' UTC')); ?></small>
                            </div>
                            
                            <!-- Bot Message -->
                            <div class="d-flex flex-column align-items-start mb-3">
                                <div class="chat-bubble chat-bot shadow-sm <?php echo $chat['status'] == 'failed' ? 'bg-danger' : ''; ?>">
                                    <?php echo nl2br(htmlspecialchars($chat['bot_reply'])); ?>
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;">
                                    IA 
                                    <?php 
                                    if ($chat['status'] == 'failed') {
                                        echo '<span class="text-danger fw-bold">(No supo responder)</span>';
                                    } elseif ($chat['status'] == 'referred') {
                                        echo '<span class="text-success fw-bold">(Derivada a WhatsApp de Ventas 💰)</span>';
                                    } else {
                                        echo '<span class="text-primary">(Completada por IA)</span>';
                                    }
                                    ?>
                                    &bull; <?php echo date('d M, H:i', strtotime($chat['created_at'] . ' UTC')); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="card border-0 shadow-sm h-100 d-flex align-items-center justify-content-center text-muted">
                        <div class="text-center">
                            <i class="fa-regular fa-comments fa-3x mb-3"></i>
                            <h5>Selecciona una conversación para ver los detalles</h5>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
