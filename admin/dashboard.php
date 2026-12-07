<?php
session_start();
if(!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true){
    header("Location: index.php");
    exit;
}

require_once 'api/database.php';

// Obtener estadísticas
$total_conversations = $pdo->query("SELECT COUNT(DISTINCT session_id) FROM chat_logs")->fetchColumn();
$total_messages = $pdo->query("SELECT COUNT(id) FROM chat_logs")->fetchColumn();
$failed_questions = $pdo->query("SELECT COUNT(id) FROM chat_logs WHERE status = 'failed'")->fetchColumn();
$total_faqs = $pdo->query("SELECT COUNT(id) FROM knowledge_base WHERE type = 'faq'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Panel IA Amigos sin Fronteras</title>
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
                <li class="active">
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
                <h2 style="font-weight: 700; color: var(--primary);">Bienvenido al Panel de Control</h2>
                <span><i class="fa-regular fa-user-circle me-1"></i> <?php echo $_SESSION['admin_email']; ?></span>
            </div>

            <p class="text-muted">Aquí tienes un resumen del rendimiento general de tu Chatbot.</p>

            <div class="row mt-4">
                <div class="col-md-3 mb-4">
                    <div class="card card-stat p-4">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1">Conversaciones</h6>
                                <h2 class="mb-0" style="color: var(--secondary);"><?php echo $total_conversations; ?></h2>
                            </div>
                            <div class="icon"><i class="fa-solid fa-users"></i></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card card-stat p-4">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1">Preguntas Respondidas</h6>
                                <h2 class="mb-0" style="color: var(--accent);"><?php echo $total_messages - $failed_questions; ?></h2>
                            </div>
                            <div class="icon"><i class="fa-solid fa-check-circle"></i></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-4">
                    <div class="card card-stat p-4" onclick="window.location.href='entrenamiento.php'" style="cursor:pointer; border-left: 4px solid var(--danger);">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1">Fallos de IA (Entrenar)</h6>
                                <h2 class="mb-0 text-danger"><?php echo $failed_questions; ?></h2>
                            </div>
                            <div class="icon"><i class="fa-solid fa-triangle-exclamation text-danger"></i></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-4">
                    <div class="card card-stat p-4">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1">Total FAQs Entrenadas</h6>
                                <h2 class="mb-0" style="color: var(--tertiary);"><?php echo $total_faqs; ?></h2>
                            </div>
                            <div class="icon"><i class="fa-solid fa-brain"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4 p-4" style="border-radius: 12px;">
                <h5 class="mb-3"><i class="fa-solid fa-lightbulb text-warning me-2"></i>¿Qué debo hacer hoy?</h5>
                <?php if($failed_questions > 0): ?>
                    <p>La IA ha detectado <strong><?php echo $failed_questions; ?> preguntas</strong> que los clientes hicieron y no supo responder porque no estaban en su base de datos.</p>
                    <a href="entrenamiento.php" class="btn btn-danger"><i class="fa-solid fa-dumbbell me-2"></i> Ir al Centro de Entrenamiento</a>
                <?php else: ?>
                    <p class="text-success"><i class="fa-solid fa-check me-2"></i> ¡Excelente! La Inteligencia Artificial ha podido responder a todas las preguntas de los clientes hasta el momento. No se requiere entrenamiento urgente.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
