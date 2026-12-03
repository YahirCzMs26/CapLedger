<?php
/**
 * ============================================================================
 * ARCHIVO: includes/footer.php
 * ============================================================================
 * Pie de página modular con Bootstrap 5.
 * Provee la inclusión del script interactivo de Bootstrap (bundle JS)
 * y actualización en vivo del reloj con zona horaria de Ciudad de México.
 * ============================================================================
 */
?>
<footer class="mt-auto py-3 bg-black border-top border-secondary-subtle text-secondary small">
    <div class="container-fluid px-lg-4 text-center">
        <span>&copy; <?php echo date('Y'); ?> CapLaguer. Todos los derechos reservados.</span>
    </div>
</footer>
<!-- Notificación Toast Global para Copiado de Hash -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="toastCopiadoHash" class="toast align-items-center text-bg-dark border border-success-subtle shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body font-monospace small d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <div>
                    <strong class="text-success d-block">Hash SHA-256 Copiado</strong>
                    <span class="text-secondary" id="toastHashPreview">0x...</span>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
        </div>
    </div>
</div>

<!-- Función Global: Copiar Hash + Toast + Feedback en Botón -->
<script>
    function copiarHash(hashTexto, btnElement = null) {
        if (!hashTexto) return;

        navigator.clipboard.writeText(hashTexto).then(() => {
            // 1. Mostrar vista previa corta en el Toast
            const previewEl = document.getElementById('toastHashPreview');
            if (previewEl) {
                previewEl.textContent = hashTexto.length > 24
                    ? hashTexto.substring(0, 12) + '...' + hashTexto.substring(hashTexto.length - 10)
                    : hashTexto;
            }

            // 2. Disparar Toast nativo de Bootstrap 5
            const toastEl = document.getElementById('toastCopiadoHash');
            if (toastEl && window.bootstrap) {
                const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2500 });
                toast.show();
            }

            // 3. Feedback visual temporal en el botón presionado
            if (btnElement) {
                const iconoOriginal = btnElement.innerHTML;
                btnElement.innerHTML = '<i class="bi bi-check2 text-success"></i>';
                btnElement.classList.replace('btn-outline-secondary', 'btn-outline-success');
                setTimeout(() => {
                    btnElement.innerHTML = iconoOriginal;
                    btnElement.classList.replace('btn-outline-success', 'btn-outline-secondary');
                }, 1800);
            }
        }).catch(err => {
            console.error('Error al copiar al portapapeles:', err);
        });
    }
</script>
<!-- Bootstrap 5.3.3 JS Bundle con Popper (Librería nativa) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- Script de reloj en vivo (Zona horaria: America/Mexico_City) -->
<script>
    function updateClock() {
        const el = document.getElementById('nav-clock');
        if (el) {
            const now = new Date();
            const parts = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'America/Mexico_City',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).formatToParts(now);
            const p = {};
            parts.forEach(({type, value}) => { p[type] = value; });
            el.textContent = `${p.year}-${p.month}-${p.day} ${p.hour}:${p.minute}:${p.second}`;
        }
    }
    setInterval(updateClock, 1000);
</script>
<!-- Biblioteca Driver.js -->
<script src="<?= $baseUrl ?>/node_modules/driver.js/dist/driver.js.iife.js"></script>

<!-- Configuración de recorridos guiados -->
<script src="<?= $baseUrl ?>/assets/js/guia.js"></script>
</body>
</html>
