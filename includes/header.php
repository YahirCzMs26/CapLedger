<?php
/**
 * ============================================================================
 * ARCHIVO: includes/header.php
 * ============================================================================
 * Encabezado modular HTML5 con Bootstrap 5 (versión 5.3.3) y soporte nativo
 * para modo oscuro (data-bs-theme="dark"), tipografía monoespaciada para
 * hashes criptográficos y componentes de diseño limpios y colaborativos.
 * ============================================================================
 */
date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$rolActual = $_SESSION['rol'] ?? 'USUARIO';
$nombreUsuario = $_SESSION['usuario'] ?? 'Invitado';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- SEGURIDAD: htmlspecialchars() convierte caracteres especiales en texto plano para evitar ataques XSS. -->
    <title><?php echo htmlspecialchars($pageTitle ?? 'CapLaguer - Custodia Criptográfica de Gorras', ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Bootstrap 5.3.3 CSS (Framework UI nativo y colaborativo) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons 1.11.3 (Iconografía estándar) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Fonts: Geist & JetBrains Mono para telemetría y hashes de blockchain -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Estilos de refinamiento técnico sin sobreescribir la arquitectura de Bootstrap -->
    <style>
        :root {
            --bs-body-font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-body-bg: #0b0f17;
            --bs-body-color: #dfe2ee;
        }
        .font-monospace, code, pre, .hash-code {
            font-family: 'JetBrains Mono', monospace !important;
        }
        .card {
            border-color: rgba(255, 255, 255, 0.08);
            background-color: #111827;
            transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .card:hover {
            border-color: rgba(0, 229, 255, 0.3);
        }
        .badge-cyan {
            background-color: rgba(0, 229, 255, 0.15);
            color: #00e5ff;
            border: 1px solid rgba(0, 229, 255, 0.3);
        }
        .badge-emerald {
            background-color: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .badge-amber {
            background-color: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .badge-crimson {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        .pulse-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            box-shadow: 0 0 8px rgba(16, 185, 129, 0.8);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

