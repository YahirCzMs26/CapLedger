<?php
/**
 * ============================================================================
 * PROYECTO: CAPLAGUER - SITIO WEB BLOCKCHAIN PARA GORRAS EXCLUSIVAS
 * ARCHIVO: admin.php (CONSOLA: EMISIÓN, TRANSFERENCIAS Y GESTIÓN DE ACCESOS)
 * ============================================================================
 * Esta vista provee la consola de administración con permisos exclusivos para:
 *  1. Control RBAC: Redirección inmediata de usuarios sin rol 'ADMIN' al catálogo.
 *  2. Registrar nuevas gorras coleccionables físicas en PostgreSQL.
 *  3. Ejecutar transferencias de custodia y registro de bloques (procesar_transferencia.php).
 *  4. Módulo de Gestión de Accesos: Alta y Baja de usuarios con hash BCrypt (password_hash).
 *  5. Visualización del libro mayor de bloques persistidos en PostgreSQL.
 * ============================================================================
 */
date_default_timezone_set('America/Mexico_City');

// SEGURIDAD: session_start() debe ejecutarse al inicio del script antes de enviar cualquier salida HTML.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================================
// PROTECCIÓN DE RUTA
// ============================================================================
// 1. Debe existir una sesión activa; si no, redirigir al login
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

// 2. Únicamente los usuarios con el rol 'ADMIN' pueden visualizar y ejecutar estas acciones.
if (!isset($_SESSION['rol']) || strtoupper($_SESSION['rol']) !== 'ADMIN') {
    header('Location: catalogo.php');
    exit;
}

require_once __DIR__ . '/formulario.php';

// Manejo de mensajes flash en sesión para notificaciones al operador
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// ============================================================================
// PROCESAMIENTO PROCEDURAL DE ACCIONES POST
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ------------------------------------------------------------------------
    // ACCIÓN 1: REGISTRAR NUEVA GORRA EXCLUSIVA EN EL CATÁLOGO
    // ------------------------------------------------------------------------
    if ($action === 'registrar_gorra') {
        $imagenInput = trim($_POST['imagen_url'] ?? '');
        $nuevaGorra = [
            'id'              => strtoupper(trim($_POST['id'] ?? '')),
            'modelo'          => trim($_POST['modelo'] ?? ''),
            'coleccion'       => trim($_POST['coleccion'] ?? ''),
            'nfc_uid'         => strtoupper(trim($_POST['nfc_uid'] ?? '')),
            'color_nombre'    => trim($_POST['color_nombre'] ?? ''),
            'color_hex'       => trim($_POST['color_hex'] ?? '#00daf3'),
            'imagen_url'      => !empty($imagenInput) ? $imagenInput : 'assets/img/gorra-0941.png',
            'estatus'         => $_POST['estatus'] ?? 'DISPONIBLE',
            'dueno_actual_id' => intval($_POST['dueno_actual_id'] ?? 1),
        ];

        if (!empty($nuevaGorra['id']) && !empty($nuevaGorra['modelo']) && !empty($nuevaGorra['nfc_uid'])) {
            // 1. Validar formato hexadecimal estricto XX:XX:XX:XX:XX
            if (!preg_match('/^([0-9A-F]{2}:){4}[0-9A-F]{2}$/', $nuevaGorra['nfc_uid'])) {
                $_SESSION['flash_error'] = "Formato de Chip NFC inválido. Debe ser hexadecimal de 5 pares (Ej: 04:9A:22:B1:FF).";
            } elseif (estaConectadoBD()) {
                // 2. Validar exclusividad del NFC antes de insertar
                $stmtNfc = $pdo->prepare("SELECT COUNT(*) FROM gorras WHERE UPPER(nfc_uid) = :nfc");
                $stmtNfc->execute([':nfc' => $nuevaGorra['nfc_uid']]);

                if ((int)$stmtNfc->fetchColumn() > 0) {
                    $_SESSION['flash_error'] = "Error: El Chip NFC '{$nuevaGorra['nfc_uid']}' ya está asignado a otra gorra en el sistema.";
                } else {
                    $exito = registrarGorra($pdo, $nuevaGorra);
                    if ($exito) {
                        $_SESSION['flash_success'] = "Gorra {$nuevaGorra['id']} registrada exitosamente.";
                    } else {
                        $_SESSION['flash_error'] = "Error al insertar la gorra en la base de datos (posible ID duplicado).";
                    }
                }
            } else {
                $_SESSION['flash_error'] = "No hay conexión con la base de datos para registrar la gorra.";
            }
        } else {
            $_SESSION['flash_error'] = "Por favor completa todos los campos obligatorios para registrar la gorra.";
        }
        header('Location: admin.php');
        exit;
    }
    // ------------------------------------------------------------------------
    // ACCIÓN 2: ALTA DE NUEVO USUARIO (GESTIÓN DE ACCESOS CON password_hash)
    // ------------------------------------------------------------------------
    if ($action === 'crear_usuario') {
        $nombre   = trim($_POST['nombre'] ?? '');
        $correo   = trim($_POST['correo'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $rol      = trim($_POST['rol'] ?? 'usuario');

        if (!empty($nombre) && !empty($correo) && !empty($password)) {
            if (mb_strlen($password, 'UTF-8') > 30) {
                $_SESSION['flash_error'] = "Error: La clave no puede tener más de 30 caracteres.";
            } else {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $tipoRol = (strtolower($rol) === 'admin') ? 'ADMIN' : 'COLECCIONISTA';
                $wallet = '0x' . strtoupper(substr(hash('sha256', $correo), 0, 4)) . '...' . strtoupper(substr(hash('sha256', $nombre . time()), 0, 4)) . ' (' . $nombre . ')';

                try {
                    $sql = "INSERT INTO duenos (nombre, correo, direccion_wallet, tipo, password)
                            VALUES (:nombre, :correo, :wallet, :tipo, :password)";
                    // SEGURIDAD: Uso de sentencias preparadas (prepare/execute) para evitar Inyección SQL.
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':nombre'   => $nombre,
                        ':correo'   => $correo,
                        ':wallet'   => $wallet,
                        ':tipo'     => $tipoRol,
                        ':password' => $passwordHash
                    ]);

                    $_SESSION['flash_success'] = "Usuario '{$nombre}' registrado exitosamente con rol '{$tipoRol}'.";
                } catch (PDOException $e) {
                    if ($e->getCode() == 23505) {
                        $_SESSION['flash_error'] = "Error: El correo '{$correo}' ya se encuentra registrado en el sistema.";
                    } else {
                        $_SESSION['flash_error'] = "Error al insertar en la base de datos: " . $e->getMessage();
                    }
                }
            }
        } else {
            $_SESSION['flash_error'] = "Por favor completa todos los campos requeridos para dar de alta al usuario.";
        }
        header('Location: admin.php');
        exit;
    }

    // ------------------------------------------------------------------------
    // ACCIÓN 3: BAJA DE USUARIO
    // ------------------------------------------------------------------------
    if ($action === 'eliminar_usuario') {
        $idEliminar   = intval($_POST['id_dueno'] ?? 0);
        $idSesion     = intval($_SESSION['usuario_id'] ?? 0);
        $correoSesion = strtolower(trim($_SESSION['usuario_correo'] ?? ''));
        $nombreSesion = strtolower(trim($_SESSION['usuario'] ?? ''));

        $stmtTarget = $pdo->prepare("SELECT * FROM duenos WHERE id_dueno = :id");
        $stmtTarget->execute([':id' => $idEliminar]);
        $targetUser = $stmtTarget->fetch();

        if (!$targetUser) {
            $_SESSION['flash_error'] = "El usuario seleccionado no existe en la base de datos.";
        }
        elseif ($idEliminar === $idSesion || 
                ($correoSesion !== '' && strtolower($targetUser['correo']) === $correoSesion) ||
                ($nombreSesion !== '' && strtolower($targetUser['nombre']) === $nombreSesion)) {
            $_SESSION['flash_error'] = "Operación denegada: No puedes eliminar tu propia cuenta en sesión activa.";
        } else {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM gorras WHERE dueno_actual_id = :id");
            $stmtCheck->execute([':id' => $idEliminar]);
            $gorrasAsociadas = (int)$stmtCheck->fetchColumn();

            if ($gorrasAsociadas > 0) {
                $_SESSION['flash_error'] = "No se puede eliminar al usuario #{$idEliminar} ({$targetUser['nombre']}) porque tiene {$gorrasAsociadas} gorra(s) asignada(s) bajo su custodia.";
            } else {
                $stmtDel = $pdo->prepare("DELETE FROM duenos WHERE id_dueno = :id");
                $stmtDel->execute([':id' => $idEliminar]);
                $_SESSION['flash_success'] = "Usuario #{$idEliminar} ({$targetUser['nombre']}) eliminado permanentemente.";
            }
        }
        header('Location: admin.php');
        exit;
    }
}

