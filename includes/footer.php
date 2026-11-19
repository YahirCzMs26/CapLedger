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
</body>
</html>
