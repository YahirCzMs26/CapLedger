<?php
date_default_timezone_set('America/Mexico_City');

/**
 * ============================================================================
 * PROYECTO: CAPLAGUER - MICRO-CADENA DE CUSTODIA DE GORRAS EXCLUSIVAS
 * ARCHIVO: formulario.php (CAPA CENTRAL DE CONEXIÓN Y ACCESO A DATOS)
 * ============================================================================
 * PROPÓSITO:
 * Archivo central procedural para la conexión hacia PostgreSQL mediante PDO
 * y provisión de funciones directas para consultar y persistir:
 *  1. 'gorras'        -> Catálogo físico con chip NFC y estado de custodia.
 *  2. 'duenos'        -> Coleccionistas, boutiques y bóveda génesis.
 *  3. 'transacciones' -> Libro mayor inmutable append-only de bloques minados.
 *
 * EXPLICACIÓN PEDAGÓGICA // EQUIVALENCIA PYTHON / GOOGLE COLAB (CONEXIÓN BD):
 * En Python (Colab / Backend):
 *     import psycopg2
 *     conexion = psycopg2.connect(host="...", dbname="...", user="...", password="...")
 *     cursor = conexion.cursor()
 *
 * En PHP nativo:
 *     Usamos la extensión PDO (PHP Data Objects): $pdo = new PDO($dsn, $user, $pass).
 *     PDO abstrae el acceso al motor PostgreSQL y gestiona sentencias preparadas
 *     nativas (Prepared Statements) para prevenir inyecciones SQL (SQL Injection).
 * ============================================================================
 */

// Parámetros de conexión a PostgreSQL
$db_host = 'localhost';
$db_port = '5432';
$db_name = 'capledger_db';
$db_user = 'postgres';
$db_pass = '123456789';

$pdo = null;
$db_error_message = null;

try {
    // DSN (Data Source Name): Especifica driver (pgsql), servidor, puerto y base de datos
    $dsn = "pgsql:host={$db_host};port={$db_port};dbname={$db_name};options='--client_encoding=UTF8'";

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones ante fallos
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Arreglos asociativos ['columna' => valor]
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Consultas preparadas reales en el motor
    ];

    $pdo = new PDO($dsn, $db_user, $db_pass, $opciones);

} catch (PDOException $e) {
    $db_error_message = $e->getMessage();
}

/**
 * Verifica si la conexión con PostgreSQL está activa.
 * Equivalente a: if conexion is not None:
 * @return bool
 */
function estaConectadoBD() {
    global $pdo;
    return ($pdo !== null);
}

// ============================================================================
// FUNCIONES PROCEDURALES: TABLA 'gorras'
// ============================================================================

/**
 * Consulta el catálogo de gorras con filtros opcionales de estado y búsqueda textual.
 * Equivalente a: cursor.execute("SELECT ... WHERE ...")
 */
