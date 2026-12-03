<?php
/**
 * ============================================================================
 * PROYECTO: CAPLAGUER - MICRO-CADENA DE CUSTODIA DE GORRAS EXCLUSIVAS
 * ARCHIVO: index.php (VISTA DE INICIO DE SESIÓN Y REGISTRO DE USUARIOS)
 * ============================================================================
 * Maneja la autenticación de usuarios y el registro de nuevos clientes:
 *  1. ADMIN: Acceso a registro de piezas, transferencias y gestión de usuarios (admin.php).
 *  2. USUARIO: Consulta del catálogo de gorras y su trazabilidad (catalogo.php).
 *  3. REGISTRO: Alta pública de nuevos clientes asignados estrictamente con rol de usuario.
 * ============================================================================
 */
date_default_timezone_set('America/Mexico_City');

// SEGURIDAD: session_start() debe ejecutarse al inicio del script antes de enviar cualquier salida HTML.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si ya existe una sesión activa, redirigir automáticamente según el rol asignado
if (isset($_SESSION['usuario']) && isset($_SESSION['rol'])) {
    if (strtoupper($_SESSION['rol']) === 'ADMIN') {
        header('Location: admin.php');
    } else {
        header('Location: catalogo.php');
    }
    exit;
}

// Cargar la capa central de conexión con PostgreSQL
require_once __DIR__ . '/formulario.php';

/**
 * Cuentas predefinidas de respaldo técnico
 */
$usuariosPredefinidos = [
    'admin' => [
        'password' => '12345',
        'rol'      => 'ADMIN',
        'nombre'   => 'Operador Validador (0x4f82...c91e)',
        'id_dueno' => 4,
        'correo'   => 'legal@tribunales.gob'
    ],
    'usuario' => [
        'password' => '12345',
        'rol'      => 'USUARIO',
        'nombre'   => 'Coleccionista Público (Invitado)',
        'id_dueno' => 2,
        'correo'   => 'zurich@vault-horology.ch'
    ]
];

$errorLogin = null;
$errorRegistro = null;
$exitoRegistro = null;

