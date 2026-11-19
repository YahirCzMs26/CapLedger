# CapLedger - Sitio Web Blockchain para Gorras Exclusivas

Sistema Full-Stack desarrollado en **PHP**, **PostgreSQL** y **Bootstrap 5** para la trazabilidad inmutable y transferencia de custodia de gorras de lujo coleccionables mediante principios de Blockchain (Proof-of-Work con algoritmo SHA-256).

---

## 🚀 Arquitectura del Proyecto

```
stitch_blockchain_cap_ownership_ledger/
├── database.sql                  # Script SQL de creación de tablas, índices y datos semilla en PostgreSQL
├── formulario.php                # Conexión PDO segura a PostgreSQL, CRUD base y datos de respaldo
├── index.php                     # Pantalla de Login y conmutador interactivo de roles (Admin / Usuario)
├── catalogo.php                  # Vista de Usuario (RF-01 Catálogo y RF-05 Trazabilidad en Modal)
├── admin.php                     # Vista de Administrador (Emisión de Gorras, Transferencias y Minado PoW)
├── procesar_transferencia.php    # Backend de minado PoW (bucle SHA-256 dificultad '0000') y persistencia ACID
├── auditoria.php                 # RF-06 Auditoría de integridad criptográfica y simulación de manipulación
├── logout.php                    # Cierre de sesión seguro
├── assets/
│   └── img/                      # Fotografías de alta resolución de las gorras exclusivas
└── includes/
    ├── header.php                # Cabecera HTML5, Bootstrap 5.3.3 CSS, tipografía Geist & JetBrains Mono
    ├── navbar.php                # Menú de navegación modular con telemetría en vivo y control de roles
    └── footer.php                # Pie de página modular con telemetría del nodo y scripts JS
```

---

## 🗄️ Paso 1: Configurar la Base de Datos PostgreSQL

1. Abre **pgAdmin** o tu terminal de **psql**.
2. Crea la base de datos:
   ```sql
   CREATE DATABASE capledger_db;
   ```
3. Conéctate a la base de datos e importa el archivo [database.sql](file:///c:/Users/corte/Downloads/stitch_blockchain_cap_ownership_ledger/database.sql):
   ```bash
   psql -U postgres -d capledger_db -f database.sql
   ```
4. Abre el archivo [formulario.php](file:///c:/Users/corte/Downloads/stitch_blockchain_cap_ownership_ledger/formulario.php) y localiza el bloque de comentarios llamativos:
   ```php
   // ============================================================================
   // TODO: [ACCIÓN REQUERIDA] INSERTA AQUÍ TUS CREDENCIALES DE POSTGRESQL LOCAL
   // ============================================================================
   $db_host = 'localhost';        // TODO: [ACCIÓN REQUERIDA] Host (ej. 'localhost')
   $db_port = '5432';             // TODO: [ACCIÓN REQUERIDA] Puerto de PostgreSQL
   $db_name = 'capledger_db';     // TODO: [ACCIÓN REQUERIDA] Nombre de tu base de datos
   $db_user = 'postgres';         // TODO: [ACCIÓN REQUERIDA] Usuario de PostgreSQL
   $db_pass = 'tu_password';      // TODO: [ACCIÓN REQUERIDA] Contraseña de PostgreSQL
   // ============================================================================
   ```

---

## 🔐 Paso 2: Credenciales de Acceso por Roles

Al ingresar a [index.php](file:///c:/Users/corte/Downloads/stitch_blockchain_cap_ownership_ledger/index.php):

| Rol | Usuario | Contraseña | Permisos |
|---|---|---|---|
| **Administrador** | `admin` | `12345` | Emisión de gorras, transferencias, minado PoW y escritura en PostgreSQL |
| **Usuario / Cliente** | `usuario` | `12345` | Modo solo lectura: visualización del catálogo, búsqueda y trazabilidad |

*Nota: La pantalla de login incluye botones de **Autofill Demo** para pruebas rápidas con un solo clic.*

---

## ⚡ Paso 3: Ejecución del Proyecto

Puedes ejecutar el proyecto con cualquier servidor web compatible con PHP 8+:
- **Servidor embebido de PHP**:
  ```bash
  php -S localhost:8000
  ```
  Luego abre en tu navegador: `http://localhost:8000/index.php`
- **XAMPP / Laragon / Docker**:
  Copia la carpeta a `htdocs` o `www` y accede mediante `http://localhost/stitch_blockchain_cap_ownership_ledger/index.php`.

