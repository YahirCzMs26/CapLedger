<?php
/**
 * ============================================================================
 * PROYECTO: CAPLAGUER - SITIO WEB BLOCKCHAIN PARA GORRAS EXCLUSIVAS
 * ARCHIVO: mis_gorras.php (CUSTODIA ACTUAL E HISTORIAL DEL USUARIO)
 * ============================================================================
 */
date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/formulario.php';

$usuarioId     = (int)($_SESSION['usuario_id'] ?? 0);
$nombreUsuario = $_SESSION['usuario'] ?? '';

// Consultar gorras actuales e históricas del usuario
$misGorrasData   = obtenerMisGorras($pdo, $usuarioId, $nombreUsuario);
$gorrasActuales  = $misGorrasData['actuales'];
$gorrasPasadas   = $misGorrasData['anteriores'];
$todosLosBloques = obtenerTodosLosBloques($pdo);

$pageTitle = "CapLaguer - Mis Gorras";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container-fluid px-lg-4 py-4">

    <!-- CABECERA Y RESUMEN DE CUSTODIA PERSONAL -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-info-subtle text-info font-monospace">BÓVEDA PERSONAL</span>
                            <span class="badge bg-secondary-subtle text-light font-monospace">
                                <?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <h2 class="card-title text-white fw-bold h3 mb-2">Mis Gorras & Historial de Posesión</h2>
                        <p class="card-text text-secondary small mb-0">
                            Consulta las piezas exclusivas que actualmente están bajo tu custodia verificada y aquellas que formaron parte de tu colección en bloques anteriores.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <span class="text-secondary small font-monospace text-uppercase">En Posesión</span>
                    <div class="my-2">
                        <span class="h2 fw-bold text-success font-monospace"><?php echo count($gorrasActuales); ?></span>
                    </div>
                    <span class="badge bg-success-subtle text-success font-monospace small align-self-start">Activas Hoy</span>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card h-100 border-secondary-subtle">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <span class="text-secondary small font-monospace text-uppercase">Historial</span>
                    <div class="my-2">
                        <span class="h2 fw-bold text-warning font-monospace"><?php echo count($gorrasPasadas); ?></span>
                    </div>
                    <span class="badge bg-warning-subtle text-warning font-monospace small align-self-start">Transferidas</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================== -->
    <!-- APARTADO 1: GORRAS EN POSESIÓN (COLAPSABLE CON MOSTRAR / OCULTAR)         -->
    <!-- ======================================================================== -->
    <div class="card border-secondary-subtle my-4 shadow-sm" id="seccionGorrasPosesion">
        <div class="card-header bg-dark border-secondary-subtle py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="text-white font-monospace fw-bold small text-uppercase">
                    <i class="bi bi-shield-check text-success me-2"></i> Gorras en posesión
                </span>
                <span class="badge bg-success-subtle text-success font-monospace">TOTAL: <?php echo count($gorrasActuales); ?></span>
            </div>
            <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGorrasPosesion" aria-expanded="true" aria-controls="collapseGorrasPosesion">
                <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar
            </button>
        </div>

        <div class="collapse show" id="collapseGorrasPosesion">
            <div class="card-body p-4">
                <?php if (empty($gorrasActuales)): ?>
                    <div class="text-center py-4">
                        <p class="text-secondary font-monospace small mb-3">Actualmente no tienes gorras asignadas bajo tu posesión.</p>
                        <a href="catalogo.php" class="btn btn-outline-info btn-sm font-monospace">Explorar Catálogo</a>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-2 row-cols-lg-4 g-4">
                        <?php foreach ($gorrasActuales as $cap): ?>
                            <div class="col">
                                <div class="card h-100 border-success-subtle shadow-sm overflow-hidden">
                                    <div class="position-relative bg-dark text-center" style="height: 220px; overflow: hidden;">
                                        <img src="<?php echo htmlspecialchars($cap['imagen_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                             class="w-100 h-100 object-fit-cover"
                                             alt="<?php echo htmlspecialchars($cap['modelo'], ENT_QUOTES, 'UTF-8'); ?>"
                                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=600&q=80';">
                                        <div class="position-absolute top-0 start-0 m-2">
                                            <span class="badge bg-success text-white font-monospace fw-bold shadow-sm">
                                                ● EN POSESIÓN
                                            </span>
                                        </div>
                                        <div class="position-absolute top-0 end-0 m-2">
                                            <span class="badge bg-black text-info border border-secondary-subtle font-monospace fw-bold shadow-sm">
                                                <?php echo htmlspecialchars($cap['id'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <div>
                                            <span class="text-secondary font-monospace small text-uppercase d-block" style="font-size: 0.72rem;">
                                                <?php echo htmlspecialchars($cap['coleccion'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <h5 class="card-title text-white fw-bold fs-6 mt-1 mb-2">
                                                <?php echo htmlspecialchars($cap['modelo'], ENT_QUOTES, 'UTF-8'); ?>
                                            </h5>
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

                                        <div class="pt-2 border-top border-secondary-subtle">
                                            <button type="button" class="btn btn-outline-info btn-sm w-100 font-monospace fw-semibold d-flex align-items-center justify-content-center gap-1"
                                                    onclick="abrirTrazabilidad(<?php echo htmlspecialchars(json_encode($cap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="bi bi-clock-history"></i>
                                                <span>Ver Trazabilidad</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ======================================================================== -->
    <!-- APARTADO 2: HISTORIAL DE GORRAS (COLAPSABLE CON MOSTRAR / OCULTAR)        -->
    <!-- ======================================================================== -->
    <div class="card border-secondary-subtle my-4 shadow-sm" id="seccionHistorialGorras">
        <div class="card-header bg-dark border-secondary-subtle py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="text-white font-monospace fw-bold small text-uppercase">
                    <i class="bi bi-arrow-left-right text-warning me-2"></i> Historial de gorras
                </span>
                <span class="badge bg-warning-subtle text-warning font-monospace">TOTAL: <?php echo count($gorrasPasadas); ?></span>
            </div>
            <button class="btn btn-outline-secondary btn-sm font-monospace" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHistorialGorras" aria-expanded="true" aria-controls="collapseHistorialGorras">
                <i class="bi bi-chevron-expand me-1"></i> Mostrar / Ocultar
            </button>
        </div>

        <div class="collapse show" id="collapseHistorialGorras">
            <div class="card-body p-4">
                <?php if (empty($gorrasPasadas)): ?>
                    <div class="text-center py-4">
                        <p class="text-secondary font-monospace small mb-0">No tienes registros de gorras que te hayan pertenecido anteriormente.</p>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-2 row-cols-lg-4 g-4">
                        <?php foreach ($gorrasPasadas as $cap): ?>
                            <div class="col">
                                <div class="card h-100 border-secondary-subtle shadow-sm overflow-hidden">
                                    <div class="position-relative bg-dark text-center" style="height: 220px; overflow: hidden;">
                                        <img src="<?php echo htmlspecialchars($cap['imagen_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                             class="w-100 h-100 object-fit-cover"
                                             alt="<?php echo htmlspecialchars($cap['modelo'], ENT_QUOTES, 'UTF-8'); ?>"
                                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=600&q=80';">
                                        <div class="position-absolute top-0 start-0 m-2">
                                            <span class="badge bg-warning text-dark font-monospace fw-bold shadow-sm">
                                                HISTORIAL
                                            </span>
                                        </div>
                                        <div class="position-absolute top-0 end-0 m-2">
                                            <span class="badge bg-black text-info border border-secondary-subtle font-monospace fw-bold shadow-sm">
                                                <?php echo htmlspecialchars($cap['id'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <div>
                                            <span class="text-secondary font-monospace small text-uppercase d-block" style="font-size: 0.72rem;">
                                                <?php echo htmlspecialchars($cap['coleccion'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <h5 class="card-title text-white fw-bold fs-6 mt-1 mb-2">
                                                <?php echo htmlspecialchars($cap['modelo'], ENT_QUOTES, 'UTF-8'); ?>
                                            </h5>
                                            <div class="mb-2">
                                                <span class="text-secondary font-monospace text-uppercase d-block" style="font-size: 0.68rem;">Custodio Actual:</span>
                                                <span class="font-monospace small text-light d-block text-truncate" title="<?php echo htmlspecialchars($cap['dueno_actual'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?php echo htmlspecialchars($cap['dueno_actual'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="pt-2 border-top border-secondary-subtle">
                                            <button type="button" class="btn btn-outline-warning btn-sm w-100 font-monospace fw-semibold d-flex align-items-center justify-content-center gap-1"
                                                    onclick="abrirTrazabilidad(<?php echo htmlspecialchars(json_encode($cap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="bi bi-clock-history"></i>
                                                <span>Ver Trazabilidad</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</main>

<!-- MODAL DE TRAZABILIDAD -->
<div class="modal fade" id="modalTrazabilidad" tabindex="-1" aria-labelledby="modalTrazabilidadLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark border-secondary-subtle shadow-2xl">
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
            <div class="modal-body p-4">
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
                <div class="d-flex flex-column gap-3" id="timelineContainer"></div>
            </div>
            <div class="modal-footer border-secondary-subtle py-2">
                <button type="button" class="btn btn-secondary btn-sm font-monospace" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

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