function obtenerGorras($conexion, $estatus = 'ALL', $busqueda = '') {
    if (!$conexion) return [];

    $sql = "SELECT g.*, 
                   COALESCE(d.nombre, 'Génesis CapLaguer') AS nombre_dueno,
                   COALESCE(d.direccion_wallet, '0x0000...0000 (Génesis CapLaguer)') AS dueno_actual
            FROM gorras g
            LEFT JOIN duenos d ON g.dueno_actual_id = d.id_dueno
            WHERE 1=1";
    
    $params = [];

    if ($estatus !== 'ALL' && in_array($estatus, ['DISPONIBLE', 'ASIGNADA', 'BLOQUEADA'])) {
        $sql .= " AND g.estatus = :estatus";
        $params[':estatus'] = $estatus;
    }

    if (!empty(trim($busqueda))) {
        $sql .= " AND (g.id ILIKE :busq OR g.modelo ILIKE :busq OR g.coleccion ILIKE :busq OR g.nfc_uid ILIKE :busq)";
        $params[':busq'] = '%' . trim($busqueda) . '%';
    }

    $sql .= " ORDER BY g.id ASC";

    // SEGURIDAD: Uso de sentencias preparadas (prepare/execute) para evitar Inyección SQL.
    $stmt = $conexion->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Obtiene la información detallada de una gorra específica por su ID.
 */
function obtenerGorraPorId($conexion, $gorraId) {
    if (!$conexion) return false;

    $sql = "SELECT g.*, 
                   COALESCE(d.nombre, 'Génesis CapLaguer') AS nombre_dueno,
                   COALESCE(d.direccion_wallet, '0x0000...0000 (Génesis CapLaguer)') AS dueno_actual
            FROM gorras g
            LEFT JOIN duenos d ON g.dueno_actual_id = d.id_dueno
            WHERE g.id = :id LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([':id' => $gorraId]);
    return $stmt->fetch();
}

/**
 * Registra una nueva gorra física en el catálogo.
 */
function registrarGorra($conexion, $datos) {
    if (!$conexion) return false;

    $sql = "INSERT INTO gorras (id, modelo, coleccion, nfc_uid, color_nombre, color_hex, imagen_url, estatus, dueno_actual_id, ultimo_bloque_id)
            VALUES (:id, :modelo, :coleccion, :nfc_uid, :color_nombre, :color_hex, :imagen_url, :estatus, :dueno_actual_id, :ultimo_bloque_id)";
    $stmt = $conexion->prepare($sql);
    return $stmt->execute([
        ':id'               => $datos['id'],
        ':modelo'           => $datos['modelo'],
        ':coleccion'        => $datos['coleccion'],
        ':nfc_uid'          => $datos['nfc_uid'],
        ':color_nombre'     => $datos['color_nombre'],
        ':color_hex'        => $datos['color_hex'],
        ':imagen_url'       => $datos['imagen_url'],
        ':estatus'          => $datos['estatus'] ?? 'DISPONIBLE',
        ':dueno_actual_id'  => $datos['dueno_actual_id'] ?? 1,
        ':ultimo_bloque_id' => $datos['ultimo_bloque_id'] ?? null
    ]);
}

// ============================================================================
// FUNCIONES PROCEDURALES: TABLA 'duenos'
// ============================================================================

/**
 * Obtiene la lista de custodios/propietarios para los selectores del formulario.
 */
function obtenerDuenos($conexion) {
    if (!$conexion) return [];
    // SEGURIDAD: Uso de sentencias preparadas (prepare/execute) para evitar Inyección SQL.
    $stmt = $conexion->prepare("SELECT id_dueno, nombre, correo, direccion_wallet, tipo, fecha_registro FROM duenos ORDER BY id_dueno ASC");
    $stmt->execute();
    return $stmt->fetchAll();
}

// ============================================================================
// FUNCIONES PROCEDURALES: TABLA 'transacciones' (LIBRO MAYOR / CADENA DE BLOQUES)
// ============================================================================

/**
 * Obtiene el último bloque minado para extraer el puntero criptográfico 'hash_anterior'.
 */
function obtenerUltimoBloque($conexion) {
    if (!$conexion) return false;
    // SEGURIDAD: Uso de sentencias preparadas (prepare/execute) para evitar Inyección SQL.
    $stmt = $conexion->prepare("SELECT * FROM transacciones ORDER BY timestamp_utc DESC, id_bloque DESC LIMIT 1");
    $stmt->execute();
    return $stmt->fetch();
}

/**
 * Obtiene todos los bloques del libro mayor inmutable.
 */
function obtenerTodosLosBloques($conexion) {
    if (!$conexion) return [];
    // SEGURIDAD: Uso de sentencias preparadas (prepare/execute) para evitar Inyección SQL.
    $stmt = $conexion->prepare("SELECT * FROM transacciones ORDER BY timestamp_utc DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Obtiene la trazabilidad histórica de traspasos para una gorra específica.
 */
function obtenerHistorialGorra($conexion, $gorraId) {
    if (!$conexion) return [];
    $stmt = $conexion->prepare("SELECT * FROM transacciones WHERE gorra_id = :gorra_id ORDER BY timestamp_utc ASC");
    $stmt->execute([':gorra_id' => $gorraId]);
    return $stmt->fetchAll();
}

/**
 * Registra un nuevo bloque minado en la base de datos de manera atómica (ACID).
 * Inserta el bloque en 'transacciones' y actualiza el estado de la gorra en 'gorras'.
 */
function registrarTransaccionBloque($conexion, $bloque) {
    if (!$conexion) return false;

    try {
        $conexion->beginTransaction();

        // 1. Insertar nuevo bloque
        $sqlBloque = "INSERT INTO transacciones 
            (id_bloque, gorra_id, due_ant, due_act, costo, divisa, timestamp_utc, hash_anterior, nonce, hash_bloque, datos_json)
            VALUES (:id_bloque, :gorra_id, :due_ant, :due_act, :costo, :divisa, :timestamp_utc, :hash_anterior, :nonce, :hash_bloque, :datos_json)";
        $stmtBloque = $conexion->prepare($sqlBloque);
        $stmtBloque->execute([
            ':id_bloque'      => $bloque['id_bloque'],
            ':gorra_id'       => $bloque['gorra_id'],
            ':due_ant'        => $bloque['due_ant'],
            ':due_act'        => $bloque['due_act'],
            ':costo'          => $bloque['costo'],
            ':divisa'         => $bloque['divisa'],
            ':timestamp_utc'  => $bloque['timestamp_utc'],
            ':hash_anterior'  => $bloque['hash_anterior'],
            ':nonce'          => $bloque['nonce'],
            ':hash_bloque'    => $bloque['hash_bloque'],
            ':datos_json'     => $bloque['datos_json'],
        ]);

        // 2. Actualizar estado y puntero de la gorra transferida
        $sqlGorra = "UPDATE gorras 
                     SET estatus = 'ASIGNADA', 
                         ultimo_bloque_id = :id_bloque
                     WHERE id = :gorra_id";
        $stmtGorra = $conexion->prepare($sqlGorra);
        $stmtGorra->execute([
            ':id_bloque' => $bloque['id_bloque'],
            ':gorra_id'  => $bloque['gorra_id']
        ]);

        $conexion->commit();
        return true;

    } catch (Exception $e) {
        $conexion->rollBack();
        error_log("Error al persistir bloque: " . $e->getMessage());
        return false;
    }
}
/**
 * Obtiene las gorras que pertenecen actualmente al usuario y aquellas
 * que estuvieron bajo su custodia en transacciones pasadas.
 */
function obtenerMisGorras($conexion, $usuarioId, $nombreUsuario) {
    if (!$conexion) return ['actuales' => [], 'anteriores' => []];

    // 1. Obtener todas las gorras con su dueño actual
    $todasGorras = obtenerGorras($conexion, 'ALL', '');

    // 2. Obtener todas las transacciones donde participó el usuario (como dueño anterior o nuevo)
    $stmt = $conexion->prepare("
        SELECT DISTINCT gorra_id 
        FROM transacciones 
        WHERE due_ant ILIKE :patron OR due_act ILIKE :patron
    ");
    $stmt->execute([':patron' => '%' . trim($nombreUsuario) . '%']);
    $idsHistoricos = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $actuales = [];
    $anteriores = [];

    foreach ($todasGorras as $gorra) {
        $esDuenoActual = ((int)$gorra['dueno_actual_id'] === (int)$usuarioId)
                      || (stripos($gorra['dueno_actual'], $nombreUsuario) !== false)
                      || (stripos($gorra['nombre_dueno'], $nombreUsuario) !== false);

        if ($esDuenoActual) {
            $actuales[] = $gorra;
        } elseif (in_array($gorra['id'], $idsHistoricos, true)) {
            $anteriores[] = $gorra;
        }
    }

    return [
        'actuales'   => $actuales,
        'anteriores' => $anteriores
    ];
}
?>