// Consultas base para alimentar los selectores y tablas
$gorras = obtenerGorras($pdo, 'ALL', '');
$duenos = obtenerDuenos($pdo);
$todosBloques = obtenerTodosLosBloques($pdo);
$ultimoBloque = obtenerUltimoBloque($pdo);
$ultimoHash = $ultimoBloque ? $ultimoBloque['hash_bloque'] : '0000000000000000000000000000000000000000000000000000000000000000';
$siguienteIdBloque = 'BLK-2024-' . str_pad((string)(count($todosBloques) + 1), 5, '0', STR_PAD_LEFT);

$pageTitle = "CapLaguer - Consola";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container-fluid px-lg-4 py-4">

    <!-- INFORMACIÓN DE ESTADO DE BASE DE DATOS -->
    <?php if (estaConectadoBD()): ?>
        <div class="alert alert-success border-success-subtle d-flex align-items-center gap-2 small mb-4 shadow-sm" role="alert">
            <i class="bi bi-database-check fs-5 text-success"></i>
            <div>
                <!-- SEGURIDAD: htmlspecialchars() convierte caracteres especiales en texto plano para evitar ataques XSS. -->
                <strong>Base de Datos Conectada:</strong> <code><?php echo htmlspecialchars($db_name, ENT_QUOTES, 'UTF-8'); ?></code> enlazada con éxito.
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning border-warning-subtle d-flex align-items-center gap-2 small mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
            <div>
                <strong>Servidor Desconectado:</strong> <?php echo htmlspecialchars($db_error_message ?? 'Sin conexión', ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- NOTIFICACIONES FLASH -->
     <?php if ($flashSuccess): ?>
    <div class="alert alert-success border-success alert-dismissible fade show d-flex align-items-center gap-2 font-monospace small bloque-recien-minado" role="alert">
        <i class="bi bi-patch-check-fill fs-4 text-success sello-minado"></i>
        <div class="flex-grow-1">
            <span class="badge bg-success text-dark fw-bold me-1 sello-minado">BLOQUE SELLADO</span>
            <?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-danger border-danger-subtle alert-dismissible fade show d-flex align-items-center gap-2 font-monospace small" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
            <div class="flex-grow-1"><?php echo htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- CABECERA DE LA CONSOLA -->
    <div class="card border-secondary-subtle mb-4">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="card-title text-white fw-bold h3 mb-1">Consola</h2>
                <p class="card-text text-secondary small mb-0">
                    Administración de transferencias, catálogo de gorras exclusivas y gestión de usuarios.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="catalogo.php" class="btn btn-outline-secondary font-monospace btn-sm">
                    <i class="bi bi-eye me-1"></i> Ver Catálogo Público
                </a>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 2: FORMULARIO DE TRANSFERENCIA Y VISTA PREVIA -->
    <div class="row g-4 mb-4">
        <!-- COLUMNA IZQUIERDA: FORMULARIO DE TRANSFERENCIA -->
        <div class="col-12 col-lg-7">
            <div class="card border-secondary-subtle h-100 shadow-sm">
                <div class="card-header bg-dark border-secondary-subtle py-3 d-flex justify-content-between align-items-center">
                    <span class="text-info font-monospace small fw-bold text-uppercase">
                        <i class="bi bi-arrow-left-right me-1"></i> Registro de Transferencia
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary font-monospace">REGISTRO INMUTABLE</span>
                </div>

                <div class="card-body p-4">
                    <form id="formTransferencia" method="POST" action="procesar_transferencia.php">
                        <input type="hidden" id="nonce_minado" name="nonce_minado" value="">
                        <input type="hidden" id="hash_minado" name="hash_minado" value="">
                        <!-- ID Bloque y Estampado de Tiempo -->
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-secondary font-monospace text-uppercase">ID Bloque (Autogenerado)</label>
                                <input type="text" class="form-control bg-dark border-secondary-subtle text-info font-monospace small" 
                                       id="txBlockId" name="block_id" value="<?php echo htmlspecialchars($siguienteIdBloque, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-secondary font-monospace text-uppercase">Estampado de Tiempo (UTC)</label>
                                <input type="text" class="form-control bg-dark border-secondary-subtle text-secondary font-monospace small" 
                                       id="txTimestamp" name="timestamp" value="<?php echo gmdate('Y-m-d\TH:i:s\Z'); ?>" readonly>
                            </div>
                        </div>

                        <!-- Selector de Gorra Coleccionable -->
                        <div class="mb-3">
                            <label for="txCapSelect" class="form-label small text-secondary font-monospace text-uppercase">
                                Gorra Coleccionable *
                            </label>
                            <select class="form-select bg-dark border-secondary-subtle text-light font-monospace small" 
                                    id="txCapSelect" name="gorra_id" required onchange="alCambiarGorra()">
                                <?php foreach ($gorras as $g): ?>
                                    <option value="<?php echo htmlspecialchars($g['id'], ENT_QUOTES, 'UTF-8'); ?>" 
                                            data-owner="<?php echo htmlspecialchars($g['dueno_actual'] ?? $g['nombre_dueno'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-status="<?php echo htmlspecialchars($g['estatus'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($g['id'] . ' - ' . $g['modelo'] . ' (' . $g['estatus'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                        <?php if ($g['estatus'] === 'BLOQUEADA') echo ' [BLOQUEADA]'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="small font-monospace mt-1" id="txCapStatusHint"></div>
                        </div>

                        <!-- Dueño Anterior y Nuevo Dueño -->
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small text-secondary font-monospace text-uppercase">Dueño Anterior</label>
                                <input type="text" class="form-control bg-dark border-secondary-subtle text-secondary font-monospace small" 
                                       id="txPrevOwner" name="due_ant" readonly>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="txNewOwner" class="form-label small text-info font-monospace text-uppercase">Nuevo Dueño *</label>
                                <select class="form-select bg-dark border-secondary-subtle text-light font-monospace small" 
                                        id="txNewOwner" name="due_act" required onchange="actualizarJsonCanonica()">
                                    <option value="" disabled selected>-- Selecciona un usuario o administrador --</option>
                                    <?php foreach ($duenos as $d): ?>
                                        <?php 
                                            $rolEtiqueta = (strtoupper($d['tipo']) === 'ADMIN') ? 'ADMIN' : 'USUARIO';
                                            // Se envía la dirección wallet (que ya incluye el nombre) para mantener el mismo formato que Dueño Anterior
                                            $valorCustodio = !empty($d['direccion_wallet']) ? $d['direccion_wallet'] : $d['nombre'];
                                        ?>
                                        <option value="<?php echo htmlspecialchars($valorCustodio, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($d['nombre'] . ' [' . $rolEtiqueta . ']', ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Importe de Transferencia y Moneda -->
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label small text-secondary font-monospace text-uppercase">Importe de Transferencia</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary-subtle text-secondary">$</span>
                                    <input type="number" step="0.01" min="0" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                           id="txCost" name="costo" value="450.00" oninput="actualizarJsonCanonica()">
                                </div>
                            </div>
                            <div class="col-5">
                                <label class="form-label small text-secondary font-monospace text-uppercase">Moneda</label>
                                <select class="form-select bg-dark border-secondary-subtle text-light font-monospace small" 
                                        id="txCurrency" name="divisa" onchange="actualizarJsonCanonica()">
                                    <option value="MXN" selected>Pesos Mexicanos (MXN)</option>
                                    <option value="USD">Dólares (USD)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Hash Anterior -->
                        <div class="mb-4">
                            <label class="form-label small text-secondary font-monospace text-uppercase">
                                Hash Anterior (Puntero al Último Bloque)
                            </label>
                            <input type="text" class="form-control bg-dark border-secondary-subtle text-success font-monospace small text-truncate" 
                                   id="txPrevHash" name="hash_anterior" value="<?php echo htmlspecialchars($ultimoHash, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                        </div>

                        <!-- Botón de Envío -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-info font-monospace fw-bold py-2" id="btnMinarEnServidor">
                                <i class="bi bi-cpu-fill me-1"></i> Minar Bloque y Registrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: VISTA PREVIA DE DATOS DE LA TRANSFERENCIA -->
        <div class="col-12 col-lg-5">
            <div class="card border-secondary-subtle h-100 shadow-sm">
                <div class="card-header bg-dark border-secondary-subtle py-3 d-flex justify-content-between align-items-center">
                    <span class="text-warning font-monospace small fw-bold text-uppercase">
                        <i class="bi bi-filetype-json me-1"></i> Estructura de la Transacción
                    </span>
                    <span class="badge bg-dark border border-secondary-subtle text-secondary font-monospace small">VISTA PREVIA</span>
                </div>
                <div class="card-body p-3 bg-black d-flex flex-column gap-3">
                    <pre class="mb-0 text-info font-monospace small flex-grow-1" id="jsonPreview" style="min-height: 180px; max-height: 260px; overflow-y: auto;">Generando estructura JSON...</pre>

                    <!-- VISUALIZADOR DE PRUEBA DE TRABAJO (PoW) EN VIVO (DIFICULTAD FIJA 0000) -->
                    <div id="powVisualizerPanel" class="rounded border border-secondary-subtle bg-dark p-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-2 mb-3 border-bottom border-secondary-subtle">
                            <span class="text-info font-monospace small fw-bold text-uppercase">
                                <i class="bi bi-cpu-fill me-1"></i> Prueba de Trabajo (PoW) en Vivo
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-black border border-info-subtle text-info font-monospace">
                                    Objetivo: 0000... (4 ceros)
                                </span>
                                <span class="badge bg-secondary-subtle text-secondary font-monospace" id="powStatusBadge">
                                    EN ESPERA
                                </span>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="p-2 rounded bg-black border border-secondary-subtle">
                                    <div class="text-secondary font-monospace text-uppercase" style="font-size: 0.68rem;">Nonce Actual</div>
                                    <div class="fs-5 fw-bold text-info font-monospace" id="powNonceValor">0</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded bg-black border border-secondary-subtle">
                                    <div class="text-secondary font-monospace text-uppercase" style="font-size: 0.68rem;">Tiempo Transcurrido</div>
                                    <div class="fs-5 fw-bold text-warning font-monospace" id="powTiempoValor">0.000 s</div>
                                </div>
                            </div>
                        </div>

                        <div class="p-2 rounded bg-black border border-secondary-subtle">
                            <div class="text-secondary font-monospace text-uppercase mb-1" style="font-size: 0.68rem;">
                                Hash SHA-256 en Tiempo Real
                            </div>
                            <div class="font-monospace small text-break" id="powHashDisplay">
                                <span class="text-secondary">Presiona "Minar Bloque y Registrar" para iniciar la prueba de trabajo...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 3: FORMULARIO COLAPSABLE PARA REGISTRAR NUEVA GORRA EXCLUSIVA -->
    <div class="card border-secondary-subtle my-4 shadow-sm">
        <div class="card-header bg-dark border-secondary-subtle py-3 d-flex justify-content-between align-items-center">
            <span class="text-white font-monospace fw-bold small text-uppercase">
                <i class="bi bi-plus-circle-fill text-info me-2"></i> Registrar Nueva Gorra Exclusiva en el Catálogo
            </span>
            <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNuevaGorra">
                <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar 
            </button>
        </div>
        <div class="collapse" id="collapseNuevaGorra">
            <div class="card-body p-4">
               <form method="POST" action="admin.php" id="formRegistrarGorra">
                    <input type="hidden" name="action" value="registrar_gorra">
                    <div class="row g-3">
                        <!-- ID de Gorra -->
                        <div class="col-12 col-md-3">
                            <label class="form-label small text-secondary font-monospace text-uppercase">ID de Gorra *</label>
                            <input type="text" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                   name="id" required>
                            <div class="form-text text-secondary font-monospace" style="font-size: 0.72rem;">
                                Ej: GORRA-3040
                            </div>
                        </div>

                        <!-- Modelo de Diseño -->
                        <div class="col-12 col-md-5">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Modelo de Diseño *</label>
                            <input type="text" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                   name="modelo" required>
                            <div class="form-text text-secondary font-monospace" style="font-size: 0.72rem;">
                                Ej: Apex Shadow CyberFitted 7 1/2
                            </div>
                        </div>

                        <!-- Colección o Vault -->
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Colección o Vault *</label>
                            <input type="text" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                   name="coleccion" required>
                            <div class="form-text text-secondary font-monospace" style="font-size: 0.72rem;">
                                Ej: NeoTokyo Capsule 2024
                            </div>
                        </div>

                        <!-- Chip NFC Físico (UID) con máscara estricta y validación de exclusividad -->
                        <div class="col-12 col-md-4">
                            <label for="inputNfcUid" class="form-label small text-secondary font-monospace text-uppercase">Chip NFC Físico (UID) *</label>
                            <input type="text" id="inputNfcUid" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                   name="nfc_uid" maxlength="14" pattern="^([0-9A-Fa-f]{2}:){4}[0-9A-Fa-f]{2}$" 
                                   title="Formato hexadecimal requerido: XX:XX:XX:XX:XX (ej. 04:9A:22:B1:FF)" required autocomplete="off">
                            <div class="form-text text-secondary font-monospace" id="nfcHelpText" style="font-size: 0.72rem;">
                                Ej: 04:9A:22:B1:FF (Solo hexadecimal 0-9, A-F)
                            </div>
                        </div>

                        <!-- Nombre del Color -->
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Nombre del Color</label>
                            <input type="text" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                   name="color_nombre">
                            <div class="form-text text-secondary font-monospace" style="font-size: 0.72rem;">
                                Ej: Verde Claro
                            </div>
                        </div>

                        <!-- Código Hex Color -->
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Código Hex Color</label>
                            <input type="color" class="form-control form-control-color bg-dark border-secondary-subtle w-100" 
                                   name="color_hex" value="#00daf3" title="Elige un color representativo">
                        </div>

                        <!-- Ruta de Imagen -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Ruta de Imagen</label>
                            <input type="text" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                                   name="imagen_url">
                            <div class="form-text text-secondary font-monospace" style="font-size: 0.72rem;">
                                Ej: assets/img/gorra-0941.png (Debes agregar la imagen a la carpeta assets &gt; img)
                            </div>
                        </div>

                        <!-- Estatus Inicial -->
                        <div class="col-12 col-md-3">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Estatus Inicial</label>
                            <select class="form-select bg-dark border-secondary-subtle text-light font-monospace small" name="estatus">
                                <option value="DISPONIBLE" selected>DISPONIBLE</option>
                                <option value="ASIGNADA">ASIGNADA</option>
                                <option value="BLOQUEADA">BLOQUEADA</option>
                            </select>
                        </div>

                        <!-- Custodio Inicial -->
                        <div class="col-12 col-md-3">
                            <label class="form-label small text-secondary font-monospace text-uppercase">Custodio Inicial</label>
                            <select class="form-select bg-dark border-secondary-subtle text-light font-monospace small" name="dueno_actual_id">
                                <?php foreach ($duenos as $d): ?>
                                    <?php $rolEtiqueta = (strtoupper($d['tipo']) === 'ADMIN') ? 'ADMIN' : 'USUARIO'; ?>
                                    <option value="<?php echo htmlspecialchars($d['id_dueno'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($d['nombre'] . ' [' . $rolEtiqueta . ']', ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Botón Guardar -->
                        <div class="col-12 text-end mt-4">
                            <button type="submit" id="btnGuardarGorra" class="btn btn-info font-monospace fw-bold">
                                <i class="bi bi-save me-1"></i> Guardar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 4: CONSULTAR GORRAS EXISTENTES (COLAPSABLE NATIVO BOOTSTRAP 5) -->
    <div class="card border-secondary-subtle my-4 shadow-sm">
        <div class="card-header bg-dark border-secondary-subtle py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="text-white font-monospace fw-bold small text-uppercase">
                    <i class="bi bi-grid-3x3 text-info me-2"></i> Gorras Existentes en el Catálogo
                </span>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">TOTAL GORRAS: <?php echo count($gorras); ?></span>
            </div>
            <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGorrasAdmin" aria-expanded="true">
                <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar
            </button>
        </div>
        <div class="collapse show" id="collapseGorrasAdmin">
            <!-- Barra de búsqueda simple para Gorras Existentes -->
            <div class="p-3 bg-dark border-bottom border-secondary-subtle">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-dark border-secondary-subtle text-secondary">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="buscarGorras" class="form-control bg-dark border-secondary-subtle text-light font-monospace" 
                           placeholder="Buscar gorras (por ID, modelo, colección, chip NFC, color, estatus, dueño)...">
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 font-monospace small align-middle" id="tablaGorrasAdmin">
                        <thead>
                            <tr class="border-secondary-subtle text-secondary text-uppercase" style="font-size: 0.72rem;">
                                <th>ID</th>
                                <th>Modelo</th>
                                <th>Colección</th>
                                <th>Chip NFC</th>
                                <th>Color</th>
                                <th>Estatus</th>
                                <th>Custodio Actual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($gorras as $cg): ?>
                                <tr class="border-secondary-subtle">
                                    <td><span class="badge bg-info-subtle text-info fw-bold"><?php echo htmlspecialchars($cg['id'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td class="text-white fw-bold"><?php echo htmlspecialchars($cg['modelo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-secondary"><?php echo htmlspecialchars($cg['coleccion'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><code><?php echo htmlspecialchars($cg['nfc_uid'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                                    <td>
                                        <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background-color: <?php echo htmlspecialchars($cg['color_hex'], ENT_QUOTES, 'UTF-8'); ?>;"></span>
                                        <?php echo htmlspecialchars($cg['color_nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo ($cg['estatus'] === 'DISPONIBLE' ? 'bg-success' : ($cg['estatus'] === 'ASIGNADA' ? 'bg-info text-dark' : 'bg-danger')); ?>">
                                            <?php echo htmlspecialchars($cg['estatus'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                    <td class="text-truncate text-secondary" style="max-width: 160px;" title="<?php echo htmlspecialchars($cg['dueno_actual'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($cg['dueno_actual'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 5: LIBRO MAYOR DE BLOQUES PERSISTIDOS (CON BÚSQUEDA EN VIVO Y MOSTRAR/OCULTAR) -->
    <div class="card border-secondary-subtle my-4 shadow-sm">
        <div class="card-header bg-dark border-secondary-subtle py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="text-white font-monospace fw-bold small text-uppercase">
                    <i class="bi bi-link-45deg text-info me-2"></i> Libro Mayor
                </span>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">TOTAL BLOQUES: <?php echo count($todosBloques); ?></span>
            </div>
            <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseLibroMayor" aria-expanded="true">
                <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar
            </button>
        </div>

        <div class="collapse show" id="collapseLibroMayor">
            <!-- Barra de búsqueda simple para Libro Mayor -->
            <div class="p-3 bg-dark border-bottom border-secondary-subtle">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-dark border-secondary-subtle text-secondary">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="buscarLibroMayor" class="form-control bg-dark border-secondary-subtle text-light font-monospace" 
                           placeholder="Buscar en Libro Mayor (por Nonce, ID bloque, gorra, custodio, hash...)...">
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 font-monospace small align-middle" id="tablaLibroMayor">
                        <thead>
                            <tr class="border-secondary-subtle text-secondary text-uppercase" style="font-size: 0.72rem;">
                                <th>ID Bloque</th>
                                <th>Gorra</th>
                                <th>Dueño Anterior</th>
                                <th>Nuevo Dueño</th>
                                <th>Valor Traspaso</th>
                                <th>Nonce</th>
                                <th>Hash del Bloque</th>
                            </tr>
                        </thead>
                        <tbody>
    <?php foreach ($todosBloques as $index => $b): ?>
        <?php $esRecienMinado = ($index === 0 && !empty($flashSuccess)); ?>
        <tr class="border-secondary-subtle <?php echo $esRecienMinado ? 'bloque-recien-minado' : ''; ?>">
            <td>
                <span class="badge bg-info-subtle text-info fw-bold <?php echo $esRecienMinado ? 'sello-minado' : ''; ?>">
                    <?php echo htmlspecialchars($b['id_bloque'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <?php if ($esRecienMinado): ?>
                    <span class="badge bg-success text-dark ms-1 sello-minado" style="font-size: 0.65rem;">
                        <i class="bi bi-patch-check-fill me-1"></i>SELLADO
                    </span>
                <?php endif; ?>
            </td>
            <td>
                <span class="badge bg-dark border border-secondary-subtle text-light"><?php echo htmlspecialchars($b['gorra_id'], ENT_QUOTES, 'UTF-8'); ?></span>
            </td>
            <td class="text-truncate text-secondary" style="max-width: 150px;" title="<?php echo htmlspecialchars($b['due_ant'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($b['due_ant'], ENT_QUOTES, 'UTF-8'); ?>
            </td>
            <td class="text-truncate text-white fw-bold" style="max-width: 150px;" title="<?php echo htmlspecialchars($b['due_act'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($b['due_act'], ENT_QUOTES, 'UTF-8'); ?>
            </td>
            <td class="text-warning">
                $<?php echo number_format((float)$b['costo'], 2); ?> <?php echo htmlspecialchars($b['divisa'], ENT_QUOTES, 'UTF-8'); ?>
            </td>
            <td class="text-info"><?php echo htmlspecialchars($b['nonce'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-success text-truncate d-inline-block" style="max-width: 170px;" title="<?php echo htmlspecialchars($b['hash_bloque'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($b['hash_bloque'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm py-0 px-1"
                            title="Copiar Hash SHA-256"
                            onclick="copiarHash('<?php echo htmlspecialchars($b['hash_bloque'], ENT_QUOTES, 'UTF-8'); ?>', this)">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
</tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 6: GESTIÓN DE USUARIOS (COLAPSABLE Y CON BÚSQUEDA EN VIVO) -->
    <div class="card border-secondary-subtle my-4 shadow-sm" id="seccionGestionAccesos">
        <div class="card-header bg-dark border-secondary-subtle py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="text-white font-monospace fw-bold small text-uppercase">
                    <i class="bi bi-people-fill text-info me-2"></i> Gestión de Usuarios
                </span>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">TOTAL USUARIOS: <?php echo count($duenos); ?></span>
            </div>
            <!-- Botón para disparar el Modal de Alta y Botón Mostrar/Ocultar -->
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-info btn-sm font-monospace fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoUsuario">
                    <i class="bi bi-person-plus-fill me-1"></i> Agregar Nuevo Usuario
                </button>
                <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseUsuarios" aria-expanded="true">
                    <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar
                </button>
            </div>
        </div>

        <div class="collapse show" id="collapseUsuarios">
            <!-- Barra de búsqueda simple para Gestión de Usuarios -->
            <div class="p-3 bg-dark border-bottom border-secondary-subtle">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-dark border-secondary-subtle text-secondary">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="buscarUsuarios" class="form-control bg-dark border-secondary-subtle text-light font-monospace" 
                           placeholder="Buscar usuarios (por nombre, correo, rol, wallet, fecha...)...">
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 font-monospace small align-middle" id="tablaUsuarios">
                        <thead>
                            <tr class="border-secondary-subtle text-secondary text-uppercase" style="font-size: 0.72rem;">
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Correo Electrónico</th>
                                <th>Rol Asignado</th>
                                <th>Dirección Wallet</th>
                                <th>Fecha Alta</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($duenos as $u): ?>
                                <?php
                                $esMismoUsuario = (isset($_SESSION['usuario_id']) && (int)$_SESSION['usuario_id'] === (int)$u['id_dueno'])
                                               || (isset($_SESSION['usuario_correo']) && strtolower($_SESSION['usuario_correo']) === strtolower($u['correo'] ?? ''))
                                               || (isset($_SESSION['usuario']) && strtolower($_SESSION['usuario']) === strtolower($u['nombre']));
                                ?>
                                <tr class="border-secondary-subtle">
                                    <td>
                                        <span class="badge bg-dark border border-secondary-subtle text-info">#<?php echo htmlspecialchars($u['id_dueno'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td class="text-white fw-bold">
                                        <?php echo htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                        <?php if ($esMismoUsuario): ?>
                                            <span class="badge bg-success-subtle text-success ms-1 font-monospace" style="font-size: 0.65rem;">(Tu Sesión)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-secondary">
                                        <?php echo htmlspecialchars($u['correo'] ?? 'Sin correo', ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td>
                                        <?php if (strtoupper($u['tipo']) === 'ADMIN'): ?>
                                            <span class="badge bg-info text-dark fw-bold"><i class="bi bi-shield-check me-1"></i>ADMIN</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-light fw-medium"><i class="bi bi-person me-1"></i>USUARIO</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-secondary text-truncate" style="max-width: 180px;" title="<?php echo htmlspecialchars($u['direccion_wallet'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <code><?php echo htmlspecialchars($u['direccion_wallet'], ENT_QUOTES, 'UTF-8'); ?></code>
                                    </td>
                                    <td class="text-secondary small">
                                        <?php echo isset($u['fecha_registro']) ? htmlspecialchars(substr($u['fecha_registro'], 0, 16), ENT_QUOTES, 'UTF-8') : 'N/A'; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($esMismoUsuario): ?>
                                            <button type="button" class="btn btn-secondary btn-sm font-monospace" disabled title="No puedes eliminar tu propia cuenta en sesión activa">
                                                <i class="bi bi-shield-lock-fill me-1"></i> En Uso
                                            </button>
                                        <?php else: ?>
                                            <form method="POST" action="admin.php" class="d-inline" onsubmit="return confirm('¿Confirmas la eliminación del usuario #<?php echo htmlspecialchars($u['id_dueno'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars(addslashes($u['nombre']), ENT_QUOTES, 'UTF-8'); ?>)?');">
                                                <input type="hidden" name="action" value="eliminar_usuario">
                                                <input type="hidden" name="id_dueno" value="<?php echo htmlspecialchars($u['id_dueno'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="btn btn-danger btn-sm font-monospace">
                                                    <i class="bi bi-trash3-fill me-1"></i> Eliminar
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</main>

<!-- MODAL NATIVO DE BOOTSTRAP 5: FORMULARIO DE ALTA DE NUEVO USUARIO -->
<div class="modal fade" id="modalNuevoUsuario" tabindex="-1" aria-labelledby="modalNuevoUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark border border-secondary-subtle shadow-lg">
            <div class="modal-header border-secondary-subtle py-3">
                <h5 class="modal-title text-white font-monospace" id="modalNuevoUsuarioLabel">
                    <i class="bi bi-person-plus-fill text-info me-2"></i> Alta de Nuevo Usuario
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admin.php">
                <input type="hidden" name="action" value="crear_usuario">
                <div class="modal-body p-4">
                    <!-- Campo Nombre -->
                    <div class="mb-3">
                        <label class="form-label small text-secondary font-monospace text-uppercase">Nombre Completo *</label>
                        <input type="text" name="nombre" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                               placeholder="Ej: Ana Valenzuela" required autocomplete="off">
                    </div>

                    <!-- Campo Correo -->
                    <div class="mb-3">
                        <label class="form-label small text-secondary font-monospace text-uppercase">Correo Electrónico *</label>
                        <input type="email" name="correo" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                               placeholder="ana@caplaguer.io" required autocomplete="off">
                    </div>

                    <!-- Campo Contraseña -->
                    <div class="mb-3">
                        <label class="form-label small text-secondary font-monospace text-uppercase">Clave *</label>
                        <input type="password" name="password" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                               placeholder="••••••••"  maxlength="30"required autocomplete="new-password">
                        <div class="form-text text-secondary font-monospace" style="font-size: 0.72rem;">
                            Máximo 30 caracteres. Se guardará encriptada (hashed) con <code>password_hash()</code>.
                        </div>
                    </div>

                    <!-- Selector de Rol -->
                    <div class="mb-2">
                        <label class="form-label small text-secondary font-monospace text-uppercase">Rol de Acceso *</label>
                        <select name="rol" class="form-select bg-dark border-secondary-subtle text-light font-monospace small" required>
                            <option value="usuario" selected>Usuario (Solo Lectura del Catálogo y Trazabilidad)</option>
                            <option value="admin">Administrador (Consola de Minado, Emisión y Gestión)</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary font-monospace btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info font-monospace fw-bold btn-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SCRIPTS: PREPARACIÓN DE DATOS, VALIDACIÓN NFC Y FILTROS EN VANILLA JS -->
<script>
    let canonicalObject = null;
    // Lista de NFC ya registrados cargados desde PHP
    const nfcExistentes = <?php echo json_encode(array_map(fn($g) => strtoupper($g['nfc_uid']), $gorras)); ?>;

   document.addEventListener("DOMContentLoaded", () => {
        alCambiarGorra();
        actualizarJsonCanonica();
        inicializarFiltrosVanilla();
        inicializarValidacionNfc();

        const formTx = document.getElementById("formTransferencia");
        const btnMinar = document.getElementById("btnMinarEnServidor");
        if (formTx && btnMinar) {
            let minadoEnCurso = false;

            formTx.addEventListener("submit", function (e) {
                e.preventDefault();

                if (minadoEnCurso) {
                    return;
                }
                if (!formTx.checkValidity()) {
                    formTx.reportValidity();
                    return;
                }

                minadoEnCurso = true;
                btnMinar.disabled = true;
                btnMinar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Minando PoW (0000...) en Vivo...';

                // Actualizar estampa de tiempo UTC exacta antes de construir la cadena canónica
                const tsInput = document.getElementById("txTimestamp");
                if (tsInput) {
                    tsInput.value = new Date().toISOString().slice(0, 19) + "Z";
                }
                actualizarJsonCanonica();

                const datosJson = JSON.stringify(canonicalObject);
                const inputNonce = document.getElementById("nonce_minado");
                const inputHash = document.getElementById("hash_minado");
                const powNonceEl = document.getElementById("powNonceValor");
                const powTimeEl = document.getElementById("powTiempoValor");
                const powHashEl = document.getElementById("powHashDisplay");
                const powStatusBadge = document.getElementById("powStatusBadge");

                if (inputNonce) inputNonce.value = "";
                if (inputHash) inputHash.value = "";

                if (!window.crypto || !window.crypto.subtle) {
                    if (powStatusBadge) {
                        powStatusBadge.className = "badge bg-warning text-dark font-monospace";
                        powStatusBadge.textContent = "RESPALDO SERVIDOR";
                    }
                    HTMLFormElement.prototype.submit.call(formTx);
                    return;
                }

                if (powStatusBadge) {
                    powStatusBadge.className = "badge bg-info text-dark font-monospace";
                    powStatusBadge.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width:0.65rem;height:0.65rem;"></span>MINANDO (0000)';
                }

                const DIFICULTAD = "0000";
                const LOTE_POR_FRAME = 320;
                const MAX_ITERACIONES = 5000000;
                const encoder = new TextEncoder();
                const inicioTiempo = performance.now();
                let nonceActual = 0;

                function mostrarHashEnPantalla(hex, encontrado) {
                    if (!powHashEl) return;
                    if (encontrado) {
                        const prefijo = hex.slice(0, 4);
                        const resto = hex.slice(4);
                        powHashEl.innerHTML =
                            '<span class="bg-success text-dark fw-bold px-1 rounded me-1">' + prefijo + '</span>' +
                            '<span class="text-success fw-semibold">' + resto + '</span>';
                    } else {
                        let ceros = 0;
                        while (ceros < 4 && hex[ceros] === "0") {
                            ceros++;
                        }
                        if (ceros > 0) {
                            powHashEl.innerHTML =
                                '<span class="text-warning fw-bold">' + hex.slice(0, ceros) + '</span>' +
                                '<span class="text-info">' + hex.slice(ceros) + '</span>';
                        } else {
                            powHashEl.innerHTML = '<span class="text-info">' + hex + '</span>';
                        }
                    }
                }

                async function minarFrame() {
                    const inicioBatch = nonceActual;
                    const promesas = [];

                    for (let i = 0; i < LOTE_POR_FRAME && (inicioBatch + i) < MAX_ITERACIONES; i++) {
                        const candidato = datosJson + (inicioBatch + i);
                        promesas.push(crypto.subtle.digest("SHA-256", encoder.encode(candidato)));
                    }

                    const buffers = await Promise.all(promesas);
                    let hashEncontrado = "";
                    let nonceEncontrado = -1;
                    let ultimoHashFrame = "";

                    for (let i = 0; i < buffers.length; i++) {
                        const bytes = new Uint8Array(buffers[i]);
                        let hex = "";
                        for (let j = 0; j < bytes.length; j++) {
                            hex += bytes[j].toString(16).padStart(2, "0");
                        }
                        ultimoHashFrame = hex;
                        if (hex.startsWith(DIFICULTAD)) {
                            nonceEncontrado = inicioBatch + i;
                            hashEncontrado = hex;
                            break;
                        }
                    }

                    const segundos = (performance.now() - inicioTiempo) / 1000;
                    if (powTimeEl) {
                        powTimeEl.textContent = segundos.toFixed(3) + " s";
                    }

                    if (nonceEncontrado !== -1) {
                        if (powNonceEl) powNonceEl.textContent = nonceEncontrado.toLocaleString("es-MX");
                        mostrarHashEnPantalla(hashEncontrado, true);

                        if (powStatusBadge) {
                            powStatusBadge.className = "badge bg-success text-dark font-monospace fw-bold";
                            powStatusBadge.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i>BLOQUE MINADO';
                        }

                        if (inputNonce) inputNonce.value = String(nonceEncontrado);
                        if (inputHash) inputHash.value = hashEncontrado;

                        btnMinar.classList.remove("btn-info");
                        btnMinar.classList.add("btn-success");
                        btnMinar.innerHTML = '<i class="bi bi-patch-check-fill me-2"></i>¡Hash 0000 Encontrado! Guardando...';

                        setTimeout(() => {
                            HTMLFormElement.prototype.submit.call(formTx);
                        }, 1000);
                        return;
                    }

                    nonceActual += buffers.length;
                    if (powNonceEl) powNonceEl.textContent = nonceActual.toLocaleString("es-MX");
                    if (ultimoHashFrame) mostrarHashEnPantalla(ultimoHashFrame, false);

                    if (nonceActual >= MAX_ITERACIONES) {
                        HTMLFormElement.prototype.submit.call(formTx);
                        return;
                    }

                    requestAnimationFrame(() => {
                        minarFrame().catch(() => {
                            HTMLFormElement.prototype.submit.call(formTx);
                        });
                    });
                }

                requestAnimationFrame(() => {
                    minarFrame().catch(() => {
                        HTMLFormElement.prototype.submit.call(formTx);
                    });
                });
            });
        }
    });

    // ========================================================================
    // VALIDACIÓN Y AUTO-FORMATEO DE CHIP NFC (PUNTO 3)
    // ========================================================================
    function inicializarValidacionNfc() {
        const inputNfc = document.getElementById("inputNfcUid");
        const nfcHelp = document.getElementById("nfcHelpText");
        const btnGuardar = document.getElementById("btnGuardarGorra");

        if (inputNfc) {
            inputNfc.addEventListener("input", function () {
                // 1. Eliminar todo lo que NO sea hexadecimal (0-9, A-F) y pasar a mayúsculas
                let limpio = this.value.replace(/[^0-9A-Fa-f]/g, "").toUpperCase().slice(0, 10);

                // 2. Insertar ':' automáticamente cada 2 caracteres (ej: 04:9A:22:B1:FF)
                let formateado = limpio.match(/.{1,2}/g)?.join(":") || "";
                this.value = formateado;

                // 3. Verificar exclusividad en tiempo real contra los NFC registrados
                if (nfcExistentes.includes(formateado)) {
                    this.classList.add("is-invalid");
                    nfcHelp.innerHTML = '<span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Este Chip NFC ya está registrado en otra gorra.</span>';
                    if (btnGuardar) btnGuardar.disabled = true;
                } else {
                    this.classList.remove("is-invalid");
                    nfcHelp.innerHTML = 'Ej: 04:9A:22:B1:FF (Solo hexadecimal 0-9, A-F)';
                    if (btnGuardar) btnGuardar.disabled = false;
                }
            });
        }
    }

    function alCambiarGorra() {
        const select = document.getElementById("txCapSelect");
        if (!select) return;

        const selectedOption = select.options[select.selectedIndex];
        const prevOwner = selectedOption.getAttribute("data-owner") || "";
        const status = selectedOption.getAttribute("data-status") || "";
        const hint = document.getElementById("txCapStatusHint");
        const prevOwnerInput = document.getElementById("txPrevOwner");
        const btnMinarServidor = document.getElementById("btnMinarEnServidor");

        prevOwnerInput.value = prevOwner;

        const newOwnerSelect = document.getElementById("txNewOwner");
        if (newOwnerSelect) {
            Array.from(newOwnerSelect.options).forEach(opt => {
                if (opt.value !== "") {
                    opt.disabled = (opt.value === prevOwner);
                }
            });
            if (newOwnerSelect.value === prevOwner) {
                newOwnerSelect.value = "";
            }
        }

        if (status === 'BLOQUEADA') {
            hint.innerHTML = '<span class="text-danger fw-bold"><i class="bi bi-lock-fill me-1"></i> GORRA BLOQUEADA: No se admiten transferencias por disputa de custodia.</span>';
            if (btnMinarServidor) btnMinarServidor.disabled = true;
        } else {
            hint.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Pieza disponible para traspaso de custodia.</span>';
            if (btnMinarServidor) btnMinarServidor.disabled = false;
        }

        actualizarJsonCanonica();
    }

    function actualizarJsonCanonica() {
        const blockId = document.getElementById("txBlockId")?.value.trim() || "";
        const timestamp = document.getElementById("txTimestamp")?.value.trim() || "";
        const capId = document.getElementById("txCapSelect")?.value.trim() || "";
        const prevOwner = document.getElementById("txPrevOwner")?.value.trim() || "";
        const newOwner = document.getElementById("txNewOwner")?.value.trim() || "[NUEVO_CUSTODIO]";
        const cost = parseFloat(document.getElementById("txCost")?.value) || 0;
        const currency = document.getElementById("txCurrency")?.value.trim() || "MXN";
        const prevHash = document.getElementById("txPrevHash")?.value.trim() || "";

        canonicalObject = {
            id_bloque: blockId,
            gorraId: capId,
            due_ant: prevOwner,
            due_act: newOwner,
            costo: cost,
            divisa: currency,
            timestamp: timestamp,
            hash_anterior: prevHash
        };

        const jsonEl = document.getElementById("jsonPreview");
        if (jsonEl) {
            jsonEl.textContent = JSON.stringify(canonicalObject, null, 2);
        }
    }

    // ========================================================================
    // FILTROS EN TIEMPO REAL CON VANILLA JAVASCRIPT PURO (KEYUP)
    // ========================================================================
    function inicializarFiltrosVanilla() {
        const inputGorras = document.getElementById("buscarGorras");
        if (inputGorras) {
            inputGorras.addEventListener("keyup", function() {
                const filtro = this.value.toLowerCase().trim();
                const filas = document.querySelectorAll("#tablaGorrasAdmin tbody tr");
                filas.forEach(function(fila) {
                    const textoFila = fila.textContent.toLowerCase();
                    fila.style.display = textoFila.includes(filtro) ? "" : "none";
                });
            });
        }

        const inputLibroMayor = document.getElementById("buscarLibroMayor");
        if (inputLibroMayor) {
            inputLibroMayor.addEventListener("keyup", function() {
                const filtro = this.value.toLowerCase().trim();
                const filas = document.querySelectorAll("#tablaLibroMayor tbody tr");
                filas.forEach(function(fila) {
                    const textoFila = fila.textContent.toLowerCase();
                    fila.style.display = textoFila.includes(filtro) ? "" : "none";
                });
            });
        }

        const inputUsuarios = document.getElementById("buscarUsuarios");
        if (inputUsuarios) {
            inputUsuarios.addEventListener("keyup", function() {
                const filtro = this.value.toLowerCase().trim();
                const filas = document.querySelectorAll("#tablaUsuarios tbody tr");
                filas.forEach(function(fila) {
                    const textoFila = fila.textContent.toLowerCase();
                    fila.style.display = textoFila.includes(filtro) ? "" : "none";
                });
            });
        }
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
