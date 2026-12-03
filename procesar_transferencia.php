<?php
date_default_timezone_set('America/Mexico_City');

/**
 * ============================================================================
 * PROYECTO: CAPLAGUER - SITIO WEB BLOCKCHAIN PARA GORRAS EXCLUSIVAS
 * ARCHIVO: procesar_transferencia.php
 * ============================================================================
 * MOTOR PROCEDURAL DE TRANSFERENCIA, SERIALIZACIÓN JSON Y MINADO POW
 * ============================================================================
 * Este archivo implementa el ciclo completo de creación de un bloque:
 *  1. Control de acceso por roles (solo ADMIN).
 *  2. Recepción de datos del traspaso de custodia.
 *  3. Enlace con el bloque previo mediante 'hash_anterior' (puntero criptográfico).
 *  4. Serialización JSON canónica (Equivalente a 'import json' en Python).
 *  5. Algoritmo de minado Proof-of-Work (Equivalente a 'import hashlib' y bucle PoW).
 *  6. Persistencia atómica en PostgreSQL mediante PDO.
 * ============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Control de acceso por roles: Solo el rol de Administrador puede minar bloques
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ADMIN') {
    die("Acceso restringido: Se requieren permisos de Administrador para minar bloques.");
}

require_once __DIR__ . '/formulario.php';

// Validar que la solicitud sea enviada por método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

// 2. Recepción y saneamiento de entradas del formulario
$gorraId = trim($_POST['gorra_id'] ?? '');
$dueAnt  = trim($_POST['due_ant'] ?? '');
$dueAct  = trim($_POST['due_act'] ?? '');
$costo   = floatval($_POST['costo'] ?? 0.0);
$divisa  = trim($_POST['divisa'] ?? 'USD');

if (empty($gorraId) || empty($dueAct)) {
    $_SESSION['flash_error'] = "El ID de la gorra y el Nuevo Dueño (due_act) son obligatorios.";
    header('Location: admin.php');
    exit;
}

// Verificar que la gorra no se encuentre con estatus BLOQUEADA
$gorraInfo = obtenerGorraPorId($pdo, $gorraId);
if ($gorraInfo && $gorraInfo['estatus'] === 'BLOQUEADA') {
    $_SESSION['flash_error'] = "Operación abortada: La gorra {$gorraId} está BLOQUEADA por litigio de custodia.";
    header('Location: admin.php');
    exit;
}

// 3. Obtener el hash del último bloque registrado en la base de datos
// Si no hay bloques previos, se utiliza el hash génesis de 64 ceros
$ultimoBloque = obtenerUltimoBloque($pdo);
$hashAnterior = ($ultimoBloque && !empty($ultimoBloque['hash_bloque']))
    ? $ultimoBloque['hash_bloque']
    : '0000000000000000000000000000000000000000000000000000000000000000';

// 4. Generar el identificador del nuevo bloque y estampa temporal UTC
$todosBloques = obtenerTodosLosBloques($pdo);
$idNuevoBloque = 'BLK-2024-' . str_pad((string)(count($todosBloques) + 1), 5, '0', STR_PAD_LEFT);
$timestampPost = trim($_POST['timestamp'] ?? '');
$timestampUtc  = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $timestampPost)
    ? $timestampPost
    : gmdate('Y-m-d\TH:i:s\Z');

// 5. Estructurar el arreglo asociativo con la carga útil (payload) del bloque
$payloadBloque = [
    'id_bloque'     => $idNuevoBloque,
    'gorraId'       => $gorraId,
    'due_ant'       => $dueAnt,
    'due_act'       => $dueAct,
    'costo'         => $costo,
    'divisa'        => $divisa,
    'timestamp'     => $timestampUtc,
    'hash_anterior' => $hashAnterior
];

/**
 * ============================================================================
 * EXPLICACIÓN PEDAGÓGICA // EQUIVALENCIA PYTHON (GOOGLE COLAB) - JSON:
 * En Python (Colab):
 *     import json
 *     datos_json = json.dumps(payload_bloque, sort_keys=True)
 * 
 * En PHP nativo:
 *     Usamos json_encode($payloadBloque).
 *     Serializa el arreglo asociativo en una cadena JSON estandarizada y canónica,
 *     evitando que variaciones de formato alteren el cálculo del hash resultante.
 * ============================================================================
 */
