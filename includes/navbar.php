<?php
/**
 * ============================================================================
 * ARCHIVO: includes/navbar.php
 * ============================================================================
 * Menú de navegación modular responsivo con Bootstrap 5.
 *  - En la vista de Login (sin sesión activa), suprime los botones de
 *    "Catálogo & Trazabilidad" y telemetría, manteniendo visible el botón Ayuda.
 *  - Una vez autenticado, despliega los accesos según el rol de la sesión:
 *    * 'ADMIN': Consola y catálogo.
 *    * 'USUARIO': Catálogo.
 * ============================================================================
 */
date_default_timezone_set('America/Mexico_City');

$paginaActual = basename($_SERVER['PHP_SELF']);
$estaAutenticado = isset($_SESSION['usuario']) && !empty($_SESSION['usuario']);
$rolActual = $_SESSION['rol'] ?? 'USUARIO';
$nombreUsuario = $_SESSION['usuario'] ?? 'Invitado';
?>

<?php if ($estaAutenticado): ?>
<!-- Barra Superior de Telemetría (Visible únicamente tras autenticarse) -->
<div class="bg-black py-1 px-3 border-bottom border-secondary-subtle small font-monospace text-secondary d-none d-md-block">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <span><span class="pulse-indicator me-1"></span><strong class="text-success">RED ACTIVA</strong></span>
            <span class="text-secondary-subtle">|</span>
            <span class="text-light-emphasis">SISTEMA DE GESTIÓN DE GORRAS EXCLUSIVAS</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-clock text-secondary"></i>
            <span id="nav-clock"><?php echo date('Y-m-d H:i:s'); ?></span>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Barra de Navegación Principal Bootstrap 5 -->
<nav class="navbar navbar-expand-lg bg-dark border-bottom border-secondary-subtle sticky-top shadow-sm py-2">
    <div class="container-fluid px-lg-4">
        <!-- Logo y Marca -->
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-light" href="<?php echo $estaAutenticado ? 'catalogo.php' : 'index.php'; ?>">
            <span class="badge bg-info text-dark p-2 rounded-2 fs-6">
                <i class="bi bi-box-seam-fill"></i>
            </span>
            <div>
                <span class="fs-5 tracking-tight text-white">CAP<span class="text-info">LAGUER</span></span>
            </div>
        </a>

        <!-- Controles siempre visibles a la derecha en móvil (y ordenados al final en escritorio) -->
        <div class="d-flex align-items-center gap-2 order-lg-3">
            <!-- Botón de Ayuda visible en TODAS las páginas (incluido index.php) -->
            <button
                type="button"
                id="btn-ayuda-tour"
                class="btn btn-outline-info btn-sm d-flex align-items-center gap-2"
                title="Iniciar recorrido guiado">
                <i class="bi bi-question-circle"></i>
                <span>Ayuda</span>
            </button>

            <?php if ($estaAutenticado): ?>
                <!-- Menú Desplegable de Usuario y Salida -->
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle font-monospace d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle text-info"></i>
                        <!-- SEGURIDAD: htmlspecialchars() convierte caracteres especiales en texto plano para evitar ataques XSS. -->
                        <span><?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-secondary-subtle">
                        <li>
                            <a class="dropdown-item small text-danger" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Botón Hamburguesa Móvil (Solo visible para usuarios autenticados) -->
                <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCapLedger" aria-controls="navbarCapLedger" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            <?php endif; ?>
        </div>

        <?php if ($estaAutenticado): ?>
        <!-- Enlaces de Navegación (Solo visibles una vez autenticado) -->
        <div class="collapse navbar-collapse order-lg-2" id="navbarCapLedger">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
               <!-- Catálogo & Trazabilidad -->
                <li class="nav-item">
                    <a class="nav-link px-3 rounded-2 <?php echo ($paginaActual === 'catalogo.php') ? 'active bg-secondary-subtle text-info fw-semibold' : 'text-light-emphasis'; ?>" href="catalogo.php">
                        <i class="bi bi-grid-3x3-gap me-1"></i> Catálogo & Trazabilidad
                    </a>
                </li>

                <!-- Mis Gorras (Visible para cualquier usuario autenticado) -->
                <li class="nav-item">
                    <a class="nav-link px-3 rounded-2 <?php echo ($paginaActual === 'mis_gorras.php') ? 'active bg-secondary-subtle text-info fw-semibold' : 'text-light-emphasis'; ?>" href="mis_gorras.php">
                        <i class="bi bi-person-badge me-1"></i> Mis gorras
                    </a>
                </li>
                <!-- Consola (Solo accesible para rol ADMIN) -->
                <?php if ($rolActual === 'ADMIN'): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-2 <?php echo ($paginaActual === 'admin.php') ? 'active bg-info text-dark fw-bold' : 'text-light'; ?>" href="admin.php">
                            <i class="bi bi-cpu me-1"></i> Consola
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</nav>
