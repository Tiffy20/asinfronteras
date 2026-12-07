<?php
session_start();
if(!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true){
    header("Location: index.php");
    exit;
}

require_once 'api/database.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_settings') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE key = ?");
            
            $fields = ['bot_name', 'welcome_message', 'system_prompt', 'callmebot_apikey'];
            foreach ($fields as $field) {
                if (isset($_POST[$field])) {
                    $stmt->execute([trim($_POST[$field]), $field]);
                }
            }
            
            // Handle API Key securely
            if (isset($_POST['api_key'])) {
                $submitted_key = trim($_POST['api_key']);
                if (strpos($submitted_key, '•') === false && !empty($submitted_key)) {
                    $encrypted_key = encrypt_api_key($submitted_key);
                    $stmt->execute([$encrypted_key, 'api_key']);
                }
            }
            
            $pdo->commit();
            $success_msg = "Configuración guardada correctamente.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Error al guardar configuración: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'save_single_social') {
        $network = trim($_POST['network']);
        $value = trim($_POST['value']);
        
        $key_map = [
            'facebook' => 'facebook_url',
            'instagram' => 'instagram_url',
            'whatsapp' => 'whatsapp_number',
            'email' => 'contact_email'
        ];
        
        if (isset($key_map[$network])) {
            $db_key = $key_map[$network];
            $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE key = ?");
            if ($stmt->execute([$value, $db_key])) {
                $success_msg = "Enlace de " . ucfirst($network) . " actualizado correctamente.";
            } else {
                $error_msg = "Error al actualizar el enlace.";
            }
        }
    }
}

// Obtener configuración actual
$settings_stmt = $pdo->query("SELECT * FROM settings");
$settings_rows = $settings_stmt->fetchAll();
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['key']] = $row['value'];
}

// Desencriptar API Key para enmascarado
$api_key_stored = $settings['api_key'] ?? '';
$decrypted_key = decrypt_api_key($api_key_stored);
if ($decrypted_key === false || empty($decrypted_key)) {
    $decrypted_key = $api_key_stored; // Fallback por si acaso no está encriptada
}

