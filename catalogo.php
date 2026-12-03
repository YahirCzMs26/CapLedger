<?php
/**
 * ============================================================================
 * PROYECTO: CAPLEDGER - SITIO WEB BLOCKCHAIN PARA GORRAS EXCLUSIVAS
 * ARCHIVO: catalogo.php (VISTA DE USUARIO / CLIENTE - CATÁLOGO Y TRAZABILIDAD)
 * ============================================================================
 * Esta vista permite a los usuarios y clientes públicos:
 *  1. Visualizar el catálogo de gorras exclusivas con su estado de custodia
 *     (DISPONIBLE, ASIGNADA, BLOQUEADA), chip NFC vinculado y propietario actual.
 *  2. Inspeccionar la trazabilidad e historial inmutable de traspasos
 *     asociada a cada pieza mediante un modal nativo de Bootstrap 5.
 * ============================================================================
 */
date_default_timezone_set('America/Mexico_City');

// SEGURIDAD: session_start() debe ejecutarse al inicio del script antes de enviar cualquier salida HTML.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Control de acceso: Requiere sesión activa en el sistema
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

// Cargar la capa de acceso a datos y consultas de PostgreSQL
require_once __DIR__ . '/formulario.php';

// Obtener parámetros de filtro y búsqueda
$filtroEstatus = $_GET['estatus'] ?? 'ALL';
$busqueda = trim($_GET['q'] ?? '');

// Consultar gorras usando la función con sentencias preparadas de PDO
$gorras = obtenerGorras($pdo, $filtroEstatus, $busqueda);

// Consultar todos los bloques para alimentar la trazabilidad histórica de forma eficiente
$todosLosBloques = obtenerTodosLosBloques($pdo);

// Calcular contadores de métricas para la barra superior
$todasLasGorras = obtenerGorras($pdo, 'ALL', '');
$totalGorras = count($todasLasGorras);
$totalDisponibles = count(array_filter($todasLasGorras, fn($g) => $g['estatus'] === 'DISPONIBLE'));
$totalAsignadas = count(array_filter($todasLasGorras, fn($g) => $g['estatus'] === 'ASIGNADA'));
$totalBloqueadas = count(array_filter($todasLasGorras, fn($g) => $g['estatus'] === 'BLOQUEADA'));

