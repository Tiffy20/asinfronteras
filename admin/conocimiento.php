<?php
session_start();
if(!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true){
    header("Location: index.php");
    exit;
}

require_once 'api/database.php';
require_once 'api/pdf_helper.php';
require_once 'api/scraper_helper.php';

// Manejar actualizaciones
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // A) Actualizar Descripción General
        if ($_POST['action'] === 'update_desc') {
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("UPDATE knowledge_base SET answer = ? WHERE type = 'description' AND question = 'general'");
            if ($stmt->execute([$desc])) {
                $success_msg = "Descripción general actualizada con éxito.";
            } else {
                $error_msg = "Error al actualizar la descripción.";
            }
        } 
        // B) Agregar FAQ manual
        elseif ($_POST['action'] === 'add_faq') {
            $question = trim($_POST['question']);
            $answer = trim($_POST['answer']);
            if (!empty($question) && !empty($answer)) {
                $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES ('faq', ?, ?)");
                if ($stmt->execute([$question, $answer])) {
                    $success_msg = "FAQ agregada con éxito.";
                } else {
                    $error_msg = "Error al agregar FAQ.";
                }
            } else {
                $error_msg = "Pregunta y respuesta son requeridas.";
            }
        } 
        // C) Editar FAQ manual
        elseif ($_POST['action'] === 'edit_faq') {
            $id = (int)$_POST['id'];
            $question = trim($_POST['question']);
            $answer = trim($_POST['answer']);
            if (!empty($question) && !empty($answer)) {
                $stmt = $pdo->prepare("UPDATE knowledge_base SET question = ?, answer = ? WHERE id = ? AND type = 'faq'");
                if ($stmt->execute([$question, $answer, $id])) {
                    $success_msg = "FAQ actualizada con éxito.";
                } else {
                    $error_msg = "Error al actualizar FAQ.";
                }
            } else {
                $error_msg = "Pregunta y respuesta son requeridas.";
            }
        } 
        // D) Eliminar cualquier elemento de la base de conocimientos (FAQ, documento, página web)
        elseif ($_POST['action'] === 'delete_item') {
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM knowledge_base WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success_msg = "Elemento eliminado de la base de conocimientos con éxito.";
            } else {
                $error_msg = "Error al eliminar el elemento.";
            }
        } 
        // E) Subir e indexar un documento (TXT o PDF)
        elseif ($_POST['action'] === 'upload_document') {
            if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['doc_file']['tmp_name'];
                $file_name = htmlspecialchars($_FILES['doc_file']['name']);
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                $extracted_text = '';
                if ($ext === 'txt' || $ext === 'md') {
                    $extracted_text = file_get_contents($file_tmp);
                } elseif ($ext === 'pdf') {
                    $extracted_text = extract_pdf_text($file_tmp);
                }
                
                if (!empty(trim($extracted_text))) {
                    // Guardar en la base de datos
                    $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES ('document', ?, ?)");
                    if ($stmt->execute([$file_name, $extracted_text])) {
                        $success_msg = "¡Documento '{$file_name}' procesado y aprendido por la IA correctamente!";
                    } else {
                        $error_msg = "Error al guardar el documento en la base de datos.";
                    }
                } else {
                    $error_msg = "No se pudo extraer texto legible de este archivo. Asegúrate de que no sea una imagen escaneada.";
                }
            } else {
                $error_msg = "Error al subir el archivo. Inténtalo de nuevo.";
            }
        } 
        // F) Estudiar y extraer información de una URL (Web Scraping)
        elseif ($_POST['action'] === 'scrape_url') {
            $url = trim($_POST['web_url']);
            if (!empty($url)) {
                $scraped_text = scrape_website_text($url);
                if ($scraped_text !== false && !empty($scraped_text)) {
                    // Guardar en la base de datos
                    $stmt = $pdo->prepare("INSERT INTO knowledge_base (type, question, answer) VALUES ('web_page', ?, ?)");
                    if ($stmt->execute([$url, $scraped_text])) {
                        $success_msg = "¡Página web '{$url}' estudiada y memorizada por la IA con éxito!";
                    } else {
                        $error_msg = "Error al guardar la página en la base de datos.";
                    }
                } else {
                    $error_msg = "No se pudo acceder o extraer texto informativo de la URL. Verifica que sea correcta y accesible.";
                }
            } else {
                $error_msg = "URL inválida.";
            }
        }
    }
}