$masked_key = "";
if (!empty($decrypted_key)) {
    if (strlen($decrypted_key) > 8) {
        $masked_key = substr($decrypted_key, 0, 8) . str_repeat('•', strlen($decrypted_key) - 12) . substr($decrypted_key, -4);
    } else {
        $masked_key = str_repeat('•', strlen($decrypted_key));
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - Panel IA</title>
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
                <li>
                    <a href="entrenamiento.php"><i class="fa-solid fa-dumbbell me-2"></i> Entrenamiento</a>
                </li>
                <li class="active">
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
                <h2 style="font-weight: 700; color: var(--primary);">Configuración del Sistema</h2>
                <span><i class="fa-regular fa-user-circle me-1"></i> <?php echo $_SESSION['admin_email']; ?></span>
            </div>

            <?php if($success_msg): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle me-2"></i><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if($error_msg): ?>
                <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-8 mx-auto">
                    <!-- Tarjeta de Canales de Contacto y Redes Sociales Dinámicas -->
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-white border-0 pt-4 pb-0">
                            <h5 class="mb-0"><i class="fa-solid fa-share-nodes text-primary me-2"></i>Canales y Redes Sociales</h5>
                            <p class="text-muted small mt-2">Haz clic en cada icono para configurar o actualizar el enlace directo de forma dinámica.</p>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-around align-items-center py-3">
                                <!-- Facebook -->
                                <button class="btn btn-social-setup" data-network="facebook" data-url="<?php echo htmlspecialchars($settings['facebook_url'] ?? ''); ?>" data-bs-toggle="modal" data-bs-target="#socialModal">
                                    <div class="social-icon-wrapper facebook <?php echo !empty($settings['facebook_url']) ? 'active' : ''; ?>">
                                        <i class="fab fa-facebook-f"></i>
                                    </div>
                                    <span>Facebook</span>
                                </button>
                                
                                <!-- Instagram -->
                                <button class="btn btn-social-setup" data-network="instagram" data-url="<?php echo htmlspecialchars($settings['instagram_url'] ?? ''); ?>" data-bs-toggle="modal" data-bs-target="#socialModal">
                                    <div class="social-icon-wrapper instagram <?php echo !empty($settings['instagram_url']) ? 'active' : ''; ?>">
                                        <i class="fab fa-instagram"></i>
                                    </div>
                                    <span>Instagram</span>
                                </button>

                                <!-- WhatsApp -->
                                <button class="btn btn-social-setup" data-network="whatsapp" data-url="<?php echo htmlspecialchars($settings['whatsapp_number'] ?? ''); ?>" data-bs-toggle="modal" data-bs-target="#socialModal">
                                    <div class="social-icon-wrapper whatsapp <?php echo !empty($settings['whatsapp_number']) ? 'active' : ''; ?>">
                                        <i class="fab fa-whatsapp"></i>
                                    </div>
                                    <span>WhatsApp</span>
                                </button>

                                <!-- Correo -->
                                <button class="btn btn-social-setup" data-network="email" data-url="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>" data-bs-toggle="modal" data-bs-target="#socialModal">
                                    <div class="social-icon-wrapper email <?php echo !empty($settings['contact_email']) ? 'active' : ''; ?>">
                                        <i class="fa-solid fa-envelope"></i>
                                    </div>
                                    <span>Correo</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Ajustes Generales del Bot -->
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-white border-0 pt-4 pb-0">
                            <h5 class="mb-0"><i class="fa-solid fa-sliders text-primary me-2"></i>Ajustes del Chatbot</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="save_settings">
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Nombre del Bot:</label>
                                    <input type="text" name="bot_name" class="form-control" value="<?php echo htmlspecialchars($settings['bot_name'] ?? ''); ?>" required>
                                    <div class="form-text">El nombre con el que el bot se presentará a los clientes.</div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Saludo Inicial:</label>
                                    <input type="text" name="welcome_message" class="form-control" value="<?php echo htmlspecialchars($settings['welcome_message'] ?? ''); ?>" required>
                                    <div class="form-text">El mensaje de saludo que el bot enviará al iniciar la conversación.</div>
                                </div>
                                
                                <div class="mb-4">
                                      <label class="form-label fw-bold">CallMeBot API Key (WhatsApp):</label>
                                      <input type="text" name="callmebot_apikey" class="form-control" value="<?php echo htmlspecialchars($settings['callmebot_apikey'] ?? '123456'); ?>" required>
                                      <div class="form-text">Tu clave de API de CallMeBot para enviar notificaciones a tu WhatsApp. Si aún no la tienes, agrégalos a tus contactos y solicítala enviando el mensaje: <code>I allow callmebot to send me messages</code> a uno de los números oficiales activos del bot en WhatsApp: <strong>+34 644 26 33 77</strong>, <strong>+34 644 41 87 20</strong> o <strong>+34 698 28 89 73</strong>.</div>
                                  </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">OpenAI API Key:</label>
                                    <input type="password" name="api_key" class="form-control" value="<?php echo htmlspecialchars($masked_key); ?>" required>
                                    <div class="form-text">Tu clave de acceso a la API de OpenAI (comienza con sk-...). Se almacena encriptada de forma segura.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">System Prompt (Instrucciones base de la IA):</label>
                                    <textarea name="system_prompt" class="form-control" rows="8" required><?php echo htmlspecialchars($settings['system_prompt'] ?? ''); ?></textarea>
                                    <div class="form-text text-danger mt-2"><i class="fa-solid fa-triangle-exclamation me-1"></i><strong>Precaución:</strong> Modifica este texto solo si sabes lo que haces. Aquí se definen las reglas de comportamiento principales de la IA.</div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-save me-2"></i>Guardar Configuración</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Dinámico para Redes Sociales y Canales -->
    <div class="modal fade" id="socialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="socialForm">
                    <input type="hidden" name="action" value="save_single_social">
                    <input type="hidden" name="network" id="socialNetworkInput">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title" id="socialModalTitle">Configurar Enlace</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold" id="socialLabel">Enlace:</label>
                            <input type="text" name="value" id="socialValueInput" class="form-control" required>
                            <div class="form-text" id="socialHelp">Introduce el enlace o número.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.btn-social-setup').forEach(button => {
            button.addEventListener('click', function() {
                const network = this.getAttribute('data-network');
                const url = this.getAttribute('data-url');
                
                document.getElementById('socialNetworkInput').value = network;
                document.getElementById('socialValueInput').value = url;
                
                let title = '';
                let label = '';
                let help = '';
                let type = 'url';
                
                switch(network) {
                    case 'facebook':
                        title = 'Configurar Facebook';
                        label = 'Enlace a Facebook:';
                        help = 'Ej: https://www.facebook.com/Amigos-SIN-Fronteras';
                        break;
                    case 'instagram':
                        title = 'Configurar Instagram';
                        label = 'Enlace a Instagram:';
                        help = 'Ej: https://www.instagram.com/amigos.sinfronteras_';
                        break;
                    case 'whatsapp':
                        title = 'Configurar WhatsApp';
                        label = 'Número de WhatsApp:';
                        help = 'Ej: +52 442 785 3062';
                        type = 'text';
                        break;
                    case 'email':
                        title = 'Configurar Correo';
                        label = 'Dirección de correo:';
                        help = 'Ej: asinfronteras.travel@gmail.com';
                        type = 'email';
                        break;
                }
                
                document.getElementById('socialModalTitle').textContent = title;
                document.getElementById('socialLabel').textContent = label;
                document.getElementById('socialHelp').textContent = help;
                document.getElementById('socialValueInput').type = type;
            });
        });
    </script>
</body>
</html>