$datos_json = json_encode($payloadBloque, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

/**
 * ============================================================================
 * EXPLICACIÓN PEDAGÓGICA // ALGORITMO DE MINADO PROOF-OF-WORK (PoW):
 * En Python (Colab probamos):
 *     import hashlib
 *     # (Nota: En Colab se exploró con md5, pero para el consenso final usamos SHA-256)
 *     nonce = 0
 *     while True:
 *         candidato = datos_json + str(nonce)
 *         hash_candidate = hashlib.sha256(candidato.encode('utf-8')).hexdigest()
 *         if hash_candidate.startswith("0000"):
 *             HASH = hash_candidate
 *             break
 *         nonce += 1
 * 
 * En PHP nativo adaptamos exactamente la misma lógica:
 *  - 'hash("sha256", $candidato)' equivale a hashlib.sha256().hexdigest().
 *  - 'str_starts_with($hash_candidato, "0000")' equivale a hash_candidate.startswith("0000").
 *  - El bucle busca un número 'nonce' que resuelva la dificultad de 4 ceros iniciales.
 * ============================================================================
 */
$dificultad = "0000"; // Regla de consenso fija: Dificultad de cuatro ceros ('0000...')
$nonceMinadoRaw = trim($_POST['nonce_minado'] ?? '');
$hashMinado     = strtolower(trim($_POST['hash_minado'] ?? ''));

$nonce = 0;
$hash_bloque = "";
$minadoVerificado = false;

// Verificación en un solo paso del PoW ejecutado en vivo en el navegador
if ($nonceMinadoRaw !== '' && ctype_digit($nonceMinadoRaw) && $hashMinado !== '') {
    $nonceCandidato = (int)$nonceMinadoRaw;
    $hashVerificado = hash('sha256', $datos_json . $nonceCandidato);

    if ($hashVerificado === $hashMinado && str_starts_with($hashVerificado, $dificultad)) {
        $nonce = $nonceCandidato;
        $hash_bloque = $hashVerificado;
        $minadoVerificado = true;
    }
}

// Respaldo de seguridad: si no llegan valores válidos o no coinciden, minar en PHP con objetivo '0000'
if (!$minadoVerificado) {
    while (true) {
        // Concatenación del JSON canónico con el nonce evaluado
        $candidatoTexto = $datos_json . $nonce;

        // Función nativa de hashing criptográfico SHA-256 (huella de 64 caracteres)
        $hash_candidato = hash('sha256', $candidatoTexto);

        // Verificación de dificultad: ¿el hash inicia con "0000"?
        if (str_starts_with($hash_candidato, $dificultad)) {
            $hash_bloque = $hash_candidato; // ¡Nonce válido encontrado!
            break; // Romper el ciclo de minado
        }

        $nonce++;

        // Límite de seguridad para evitar tiempos infinitos de ejecución
        if ($nonce >= 5000000) {
            die("Límite de 5,000,000 iteraciones alcanzado sin encontrar el nonce.");
        }
    }
}

// 6. Persistencia atómica del bloque minado en PostgreSQL mediante PDO
$nuevoBloque = [
    'id_bloque'      => $idNuevoBloque,
    'gorra_id'       => $gorraId,
    'due_ant'        => $dueAnt,
    'due_act'        => $dueAct,
    'costo'          => $costo,
    'divisa'         => $divisa,
    'timestamp_utc'  => $timestampUtc,
    'hash_anterior'  => $hashAnterior,
    'nonce'          => $nonce,
    'hash_bloque'    => $hash_bloque,
    'datos_json'     => $datos_json,
];

if (estaConectadoBD()) {
    $insertado = registrarTransaccionBloque($pdo, $nuevoBloque);
    if ($insertado) {
        $_SESSION['flash_success'] = "¡Bloque {$idNuevoBloque} minado y registrado exitosamente en PostgreSQL! Nonce: {$nonce} | Hash: {$hash_bloque}";
    } else {
        $_SESSION['flash_error'] = "Ocurrió un error al registrar el bloque en PostgreSQL.";
    }
} else {
    $_SESSION['flash_error'] = "No hay conexión a PostgreSQL para registrar el bloque.";
}

// Redireccionar a la consola de administración para visualizar el nuevo bloque
header('Location: admin.php');
exit;
?>