// Procesar peticiones POST (Login o Registro)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    // ------------------------------------------------------------------------
    // REGISTRO DE NUEVO USUARIO PÚBLICO (ESTRICTAMENTE ROL 'USUARIO')
    // ------------------------------------------------------------------------
    if ($action === 'registro_usuario') {
        $nombre   = trim($_POST['reg_nombre'] ?? '');
        $correo   = trim($_POST['reg_correo'] ?? '');
        $password = trim($_POST['reg_password'] ?? '');

        if (!empty($nombre) && !empty($correo) && !empty($password)) {
    if (mb_strlen($password, 'UTF-8') > 30) {
        $errorRegistro = "La clave no debe exceder los 30 caracteres.";
    } elseif (estaConectadoBD()) {
        // Encriptar la contraseña con password_hash() (BCrypt nativo)
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        // ... resto de tu código de inserción ...

                // Obligatoriamente rol COLECCIONISTA (usuario normal, nunca admin)
                $tipoRol = 'COLECCIONISTA';

                // Generar identificador de wallet para el nuevo custodio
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

                    $exitoRegistro = "¡Registro exitoso! Ya puedes iniciar sesión con tu correo y clave.";
                } catch (PDOException $e) {
                    if ($e->getCode() == 23505) {
                        $errorRegistro = "El correo '{$correo}' ya se encuentra registrado. Intenta iniciar sesión.";
                    } else {
                        $errorRegistro = "Error al registrar usuario: " . $e->getMessage();
                    }
                }
            } else {
                $errorRegistro = "No hay conexión a la base de datos para completar el registro.";
            }
        } else {
            $errorRegistro = "Por favor completa todos los campos del formulario de registro.";
        }
    }

    // ------------------------------------------------------------------------
    // INICIO DE SESIÓN
    // ------------------------------------------------------------------------
    if ($action === 'login') {
        $identificador = trim($_POST['usuario'] ?? '');
        $password      = trim($_POST['password'] ?? '');

        // 1. Consultar si el identificador corresponde a un usuario registrado en PostgreSQL (tabla duenos)
        $usuarioBD = null;
        if (estaConectadoBD()) {
            // SEGURIDAD: Uso de sentencias preparadas (prepare/execute) para evitar Inyección SQL.
            $stmt = $pdo->prepare("SELECT id_dueno, nombre, correo, tipo, password FROM duenos WHERE correo ILIKE :id OR nombre ILIKE :id LIMIT 1");
            $stmt->execute([':id' => $identificador]);
            $usuarioBD = $stmt->fetch();
        }

        if ($usuarioBD) {
            // Usuario encontrado en PostgreSQL: Verificar contraseña con password_verify()
            $hashGuardado = $usuarioBD['password'] ?? '';
            $esValida = false;

            if (!empty($hashGuardado)) {
                // Verificar si es un hash BCrypt generado con password_hash()
                if (str_starts_with($hashGuardado, '$2y$') || str_starts_with($hashGuardado, '$2a$')) {
                    $esValida = password_verify($password, $hashGuardado);
                } else {
                    $esValida = ($password === $hashGuardado);
                }
            }

            if (!$esValida) {
                $errorLogin = "Clave incorrecta para el usuario '{$identificador}'. Por favor verifique y corrija sus datos.";
            } else {
                // SEGURIDAD: Regenerar el ID de sesión para prevenir ataques de fijación de sesión (Session Fixation).
                session_regenerate_id(true);

                // Autenticación exitosa desde base de datos
                $_SESSION['usuario']        = $usuarioBD['nombre'];
                $_SESSION['usuario_id']     = (int)$usuarioBD['id_dueno'];
                $_SESSION['usuario_correo'] = $usuarioBD['correo'];
                $rol = (strtoupper($usuarioBD['tipo']) === 'ADMIN') ? 'ADMIN' : 'USUARIO';
                $_SESSION['rol']            = $rol;

                if ($rol === 'ADMIN') {
                    header('Location: admin.php');
                } else {
                    header('Location: catalogo.php');
                }
                exit;
            }
        } elseif (array_key_exists(strtolower($identificador), $usuariosPredefinidos)) {
            // Cuentas predefinidas del sistema ('admin' / 'usuario')
            $uKey = strtolower($identificador);
            if ($password !== $usuariosPredefinidos[$uKey]['password']) {
                $errorLogin = "Clave incorrecta para el usuario '{$identificador}'. Por favor verifique y corrija sus datos.";
            } else {
                // SEGURIDAD: Regenerar el ID de sesión para prevenir ataques de fijación de sesión (Session Fixation).
                session_regenerate_id(true);

                $_SESSION['usuario']        = $usuariosPredefinidos[$uKey]['nombre'];
                $_SESSION['usuario_id']     = $usuariosPredefinidos[$uKey]['id_dueno'];
                $_SESSION['usuario_correo'] = $usuariosPredefinidos[$uKey]['correo'];
                $_SESSION['rol']            = $usuariosPredefinidos[$uKey]['rol'];

                if ($_SESSION['rol'] === 'ADMIN') {
                    header('Location: admin.php');
                } else {
                    header('Location: catalogo.php');
                }
                exit;
            }
        } else {
            // El usuario no existe en la base de datos ni en el sistema
            $errorLogin = "El usuario '{$identificador}' no se encuentra registrado en el sistema. Puedes registrarte a continuación.";
        }
    }
}

