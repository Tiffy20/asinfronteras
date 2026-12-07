<?php
session_start();
if(!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true){
    header("Location: index.php");
    exit;
}

require_once 'api/database.php';

$success_msg = '';
$error_msg = '';

// Manejar eliminación de lead
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_lead') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_msg = "Lead eliminado correctamente.";
    } else {
        $error_msg = "Error al eliminar el lead.";
    }
}

// Obtener lista de leads ordenados cronológicamente
$stmt = $pdo->query("SELECT * FROM leads ORDER BY created_at DESC");
$leads = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes y Leads - Panel IA</title>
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
                <li class="active">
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
                <h2 style="font-weight: 700; color: var(--primary);">Clientes y Leads Capturados</h2>
                <span><i class="fa-regular fa-user-circle me-1"></i> <?php echo $_SESSION['admin_email']; ?></span>
            </div>

            <p class="text-muted">Aquí se muestran los clientes calificados automáticamente por la IA. Haz clic en el botón de WhatsApp para contactarlos de inmediato.</p>

            <?php if($success_msg): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle me-2"></i><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if($error_msg): ?>
                <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mt-4 p-4" style="border-radius: 12px;">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Nombre</th>
                                <th>WhatsApp / Teléfono</th>
                                <th>Destino</th>
                                <th>Época / Fecha</th>
                                <th>Pasajeros</th>
                                <th>¿Viajó al Ext.?</th>
                                <th>Presupuesto</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leads as $lead): 
                                // Limpiar el número de teléfono quitando caracteres que no sean dígitos
                                $cleanPhone = preg_replace('/[^\d]/', '', $lead['whatsapp']);
                                // Si no empieza con código de país 52, y tiene 10 dígitos, añadir 521
                                if (strlen($cleanPhone) === 10) {
                                    $cleanPhone = '521' . $cleanPhone;
                                }
                            ?>
                            <tr>
                                <td><small class="text-muted"><?php echo date('d/M/Y H:i', strtotime($lead['created_at'] . ' UTC')); ?></small></td>
                                <td><strong><?php echo htmlspecialchars($lead['nombre']); ?></strong></td>
                                <td>
                                    <?php if (!empty($cleanPhone)): ?>
                                        <a href="https://wa.me/<?php echo $cleanPhone; ?>" target="_blank" class="btn btn-sm btn-success px-3" style="font-size: 0.85rem;">
                                            <i class="fa-brands fa-whatsapp me-1"></i> <?php echo htmlspecialchars($lead['whatsapp']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-dark p-2" style="font-size:0.85rem; border: 1px solid rgba(42, 88, 94, 0.15);"><?php echo htmlspecialchars($lead['destino']); ?></span></td>
                                <td><?php echo htmlspecialchars($lead['fecha']); ?></td>
                                <td class="text-center"><span class="badge rounded-pill bg-secondary px-3"><?php echo htmlspecialchars($lead['personas']); ?></span></td>
                                <td class="text-center">
                                    <?php if (stripos($lead['viajo_extranjero'], 'sí') !== false || stripos($lead['viajo_extranjero'], 'si') !== false): ?>
                                        <span class="badge bg-success">Sí</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong class="text-primary"><?php echo htmlspecialchars($lead['presupuesto']); ?></strong></td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="historial.php?session=<?php echo $lead['session_id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver chat completo">
                                            <i class="fa-solid fa-comments"></i>
                                        </a>
                                        <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este cliente del registro?');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_lead">
                                            <input type="hidden" name="id" value="<?php echo $lead['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($leads) === 0): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted p-5">
                                    <i class="fa-solid fa-user-tag fa-3x mb-3 opacity-50"></i>
                                    <h5>No hay clientes o leads registrados aún.</h5>
                                    <p class="small">Cuando la IA califique un cliente y lo derive a WhatsApp, aparecerá aquí.</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
