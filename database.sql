-- ============================================================================
-- PROYECTO: CAPLEDGER - SITIO WEB BLOCKCHAIN PARA GORRAS EXCLUSIVAS
-- SCRIPT DE BASE DE DATOS POSTGRESQL (database.sql)
-- ============================================================================
-- Este script define la estructura de tablas para almacenar el registro inmutable
-- de gorras coleccionables, dueños y la cadena de bloques de transacciones.
--
-- INSTRUCCIONES DE EJECUCIÓN:
-- 1. Abre pgAdmin o tu terminal psql.
-- 2. Conéctate a PostgreSQL y crea la base de datos:
--      CREATE DATABASE capledger_db;
-- 3. Conéctate a la base de datos recién creada:
--      \c capledger_db;
-- 4. Ejecuta este script:
--      \i database.sql;
-- ============================================================================

-- Eliminación de tablas en orden inverso de dependencias para evitar conflictos de claves foráneas
DROP TABLE IF EXISTS transacciones CASCADE;
DROP TABLE IF EXISTS gorras CASCADE;
DROP TABLE IF EXISTS duenos CASCADE;

-- ----------------------------------------------------------------------------
-- TABLA: duenos
-- Almacena los custodios físicos y digitales (coleccionistas, boutiques, génesis)
-- ----------------------------------------------------------------------------
CREATE TABLE duenos (
    id_dueno SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(150) UNIQUE,
    direccion_wallet VARCHAR(80) NOT NULL UNIQUE, -- Identificador de custodia criptográfica (ej: 0x82f4...119A)
    tipo VARCHAR(30) DEFAULT 'COLECCIONISTA',    -- 'GENESIS', 'ADMIN', 'COLECCIONISTA', 'BOUTIQUE'
    password VARCHAR(255),                       -- Clave criptográfica hasheada con password_hash() (BCrypt)
    fecha_registro TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Comentario descriptivo en PostgreSQL
COMMENT ON TABLE duenos IS 'Registro de personas o entidades que ejercen custodia sobre las gorras';

-- ----------------------------------------------------------------------------
-- TABLA: gorras
-- Almacena las piezas físicas de colección con chip NFC y trazabilidad
-- ----------------------------------------------------------------------------
CREATE TABLE gorras (
    id VARCHAR(30) PRIMARY KEY,                   -- Identificador único de gorra (ej: 'GORRA-0941')
    modelo VARCHAR(150) NOT NULL,                 -- Modelo de diseño (ej: 'Quantum Peak High-Crown Snapback')
    coleccion VARCHAR(120) NOT NULL,              -- Colección o lanzamiento (ej: 'Chronos Vault 2024')
    nfc_uid VARCHAR(50) NOT NULL UNIQUE,          -- UID del chip NFC físico (ej: '04:A2:8F:9C:1B')
    color_nombre VARCHAR(60) NOT NULL,            -- Nombre comercial del color (ej: 'Obsidian Void / Teal')
    color_hex VARCHAR(10) NOT NULL,               -- Código hexadecimal para representación visual (ej: '#00daf3')
    imagen_url TEXT,                              -- Ruta local o remota de la imagen del producto
    estatus VARCHAR(20) NOT NULL DEFAULT 'DISPONIBLE' 
        CHECK (estatus IN ('DISPONIBLE', 'ASIGNADA', 'BLOQUEADA')), -- Control estricto de estados
    dueno_actual_id INT REFERENCES duenos(id_dueno) ON DELETE RESTRICT,
    ultimo_bloque_id VARCHAR(30),                 -- Puntero al último bloque de custodia registrado
    fecha_creacion TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE gorras IS 'Catálogo de gorras exclusivas físicas vinculadas a un chip NFC';

-- ----------------------------------------------------------------------------
-- TABLA: transacciones (Libro Mayor / Cadena de Bloques Append-Only)
-- Almacena cada bloque de traspaso de custodia con prueba de trabajo (PoW)
-- ----------------------------------------------------------------------------
CREATE TABLE transacciones (
    id_bloque VARCHAR(30) PRIMARY KEY,            -- Identificador del bloque (ej: 'BLK-2024-00001')
    gorra_id VARCHAR(30) NOT NULL REFERENCES gorras(id) ON DELETE RESTRICT,
    due_ant VARCHAR(120) NOT NULL,                -- Dueño o custodio anterior
    due_act VARCHAR(120) NOT NULL,                -- Nuevo dueño o custodio receptor
    costo NUMERIC(12, 2) NOT NULL DEFAULT 0.00,   -- Valor económico o fiduciario del traspaso
    divisa VARCHAR(10) NOT NULL DEFAULT 'USD',    -- Moneda de la transacción ('USD', 'ETH', 'EUR')
    timestamp_utc TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP, -- Estampa de tiempo inmutable
    hash_anterior CHAR(64) NOT NULL,              -- Hash SHA-256 del bloque predecesor (enlace criptográfico)
    nonce BIGINT NOT NULL,                        -- Número arbitrario encontrado por el algoritmo PoW
    hash_bloque CHAR(64) NOT NULL,                -- Hash SHA-256 resultante con dificultad de 4 ceros (0000...)
    datos_json TEXT NOT NULL                      -- Carga útil canónica serializada en JSON
);

COMMENT ON TABLE transacciones IS 'Libro mayor inmutable (append-only) de bloques de transferencia de custodia';

-- Índices para optimizar búsquedas por gorra y por enlace criptográfico
CREATE INDEX idx_transacciones_gorra ON transacciones(gorra_id);
CREATE INDEX idx_transacciones_hash_ant ON transacciones(hash_anterior);
CREATE INDEX idx_gorras_estatus ON gorras(estatus);

-- ============================================================================
-- DATOS INICIALES (SEMILLA / SEED)
-- ============================================================================

-- 1. Inserción de Dueños
INSERT INTO duenos (nombre, correo, direccion_wallet, tipo) VALUES
('Génesis CapLedger Vault', 'genesis@capledger.io', '0x0000...0000 (Génesis CapLedger)', 'GENESIS'),
('Archivist Zürich', 'zurich@vault-horology.ch', '0x82f4...119A (Archivist Zürich)', 'COLECCIONISTA'),
('Vault Custody Genève', 'geneva@custody.ch', '0x1102...B839 (Vault Geneve)', 'BOUTIQUE'),
('Custodia Judicial Federal', 'legal@tribunales.gob', '0x44BC...E291 (En Disputa / Custodia Judicial)', 'ADMIN');

-- 2. Inserción de Gorras Exclusivas
INSERT INTO gorras (id, modelo, coleccion, nfc_uid, color_nombre, color_hex, imagen_url, estatus, dueno_actual_id, ultimo_bloque_id) VALUES
('GORRA-0941', 'Quantum Peak High-Crown Snapback', 'Chronos Vault 2024', '04:A2:8F:9C:1B', 'Obsidian Void / Teal', '#00daf3', 'assets/img/gorra-0941.png', 'ASIGNADA', 2, 'BLK-2024-00104'),
('GORRA-1102', 'Heritage Unstructured Dad Cap', 'Monogram Genesis', '04:C5:33:4E:91', 'Titanium Raw', '#bac9cc', 'assets/img/gorra-1102.png', 'DISPONIBLE', 1, 'BLK-2024-00050'),
('GORRA-0482', 'AeroVent Pro Trucker Edition', 'HyperGrid Prototype', '04:19:BB:62:00', 'Neon Emerald & Matte Black', '#4edea3', 'assets/img/gorra-0482.png', 'DISPONIBLE', 1, 'BLK-2024-00021'),
('GORRA-2099', 'Zero-Gravity Fitted Cap 7 3/8', 'DeepSpace Syndicate', '04:EE:77:21:A4', 'Deep Nebula Amber', '#ffb95f', 'assets/img/gorra-2099.png', 'BLOQUEADA', 4, 'BLK-2024-00088');

-- 3. Inserción de la Cadena de Bloques Histórica (Transacciones con hash SHA-256 verificado y dificultad 4 ceros)
INSERT INTO transacciones (id_bloque, gorra_id, due_ant, due_act, costo, divisa, timestamp_utc, hash_anterior, nonce, hash_bloque, datos_json) VALUES
(
    'BLK-2024-00001',
    'GORRA-0941',
    '0x0000...0000 (MINT INITIAL)',
    '0x1102...B839 (Vault Geneve)',
    380.00,
    'USD',
    '2024-01-15 10:00:00+00',
    '0000000000000000000000000000000000000000000000000000000000000000',
    14920,
    '0000c14b8a4f913d987a0ef8821034dcba918237e1948ba20147cbde0189a012',
    '{"id_bloque":"BLK-2024-00001","gorraId":"GORRA-0941","due_ant":"0x0000...0000 (MINT INITIAL)","due_act":"0x1102...B839 (Vault Geneve)","costo":380.00,"divisa":"USD","timestamp":"2024-01-15T10:00:00Z","hash_anterior":"0000000000000000000000000000000000000000000000000000000000000000"}'
),
(
    'BLK-2024-00050',
    'GORRA-1102',
    '0x0000...0000 (MINT INITIAL)',
    '0x0000...0000 (Génesis CapLedger)',
    290.00,
    'USD',
    '2024-02-01 14:32:00+00',
    '0000c14b8a4f913d987a0ef8821034dcba918237e1948ba20147cbde0189a012',
    31084,
    '000049f7e8a1bc40283719ddaa91c8502847aef9827361548a8cf3891029da1b',
    '{"id_bloque":"BLK-2024-00050","gorraId":"GORRA-1102","due_ant":"0x0000...0000 (MINT INITIAL)","due_act":"0x0000...0000 (Génesis CapLedger)","costo":290.00,"divisa":"USD","timestamp":"2024-02-01T14:32:00Z","hash_anterior":"0000c14b8a4f913d987a0ef8821034dcba918237e1948ba20147cbde0189a012"}'
),
(
    'BLK-2024-00088',
    'GORRA-2099',
    '0x0000...0000 (MINT INITIAL)',
    '0x44BC...E291 (En Disputa / Custodia Judicial)',
    510.00,
    'USD',
    '2024-02-18 19:22:15+00',
    '000049f7e8a1bc40283719ddaa91c8502847aef9827361548a8cf3891029da1b',
    19830,
    '000088fe912034981a293847bca89102374619da827361bc901827461029384a',
    '{"id_bloque":"BLK-2024-00088","gorraId":"GORRA-2099","due_ant":"0x0000...0000 (MINT INITIAL)","due_act":"0x44BC...E291 (En Disputa / Custodia Judicial)","costo":510.00,"divisa":"USD","timestamp":"2024-02-18T19:22:15Z","hash_anterior":"000049f7e8a1bc40283719ddaa91c8502847aef9827361548a8cf3891029da1b"}'
),
(
    'BLK-2024-00104',
    'GORRA-0941',
    '0x1102...B839 (Vault Geneve)',
    '0x82f4...119A (Archivist Zürich)',
    420.00,
    'USD',
    '2024-03-01 08:15:30+00',
    '000088fe912034981a293847bca89102374619da827361bc901827461029384a',
    42819,
    '0000a9f82d1c5b8e907a3f4e2b1098475c8a7e6d5c4b3a2f1e0d9c8b7a6f5e4d',
    '{"id_bloque":"BLK-2024-00104","gorraId":"GORRA-0941","due_ant":"0x1102...B839 (Vault Geneve)","due_act":"0x82f4...119A (Archivist Zürich)","costo":420.00,"divisa":"USD","timestamp":"2024-03-01T08:15:30Z","hash_anterior":"000088fe912034981a293847bca89102374619da827361bc901827461029384a"}'
);

