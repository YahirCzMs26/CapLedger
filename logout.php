<?php
/**
 * ============================================================================
 * ARCHIVO: logout.php
 * ============================================================================
 * Cierra la sesión activa del usuario de forma segura y redirige al login.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vaciar y destruir la sesión PHP
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redireccionar a la vista de login
header("Location: index.php");
exit;