// Título de la página y carga modular del encabezado y menú
$pageTitle = "CapLaguer - Control De Acceso";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container my-auto py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6 col-xl-5">

            <!-- ADVERTENCIA SI LA BD ESTÁ DESCONECTADA -->
            <?php if (!estaConectadoBD()): ?>
                <div class="alert alert-warning border-warning-subtle d-flex align-items-center gap-2 small mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
                    <div>
                        <strong>Servidor PostgreSQL Desconectado:</strong> 
                        <!-- SEGURIDAD: htmlspecialchars() convierte caracteres especiales en texto plano para evitar ataques XSS. -->
                        <?php echo htmlspecialchars($db_error_message ?? 'Sin conexión activa', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- MENSAJES DE ÉXITO O ERROR DE REGISTRO -->
            <?php if ($exitoRegistro): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 small py-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill fs-5 flex-shrink-0 text-success"></i>
                    <div><?php echo htmlspecialchars($exitoRegistro, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($errorRegistro): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 small py-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-octagon-fill fs-5 flex-shrink-0"></i>
                    <div><?php echo htmlspecialchars($errorRegistro, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            <?php endif; ?>

            <!-- TARJETA DE CONTROL DE ACCESO CON COMPONENTES NATIVOS DE BOOTSTRAP 5 -->
            <div class="card shadow-lg border-secondary-subtle">
                <div class="card-header bg-dark border-secondary-subtle py-3 text-center">
                    <div class="d-inline-flex p-3 rounded-circle bg-info-subtle text-info mb-2">
                        <i class="bi bi-shield-lock-fill fs-3"></i>
                    </div>
                    <h4 class="card-title text-white fw-bold mb-0">Control De Acceso</h4>
                </div>

                <div class="card-body p-4">
                    <!-- Mensaje de Error de Inicio de Sesión -->
                    <?php if ($errorLogin): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2 small py-2 mb-4" role="alert">
                            <i class="bi bi-exclamation-octagon-fill fs-5 flex-shrink-0"></i>
                            <div><?php echo htmlspecialchars($errorLogin, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Formulario de Inicio de Sesión -->
                    <form method="POST" action="index.php" id="loginForm">
                        <input type="hidden" name="action" value="login">

                        <!-- Campo 1: Identificador de Usuario o Correo -->
                        <div class="mb-3">
                            <label for="usuario" class="form-label small text-uppercase font-monospace text-secondary">
                                Identificador de Usuario o Correo
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary-subtle text-secondary">
                                    <i class="bi bi-person-badge"></i>
                                </span>
                                <input type="text" class="form-control bg-dark border-secondary-subtle text-light font-monospace" 
                                       id="usuario" name="usuario" placeholder="Ej: admin o usuario@correo.com" required autocomplete="username">
                            </div>
                        </div>

                        <!-- Campo 2: Clave -->
                        <div class="mb-4">
                            <label for="password" class="form-label small text-uppercase font-monospace text-secondary">
                                Clave
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary-subtle text-secondary">
                                    <i class="bi bi-key"></i>
                                </span>
                                <input type="password" class="form-control bg-dark border-secondary-subtle text-light font-monospace" 
                                       id="password" name="password" placeholder="••••••••" maxlength="30" required autocomplete="current-password">
                            </div>
                        </div>

                        <!-- Botón de Envío -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-info fw-bold py-2 font-monospace">
                                <i class="bi bi-unlock-fill me-1"></i> Autenticar
                            </button>
                        </div>
                    </form>

                    <!-- Enlace para desplegar formulario de Registro (Collapse nativo Bootstrap 5) -->
                    <div class="text-center mt-3 pt-3 border-top border-secondary-subtle">
                        <a class="btn btn-link text-info text-decoration-none small font-monospace p-0" 
                           data-bs-toggle="collapse" href="#collapseRegistro" role="button" aria-expanded="false" aria-controls="collapseRegistro">
                            <i class="bi bi-person-plus me-1"></i> ¿Eres nuevo por aquí? Regístrate
                        </a>
                    </div>

                    <!-- Formulario de Registro Plegable -->
                    <div class="collapse mt-3" id="collapseRegistro">
                        <div class="p-3 rounded bg-black border border-secondary-subtle">
                            <h6 class="text-white font-monospace fw-bold mb-3 small">
                                <i class="bi bi-person-plus-fill text-info me-1"></i> Registro de Nuevo Usuario
                            </h6>
                            <form method="POST" action="index.php">
                                <input type="hidden" name="action" value="registro_usuario">

                                <div class="mb-2">
                                    <label class="form-label small text-secondary font-monospace">Nombre Completo *</label>
                                    <input type="text" name="reg_nombre" class="form-control form-control-sm bg-dark border-secondary-subtle text-light font-monospace" 
                                           placeholder="Ej: Carlos Mendoza" required autocomplete="name">
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small text-secondary font-monospace">Correo Electrónico *</label>
                                    <input type="email" name="reg_correo" class="form-control form-control-sm bg-dark border-secondary-subtle text-light font-monospace" 
                                           placeholder="carlos@correo.com" required autocomplete="email">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small text-secondary font-monospace">Clave *</label>
                                    <input type="password" name="reg_password" class="form-control form-control-sm bg-dark border-secondary-subtle text-light font-monospace" 
                                           placeholder="••••••••"maxlength="30" required autocomplete="new-password">
                                   
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-outline-info btn-sm fw-bold font-monospace">
                                        <i class="bi bi-check-circle me-1"></i> Registrarse
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
