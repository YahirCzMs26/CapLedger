document.addEventListener("DOMContentLoaded", function () {

    // Comprobar que Driver.js esté cargado
    if (!window.driver || !window.driver.js) {
        console.error("Driver.js no se pudo cargar. Revisa la ruta a node_modules/driver.js.");
        return;
    }

    const driver = window.driver.js.driver;

    // Identificar la página actual (index, catalogo, admin)
    const pagina = document.body.dataset.page;

    // Recorridos adaptados a los IDs reales de tus archivos PHP
    const recorridos = {

        index: [
            {
                element: "#loginForm",
                popover: {
                    title: "Control de Acceso",
                    description: "Ingresa tu usuario o correo y tu clave para entrar al catálogo o a la consola."
                }
            },
            {
                element: 'a[href="#collapseRegistro"]',
                popover: {
                    title: "Registro de Coleccionistas",
                    description: "Si aún no tienes cuenta, haz clic aquí para desplegar el formulario de alta."
                }
            }
        ],

        catalogo: [
            {
                element: "#navbarCapLedger",
                popover: {
                    title: "Menú de Navegación",
                    description: "Navega entre el catálogo público y la consola de administración (si tienes rol Admin)."
                }
            },
            {
                element: 'input[name="q"]',
                popover: {
                    title: "Buscador de Piezas",
                    description: "Filtra las gorras por su ID (ej. GORRA-0941), modelo, chip NFC o custodio actual."
                }
            },
            {
                element: "#gridGorras",
                popover: {
                    title: "Catálogo Exclusivo",
                    description: "Explora cada gorra registrada y presiona 'Trazabilidad' en cualquiera para auditar su cadena de bloques."
                }
            }
        ],

        mis_gorras: [
            {
                element: "#seccionGorrasPosesion",
                popover: {
                    title: "Gorras en posesión",
                    description: "Aquí se muestran las gorras que te pertenecen actualmente. Puedes expandir o contraer este apartado con el botón Mostrar / Ocultar."
                }
            },
            {
                element: "#seccionHistorialGorras",
                popover: {
                    title: "Historial de gorras",
                    description: "Aquí puedes revisar las gorras que fueron tuyas en el pasado y consultar su trazabilidad completa."
                }
            }
        ],

        admin: [
            {
                element: "#navbarCapLedger",
                popover: {
                    title: "Navegación del Sistema",
                    description: "Alterna rápidamente entre la consola operativa y la vista pública del catálogo."
                }
            },
            {
                element: "#formTransferencia",
                popover: {
                    title: "Registro de Transferencia",
                    description: "Selecciona una gorra, escribe el nuevo dueño y mina un nuevo bloque SHA-256."
                }
            },
            {
                element: "#jsonPreview",
                popover: {
                    title: "Vista Previa JSON",
                    description: "Observa en tiempo real la estructura exacta de datos que se encriptará en el bloque."
                }
            },
            {
                element: "#powVisualizerPanel",
                popover: {
                    title: "Prueba de Trabajo (PoW) en Vivo",
                    description: "Al minar la transferencia, observa en tiempo real cómo sube el Nonce y cambia el hash SHA-256 hasta encontrar el prefijo 0000."
                }
            },
            {
                element: "#tablaGorrasAdmin",
                popover: {
                    title: "Inventario de Gorras",
                    description: "Consulta y filtra todas las gorras dadas de alta en la base de datos."
                }
            },
            {
                element: "#tablaLibroMayor",
                popover: {
                    title: "Libro Mayor (Blockchain)",
                    description: "Audita cada bloque minado, su valor de Nonce y el hash SHA-256 resultante."
                }
            },
            {
                element: "#seccionGestionAccesos",
                popover: {
                    title: "Gestión de Usuarios",
                    description: "Administra las cuentas de coleccionistas y operadores con permisos de administrador."
                }
            }
        ]
    };

    // Obtener los pasos de la página actual
    const pasos = recorridos[pagina] || [];

    // Conservar únicamente los elementos que existen actualmente en el DOM
    const pasosValidos = pasos.filter(paso =>
        document.querySelector(paso.element) !== null
    );

    // Crear el recorrido
    const driverObj = driver({
        showProgress: true,
        nextBtnText: "Siguiente",
        prevBtnText: "Anterior",
        doneBtnText: "Finalizar",
        steps: pasosValidos
    });

    // Iniciar recorrido al presionar Ayuda
    const boton = document.getElementById("btn-ayuda-tour");

    if (boton) {
        boton.addEventListener("click", function () {
            if (pasosValidos.length === 0) {
                alert("No hay una guía configurada para esta vista.");
                return;
            }
            driverObj.drive();
        });
    }

});