$pageTitle = "CapLaguer - Catálogo de Gorras & Trazabilidad";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container-fluid px-lg-4 py-4">

    <!-- SECCIÓN 1: CABECERA Y MÉTRICAS (BENTO GRID CON CARDS DE BOOTSTRAP 5) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-6">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-secondary-subtle text-info font-monospace">CATÁLOGO EXCLUSIVO</span>
                            <span class="badge bg-success-subtle text-success font-monospace">ACCESO PÚBLICO</span>
                        </div>
                        <h2 class="card-title text-white fw-bold h3 mb-2">Catálogo Exclusivo & Verificación de Custodia</h2>
                        <p class="card-text text-secondary small mb-0">
                            Explora cada ejemplar físico registrado en la plataforma. Consulta el custodio verificado y la trazabilidad de cada pieza histórica.
                        </p>
                    </div>
                    <div class="mt-3 pt-3 border-top border-secondary-subtle d-flex align-items-center gap-3 font-monospace small text-secondary">
                        <span><i class="bi bi-shield-check text-info me-1"></i>Verificación Criptográfica</span>
                        <span>•</span>
                        <span><i class="bi bi-broadcast text-success me-1"></i>Chips NFC NTAG213</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Métrica 1: Total Registro -->
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <span class="text-secondary small font-monospace text-uppercase">Total Registro</span>
                    <div class="my-2">
                        <span class="h2 fw-bold text-white font-monospace"><?php echo $totalGorras; ?></span>
                    </div>
                    <span class="badge bg-info-subtle text-info font-monospace small align-self-start">
                        100% Indexadas
                    </span>
                </div>
            </div>
        </div>

        <!-- Métrica 2: Disponibles -->
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <span class="text-secondary small font-monospace text-uppercase">Disponibles</span>
                    <div class="my-2">
                        <span class="h2 fw-bold text-success font-monospace"><?php echo $totalDisponibles; ?></span>
                    </div>
                    <span class="badge bg-success-subtle text-success font-monospace small align-self-start">
                        Libres en Red
                    </span>
                </div>
            </div>
        </div>

        <!-- Métrica 3: Asignadas & Bloqueadas -->
        <div class="col-12 col-md-6 col-xl-2">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <span class="text-secondary small font-monospace text-uppercase">En Custodia / Cierre</span>
                    <div class="d-flex align-items-baseline gap-2 my-2">
                        <span class="h3 fw-bold text-info font-monospace mb-0"><?php echo $totalAsignadas; ?></span>
                        <span class="text-secondary small">Asignadas</span>
                        <span class="text-secondary-subtle">/</span>
                        <span class="h4 fw-bold text-danger font-monospace mb-0"><?php echo $totalBloqueadas; ?></span>
                        <span class="text-secondary small">Bloq.</span>
                    </div>
                    <span class="badge bg-danger-subtle text-danger font-monospace small align-self-start">
                        Custodia Activa
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 2: BARRA DE BÚSQUEDA Y FILTRADO (BOOTSTRAP 5 FORM CONTROLS) -->
    <div class="card border-secondary-subtle mb-4">
        <div class="card-body p-3">
            <form method="GET" action="catalogo.php" class="row g-2 align-items-center">
                <!-- Barra de Búsqueda por Texto -->
                <div class="col-12 col-md-6 col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary-subtle text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <!-- SEGURIDAD: htmlspecialchars() convierte caracteres especiales en texto plano para evitar ataques XSS. -->
                        <input type="text" name="q" class="form-control bg-dark border-secondary-subtle text-light font-monospace small" 
                               placeholder="Buscar por ID (GORRA-0941), modelo, chip NFC o dueño..." 
                               value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if (!empty($busqueda)): ?>
                            <a href="catalogo.php" class="btn btn-outline-secondary border-secondary-subtle text-secondary" title="Limpiar búsqueda">
                                <i class="bi bi-x"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Botones de Filtro por Estado (Bootstrap 5 Button Group) -->
                <div class="col-12 col-md-6 col-lg-7 d-flex align-items-center gap-2 justify-content-md-end flex-wrap">
                    <span class="text-secondary small font-monospace text-uppercase me-1">Estado:</span>
                    <div class="btn-group font-monospace small" role="group">
                        <a href="catalogo.php?estatus=ALL<?php echo !empty($busqueda) ? '&q=' . urlencode($busqueda) : ''; ?>" 
                           class="btn btn-sm <?php echo ($filtroEstatus === 'ALL') ? 'btn-info fw-bold' : 'btn-outline-secondary'; ?>">
                            Todos (<?php echo $totalGorras; ?>)
                        </a>
                        <a href="catalogo.php?estatus=DISPONIBLE<?php echo !empty($busqueda) ? '&q=' . urlencode($busqueda) : ''; ?>" 
                           class="btn btn-sm <?php echo ($filtroEstatus === 'DISPONIBLE') ? 'btn-success fw-bold' : 'btn-outline-secondary'; ?>">
                            Disponibles (<?php echo $totalDisponibles; ?>)
                        </a>
                        <a href="catalogo.php?estatus=ASIGNADA<?php echo !empty($busqueda) ? '&q=' . urlencode($busqueda) : ''; ?>" 
                           class="btn btn-sm <?php echo ($filtroEstatus === 'ASIGNADA') ? 'btn-info fw-bold' : 'btn-outline-secondary'; ?>">
                            Asignadas (<?php echo $totalAsignadas; ?>)
                        </a>
                        <a href="catalogo.php?estatus=BLOQUEADA<?php echo !empty($busqueda) ? '&q=' . urlencode($busqueda) : ''; ?>" 
                           class="btn btn-sm <?php echo ($filtroEstatus === 'BLOQUEADA') ? 'btn-danger fw-bold' : 'btn-outline-secondary'; ?>">
                            Bloqueadas (<?php echo $totalBloqueadas; ?>)
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ENCABEZADO DE CATÁLOGO CON BOTÓN MOSTRAR / OCULTAR (COLLAPSE NATIVO BOOTSTRAP 5) -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-2">
            <h5 class="text-white font-monospace mb-0">
                <i class="bi bi-grid-3x3-gap text-info me-2"></i> Catálogo de Gorras Existentes
            </h5>
            <span class="badge bg-secondary-subtle text-secondary font-monospace">TOTAL GORRAS: <?php echo count($gorras); ?></span>
        </div>
        <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCatalogoGorras" aria-expanded="true">
            <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar Catálogo
        </button>
    </div>

    <!-- SECCIÓN 3: GRID COLAPSABLE DE GORRAS (CARDS NATIVAS DE BOOTSTRAP 5) -->
    <div class="collapse show" id="collapseCatalogoGorras">
        <?php if (empty($gorras)): ?>
            <div class="card border-secondary-subtle p-5 text-center">
                <div class="d-inline-flex p-3 rounded-circle bg-secondary-subtle text-secondary mx-auto mb-3">
                    <i class="bi bi-inbox fs-2"></i>
                </div>
                <h4 class="text-white fw-bold">No se encontraron piezas registradas</h4>
                <p class="text-secondary small">Prueba modificando el término de búsqueda o seleccionando otro filtro de estado.</p>
                <div class="mt-2">
                    <a href="catalogo.php" class="btn btn-outline-info btn-sm font-monospace">Restablecer Filtros</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-2 row-cols-lg-4 g-4" id="gridGorras">
                <?php foreach ($gorras as $cap): ?>
                    <?php
                        $badgeClase = match($cap['estatus']) {
                            'DISPONIBLE' => 'bg-success text-white',
                            'ASIGNADA'   => 'bg-info text-dark',
                            'BLOQUEADA'  => 'bg-danger text-white',
                            default      => 'bg-secondary text-white'
                        };
                    ?>
                    <div class="col">
                        <div class="card h-100 border-secondary-subtle shadow-sm overflow-hidden">
                            <!-- Contenedor de Imagen de la Gorra con Badges Superpuestos -->
                            <div class="position-relative bg-dark text-center" style="height: 220px; overflow: hidden;">
                                <img src="<?php echo htmlspecialchars($cap['imagen_url'], ENT_QUOTES, 'UTF-8'); ?>" 
                                     class="w-100 h-100 object-fit-cover" 
                                     alt="<?php echo htmlspecialchars($cap['modelo'], ENT_QUOTES, 'UTF-8'); ?>"
                                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=600&q=80';">
                                
                                <!-- Badge de Estatus (Arriba a la izquierda) -->
                                <div class="position-absolute top-0 start-0 m-2">
                                    <span class="badge <?php echo $badgeClase; ?> font-monospace fw-bold shadow-sm">
                                        <?php if ($cap['estatus'] === 'DISPONIBLE'): ?>● <?php endif; ?>
                                        <?php echo htmlspecialchars($cap['estatus'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>

                                <!-- Badge de Identificador ID (Arriba a la derecha) -->
                                <div class="position-absolute top-0 end-0 m-2">
                                    <span class="badge bg-black text-info border border-secondary-subtle font-monospace fw-bold shadow-sm">
                                        <?php echo htmlspecialchars($cap['id'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Cuerpo de la Tarjeta -->
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div>
                                    <span class="text-secondary font-monospace small text-uppercase tracking-wider d-block" style="font-size: 0.72rem;">
                                        <?php echo htmlspecialchars($cap['coleccion'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <h5 class="card-title text-white fw-bold fs-6 mt-1 mb-2 leading-tight">
                                        <?php echo htmlspecialchars($cap['modelo'], ENT_QUOTES, 'UTF-8'); ?>
                                    </h5>

                                    <!-- Atributos Físicos: Color y Chip NFC -->
                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-3 font-monospace small">
                                        <div class="d-inline-flex align-items-center gap-1 bg-black px-2 py-1 rounded border border-secondary-subtle text-secondary" style="font-size: 0.72rem;">
                                            <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background-color: <?php echo htmlspecialchars($cap['color_hex'], ENT_QUOTES, 'UTF-8'); ?>;"></span>
                                            <span><?php echo htmlspecialchars($cap['color_nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                        <div class="d-inline-flex align-items-center gap-1 bg-black px-2 py-1 rounded border border-secondary-subtle text-info" style="font-size: 0.72rem;">
                                            <i class="bi bi-broadcast"></i>
                                            <span><?php echo htmlspecialchars($cap['nfc_uid'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Custodio Actual y Botón de Trazabilidad -->
                                <div class="pt-2 border-top border-secondary-subtle">
                                    <div class="mb-2">
                                        <span class="text-secondary font-monospace text-uppercase d-block" style="font-size: 0.68rem;">Custodio Actual:</span>
                                        <span class="font-monospace small text-light d-block text-truncate" title="<?php echo htmlspecialchars($cap['dueno_actual'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($cap['dueno_actual'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>

                                    <!-- Botón que lanza el modal de trazabilidad -->
                                    <button type="button" class="btn btn-outline-info btn-sm w-100 font-monospace fw-semibold d-flex align-items-center justify-content-center gap-1"
                                            onclick="abrirTrazabilidad(<?php echo htmlspecialchars(json_encode($cap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>)">
                                        <i class="bi bi-clock-history"></i>
                                        <span>Trazabilidad</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</main>

<!-- ============================================================================ -->
<!-- MODAL DE TRAZABILIDAD - BOOTSTRAP 5 NATIVO -->
<!-- ============================================================================ -->
<div class="modal fade" id="modalTrazabilidad" tabindex="-1" aria-labelledby="modalTrazabilidadLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark border-secondary-subtle shadow-2xl">
            <!-- Cabecera del Modal -->
            <div class="modal-header border-secondary-subtle py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-info-subtle text-info p-2 rounded-2">
                        <i class="bi bi-shield-shaded fs-5"></i>
                    </span>
                    <div>
                        <h5 class="modal-title text-white fw-bold mb-0" id="modalTrazabilidadLabel">Trazabilidad de Custodia</h5>
                        <span class="text-info font-monospace small" id="modalCapId">GORRA-0000</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Cuerpo del Modal -->
            <div class="modal-body p-4">
                <!-- Banner Informativo -->
                <div class="alert alert-secondary border-secondary-subtle d-flex align-items-center gap-2 small mb-3 py-2" role="alert">
                    <i class="bi bi-info-circle-fill text-info"></i>
                    <div>
                        <strong>Modo Solo Lectura:</strong> Registro de traspasos de custodia y certificados de autenticidad.
                    </div>
                </div>

                <!-- Resumen de la Gorra Inspeccionada -->
                <div class="card border-secondary-subtle bg-black p-3 mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <img id="modalCapImg" src="" alt="Gorra" class="rounded object-fit-cover border border-secondary-subtle" style="width: 70px; height: 70px;">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-secondary font-monospace" id="modalCapCollection">COLECCIÓN</span>
                                <span class="badge bg-dark border border-secondary-subtle text-info font-monospace" id="modalCapNfc">NFC: 00:00:00</span>
                            </div>
                            <h6 class="text-white fw-bold mb-1" id="modalCapModel">Modelo de Gorra</h6>
                            <span class="small font-monospace text-secondary d-block" id="modalCapOwner">Custodio Vigente: 0x...</span>
                        </div>
                    </div>
                </div>

                <!-- Línea de Tiempo de Bloques -->
                <div class="mb-2">
                    <span class="text-secondary font-monospace small text-uppercase tracking-wider fw-bold d-block mb-3">
                        <i class="bi bi-diagram-3-fill me-1 text-info"></i> Historial de Traspasos de Custodia
                    </span>
                    <div class="d-flex flex-column gap-3" id="timelineContainer">
                        <!-- Se puebla dinámicamente mediante JavaScript -->
                    </div>
                </div>
            </div>

            <!-- Pie del Modal -->
            <div class="modal-footer border-secondary-subtle py-2">
                <button type="button" class="btn btn-secondary btn-sm font-monospace" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPT PARA GESTIONAR EL MODAL Y EL RENDERIZADO DINÁMICO DE TRAZABILIDAD -->
<script>
    const blockchainBlocks = <?php echo json_encode($todosLosBloques, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    function abrirTrazabilidad(cap) {
        document.getElementById('modalCapId').textContent = `${cap.id} // ${cap.modelo}`;
        document.getElementById('modalCapCollection').textContent = cap.coleccion;
        document.getElementById('modalCapModel').textContent = cap.modelo;
        document.getElementById('modalCapNfc').textContent = 'NFC: ' + cap.nfc_uid;
        document.getElementById('modalCapOwner').textContent = 'Custodio Vigente: ' + (cap.dueno_actual || cap.nombre_dueno);
        
        const imgEl = document.getElementById('modalCapImg');
        imgEl.src = cap.imagen_url;
        imgEl.onerror = function() {
            this.src = 'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=600&q=80';
        };

        const capBlocks = blockchainBlocks.filter(b => b.gorra_id === cap.id);
        const container = document.getElementById('timelineContainer');

        if (capBlocks.length === 0) {
            container.innerHTML = `<div class="alert alert-dark border-secondary-subtle text-secondary font-monospace small text-center">No se han registrado transferencias aún para esta pieza.</div>`;
        } else {
            container.innerHTML = capBlocks.map((block) => `
                <div class="card border-secondary-subtle bg-dark p-3 font-monospace">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-info-subtle text-info fw-bold fs-6"><i class="bi bi-box me-1"></i>${block.id_bloque}</span>
                        <span class="badge bg-secondary-subtle text-secondary small"><i class="bi bi-clock me-1"></i>${block.timestamp_utc}</span>
                    </div>
                    <div class="row g-2 my-1 p-2 rounded bg-black border border-secondary-subtle small">
                        <div class="col-12 col-md-6">
                            <span class="text-secondary d-block text-uppercase" style="font-size: 0.68rem;">Custodio Origen:</span>
                            <span class="text-secondary-subtle d-block text-truncate">${block.due_ant}</span>
                        </div>
                        <div class="col-12 col-md-6">
                            <span class="text-info d-block text-uppercase" style="font-size: 0.68rem;">Nuevo Custodio:</span>
                            <span class="text-white fw-bold d-block text-truncate">${block.due_act}</span>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small my-2 text-secondary">
                        <span>Importe: <strong class="text-warning">$${Number(block.costo).toFixed(2)} ${block.divisa || 'MXN'}</strong></span>
                        <span>Nonce: <strong class="text-info font-monospace">${block.nonce}</strong></span>
                    </div>
                    
                    <!-- AQUÍ VA EL BLOQUE DEL PUNTO 3 -->
                    <div class="mt-2 pt-2 border-top border-secondary-subtle small">
                        <div class="d-flex justify-content-between align-items-center gap-2 text-secondary" style="font-size: 0.72rem;">
                            <div class="text-truncate">
                                <strong class="text-secondary-subtle">PREV_HASH:</strong> ${block.hash_anterior}
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 flex-shrink-0" 
                                    title="Copiar Hash Anterior" 
                                    onclick="copiarHash('${block.hash_anterior}', this)">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                        <div class="p-2 rounded bg-black mt-1 text-success border border-success-subtle d-flex justify-content-between align-items-center gap-2" style="font-size: 0.72rem;">
                            <div class="text-break">
                                <strong class="text-success-emphasis">HASH:</strong> ${block.hash_bloque}
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 flex-shrink-0" 
                                    title="Copiar Hash del Bloque" 
                                    onclick="copiarHash('${block.hash_bloque}', this)">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>
                    <!-- FIN DEL BLOQUE DEL PUNTO 3 -->

                </div>
            `).join('');
        }

        const modal = new bootstrap.Modal(document.getElementById('modalTrazabilidad'));
        modal.show();
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