// Obtener datos actuales
$desc_stmt = $pdo->query("SELECT answer FROM knowledge_base WHERE type = 'description' AND question = 'general'");
$current_desc = $desc_stmt->fetchColumn();

$faqs_stmt = $pdo->query("SELECT * FROM knowledge_base WHERE type = 'faq' ORDER BY id DESC");
$faqs = $faqs_stmt->fetchAll();

$docs_stmt = $pdo->query("SELECT * FROM knowledge_base WHERE type = 'document' ORDER BY id DESC");
$docs = $docs_stmt->fetchAll();

$pages_stmt = $pdo->query("SELECT * FROM knowledge_base WHERE type = 'web_page' ORDER BY id DESC");
$pages = $pages_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base de Datos (IA) - Panel IA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .nav-tabs .nav-link {
            color: var(--primary);
            font-weight: 600;
            border: none;
            border-bottom: 2px solid transparent;
            transition: 0.2s;
            padding: 12px 20px;
        }
        .nav-tabs .nav-link:hover {
            border-bottom-color: var(--teal-medium);
        }
        .nav-tabs .nav-link.active {
            color: var(--dark) !important;
            border-bottom: 2px solid var(--secondary) !important;
            background-color: transparent !important;
        }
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
                <li class="active">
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
                <h2 style="font-weight: 700; color: var(--primary);">Base de Datos del Chatbot</h2>
                <span><i class="fa-regular fa-user-circle me-1"></i> <?php echo $_SESSION['admin_email']; ?></span>
            </div>

            <?php if($success_msg): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if($error_msg): ?>
                <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="row">
                <!-- Columna Izquierda: Descripción General de la Agencia -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-white border-0 pt-4 pb-0">
                            <h5 class="mb-0"><i class="fa-solid fa-align-left text-primary me-2"></i>Descripción General</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_desc">
                                <div class="mb-3">
                                    <label class="form-label text-muted small">Esta información le da contexto básico a la IA sobre quiénes son, horarios, dirección, políticas generales y teléfonos.</label>
                                    <textarea name="description" class="form-control" rows="12" required><?php echo htmlspecialchars($current_desc); ?></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-save me-2"></i>Guardar Descripción</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Columna Derecha: Pestañas de Alimentación Dinámica -->
                <div class="col-md-8">
                    <div class="card border-0 shadow-sm mb-4 p-3" style="border-radius: 12px;">
                        <!-- Nav Tabs -->
                        <ul class="nav nav-tabs mb-4" id="kbTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="faqs-tab" data-bs-toggle="tab" data-bs-target="#faqs-content" type="button" role="tab">
                                    <i class="fa-solid fa-clipboard-question me-1"></i> FAQs Manuales
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="docs-tab" data-bs-toggle="tab" data-bs-target="#docs-content" type="button" role="tab">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Documentos (TXT/PDF)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="web-tab" data-bs-toggle="tab" data-bs-target="#web-content" type="button" role="tab">
                                    <i class="fa-solid fa-globe me-1"></i> Sitios Web
                                </button>
                            </li>
                        </ul>

                        <!-- Tab Contents -->
                        <div class="tab-content" id="kbTabsContent">
                            
                            <!-- PESTAÑA 1: FAQs -->
                            <div class="tab-pane fade show active" id="faqs-content" role="tabpanel">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0 text-muted fw-bold">Preguntas Frecuentes Estructuradas</h6>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addFaqModal">
                                        <i class="fa-solid fa-plus me-1"></i> Agregar FAQ
                                    </button>
                                </div>
                                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                    <table class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 40%">Pregunta</th>
                                                <th style="width: 50%">Respuesta de la IA</th>
                                                <th style="width: 10%">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($faqs as $faq): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($faq['question']); ?></strong></td>
                                                <td class="text-muted small"><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <button class="btn btn-sm btn-outline-primary btn-edit-faq" 
                                                                data-id="<?php echo $faq['id']; ?>" 
                                                                data-question="<?php echo htmlspecialchars($faq['question']); ?>" 
                                                                data-answer="<?php echo htmlspecialchars($faq['answer']); ?>" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editFaqModal">
                                                            <i class="fa-solid fa-pencil"></i>
                                                        </button>
                                                        <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar esta FAQ?');" style="display:inline;">
                                                            <input type="hidden" name="action" value="delete_item">
                                                            <input type="hidden" name="id" value="<?php echo $faq['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if(count($faqs) == 0): ?>
                                            <tr><td colspan="3" class="text-center text-muted">No hay preguntas frecuentes registradas.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- PESTAÑA 2: Documentos (TXT/PDF) -->
                            <div class="tab-pane fade" id="docs-content" role="tabpanel">
                                <h6 class="text-muted fw-bold mb-3">Subir Documentos e Itinerarios de Viaje</h6>
                                
                                <form method="POST" enctype="multipart/form-data" class="row g-3 mb-4 align-items-end border p-3 rounded bg-light">
                                    <input type="hidden" name="action" value="upload_document">
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold small text-muted">Selecciona un archivo (.txt, .md, .pdf):</label>
                                        <input type="file" name="doc_file" class="form-control" accept=".txt,.md,.pdf" required>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-upload me-1"></i> Subir y Memorizar</button>
                                    </div>
                                </form>

                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 35%">Documento</th>
                                                <th style="width: 55%">Texto Extraído (Vista Previa)</th>
                                                <th style="width: 10%">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($docs as $doc): ?>
                                            <tr>
                                                <td>
                                                    <strong class="text-dark">
                                                        <i class="fa-solid fa-file-pdf text-danger me-1"></i>
                                                        <?php echo htmlspecialchars($doc['question']); ?>
                                                    </strong>
                                                </td>
                                                <td class="text-muted small"><?php echo htmlspecialchars(substr($doc['answer'], 0, 150)) . '...'; ?></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este documento de la memoria de la IA?');" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete_item">
                                                        <input type="hidden" name="id" value="<?php echo $doc['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if(count($docs) == 0): ?>
                                            <tr><td colspan="3" class="text-center text-muted">No hay documentos cargados en la memoria de la IA.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- PESTAÑA 3: Sitios Web -->
                            <div class="tab-pane fade" id="web-content" role="tabpanel">
                                <h6 class="text-muted fw-bold mb-3">Estudiar Información desde Enlaces Web</h6>

                                <form method="POST" class="row g-3 mb-4 align-items-end border p-3 rounded bg-light">
                                    <input type="hidden" name="action" value="scrape_url">
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold small text-muted">Introduce la URL de tu página web a analizar:</label>
                                        <input type="url" name="web_url" class="form-control" placeholder="https://miagencia.com/tour-europa" required>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-spider me-1"></i> Analizar y Guardar</button>
                                    </div>
                                </form>

                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 35%">URL Estudiada</th>
                                                <th style="width: 55%">Contenido Extraído (Vista Previa)</th>
                                                <th style="width: 10%">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($pages as $page): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?php echo htmlspecialchars($page['question']); ?>" target="_blank" class="text-primary fw-semibold small">
                                                        <i class="fa-solid fa-globe me-1"></i>
                                                        <?php echo htmlspecialchars(substr($page['question'], 0, 40)) . (strlen($page['question']) > 40 ? '...' : ''); ?>
                                                    </a>
                                                </td>
                                                <td class="text-muted small"><?php echo htmlspecialchars(substr($page['answer'], 0, 150)) . '...'; ?></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar esta página web del conocimiento del bot?');" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete_item">
                                                        <input type="hidden" name="id" value="<?php echo $page['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if(count($pages) == 0): ?>
                                            <tr><td colspan="3" class="text-center text-muted">No hay páginas web en la memoria de la IA.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Agregar FAQ -->
    <div class="modal fade" id="addFaqModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title">Nueva Pregunta Frecuente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_faq">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Pregunta común de los clientes:</label>
                            <input type="text" name="question" class="form-control" placeholder="Ej. ¿Qué incluye el tour a Cancún?" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Respuesta que debe dar la IA:</label>
                            <textarea name="answer" class="form-control" rows="4" placeholder="Ej. El tour a Cancún incluye vuelos, hospedaje..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">Guardar FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar FAQ -->
    <div class="modal fade" id="editFaqModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title">Editar Pregunta Frecuente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_faq">
                        <input type="hidden" name="id" id="editFaqId">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Pregunta común de los clientes:</label>
                            <input type="text" name="question" id="editFaqQuestion" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Respuesta que debe dar la IA:</label>
                            <textarea name="answer" id="editFaqAnswer" class="form-control" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.btn-edit-faq').forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('editFaqId').value = this.getAttribute('data-id');
                document.getElementById('editFaqQuestion').value = this.getAttribute('data-question');
                document.getElementById('editFaqAnswer').value = this.getAttribute('data-answer');
            });
        });
    </script>
</body>
</html>
