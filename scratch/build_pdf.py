import os
import sys
from reportlab.lib.pagesizes import letter
from reportlab.lib import colors
from reportlab.lib.units import inch
from reportlab.platypus import (
    SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak, KeepTogether, HRFlowable
)
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.pdfgen import canvas

class NumberedCanvas(canvas.Canvas):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self._saved_page_states = []

    def showPage(self):
        self._saved_page_states.append(dict(self.__dict__))
        self._startPage()

    def save(self):
        num_pages = len(self._saved_page_states)
        for state in self._saved_page_states:
            self.__dict__.update(state)
            self.draw_page_number(num_pages)
            canvas.Canvas.showPage(self)
        canvas.Canvas.save(self)

    def draw_page_number(self, page_count):
        self.saveState()
        self.setFont("Helvetica", 8)
        self.setFillColor(colors.HexColor("#64748b"))
        footer_text = f"CapLedger Blockchain — Guía Técnica para el Integrante 3 (Consola Admin, PoW y Hashing) | Página {self._pageNumber} de {page_count}"
        self.drawCentredString(letter[0] / 2.0, 25, footer_text)
        self.setStrokeColor(colors.HexColor("#cbd5e1"))
        self.setLineWidth(0.5)
        self.line(40, 36, letter[0] - 40, 36)
        self.restoreState()

def create_guide_pdf(output_path):
    doc = SimpleDocTemplate(
        output_path,
        pagesize=letter,
        leftMargin=36,
        rightMargin=36,
        topMargin=36,
        bottomMargin=45
    )

    styles = getSampleStyleSheet()
    
    # Custom styles
    c_primary = colors.HexColor("#0284c7")
    c_dark = colors.HexColor("#0f172a")
    c_slate = colors.HexColor("#334155")
    c_light_bg = colors.HexColor("#f8fafc")
    
    title_badge = ParagraphStyle(
        'Badge',
        fontName='Helvetica-Bold',
        fontSize=8,
        leading=10,
        textColor=colors.white,
        backColor=c_primary,
        borderPadding=(3, 6, 3, 6),
        spaceAfter=6
    )
    
    title_style = ParagraphStyle(
        'MainTitle',
        fontName='Helvetica-Bold',
        fontSize=17,
        leading=21,
        textColor=c_dark,
        spaceAfter=4
    )
    
    subtitle_style = ParagraphStyle(
        'SubTitle',
        fontName='Helvetica',
        fontSize=10,
        leading=14,
        textColor=colors.HexColor("#475569"),
        spaceAfter=10
    )
    
    h1_style = ParagraphStyle(
        'SectionH1',
        fontName='Helvetica-Bold',
        fontSize=12,
        leading=15,
        textColor=c_dark,
        spaceBefore=12,
        spaceAfter=6
    )
    
    body_style = ParagraphStyle(
        'Body',
        fontName='Helvetica',
        fontSize=9,
        leading=12.5,
        textColor=c_slate
    )
    
    analogy_title = ParagraphStyle(
        'AnalogyTitle',
        fontName='Helvetica-Bold',
        fontSize=9,
        leading=12,
        textColor=colors.HexColor("#854d0e")
    )
    
    analogy_body = ParagraphStyle(
        'AnalogyBody',
        fontName='Helvetica',
        fontSize=8.5,
        leading=11.5,
        textColor=colors.HexColor("#713f12")
    )
    
    code_style = ParagraphStyle(
        'CodeStyle',
        fontName='Courier',
        fontSize=7.5,
        leading=9.5,
        textColor=colors.HexColor("#f8fafc")
    )
    
    th_style = ParagraphStyle(
        'TH',
        fontName='Helvetica-Bold',
        fontSize=8,
        leading=10,
        textColor=colors.white
    )
    
    td_style = ParagraphStyle(
        'TD',
        fontName='Helvetica',
        fontSize=7.8,
        leading=10,
        textColor=c_slate
    )
    
    td_code = ParagraphStyle(
        'TDCode',
        fontName='Courier-Bold',
        fontSize=7.5,
        leading=9.5,
        textColor=colors.HexColor("#0369a1")
    )

    story = []

    # Header block
    story.append(Paragraph("MATERIA: BLOCKCHAIN // GUÍA TÉCNICA DE DEFENSA", title_badge))
    story.append(Paragraph("Integrante 3: Consola Admin, Criptografía SHA-256 y Motor de Minería PoW", title_style))
    story.append(Paragraph("<b>Equivalencias PHP ➔ Python</b>, Líneas de Código Exactas y Analogías Cotidianas para Exposición", subtitle_style))
    story.append(HRFlowable(width="100%", thickness=2, color=c_primary, spaceBefore=0, spaceAfter=8))

    # Banner de Misión
    banner_text = (
        "<b>Misión en la Exposición:</b> Explicar y defender el núcleo computacional de la Blockchain: "
        "cómo opera la matemática del Hashing SHA-256, qué es el Nonce, la fijación de dificultad y "
        "cómo se ejecuta el algoritmo de consenso Proof-of-Work (PoW) en tiempo real al transferir una gorra en la consola."
    )
    banner_p = Paragraph(banner_text, body_style)
    banner_table = Table([[banner_p]], colWidths=[letter[0] - 72])
    banner_table.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#f0f9ff")),
        ('LEFTPADDING', (0,0), (-1,-1), 10),
        ('RIGHTPADDING', (0,0), (-1,-1), 10),
        ('TOPPADDING', (0,0), (-1,-1), 8),
        ('BOTTOMPADDING', (0,0), (-1,-1), 8),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#bae6fd")),
        ('LINEBEFORE', (0,0), (-1,-1), 3.5, c_primary),
    ]))
    story.append(banner_table)
    story.append(Spacer(1, 8))

    # SECCIÓN 1: ANALOGÍAS SENCILLAS
    story.append(Paragraph("1. Conceptos Fundamentales Explicados con Analogías Cotidianas", h1_style))
    
    # Analogía 1: Hashing
    a1_p = [
        Paragraph("<b>💡 1. ¿Qué es el Hash SHA-256? ➔ La 'Licuadora Mágica' o 'Huella Digital'</b>", analogy_title),
        Spacer(1, 2),
        Paragraph(
            "Imagina que metes a una licuadora mágica todos los datos de la transferencia (quién transfiere, qué gorra, precio y fecha). "
            "Al licuarlos, la máquina siempre te imprime un ticket con un código único de exactamente 64 letras y números.<br/>"
            "• <b>Unidireccional:</b> Con el ticket en mano es imposible reconstruir la fruta (nadie puede descifrar los datos a partir del hash).<br/>"
            "• <b>Determinista:</b> Si metes exactamente la misma fruta, el ticket siempre sale 100% idéntico.<br/>"
            "• <b>Efecto Avalancha:</b> Si le agregas una pizca de azúcar o cambias un centavo, ¡el ticket cambia por completo!",
            analogy_body
        )
    ]
    t_a1 = Table([[a1_p]], colWidths=[letter[0] - 72])
    t_a1.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#fefce8")),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBEFORE', (0,0), (-1,-1), 3, colors.HexColor("#eab308")),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#fef08a")),
    ]))
    story.append(t_a1)
    story.append(Spacer(1, 5))

    # Analogía 2: Nonce y PoW
    a2_p = [
        Paragraph("<b>💡 2. ¿Qué es el NONCE y Proof-of-Work (PoW)? ➔ La 'Lotería de Raspaditos'</b>", analogy_title),
        Spacer(1, 2),
        Paragraph(
            "Los datos de la venta ya están cerrados y no se pueden alterar. Pero la regla de la red exige: "
            "<i>'Para que este bloque sea aceptado, su código hash debe empezar obligatoriamente con 4 ceros (0000...)'</i>.<br/>"
            "Como no puedes alterar la venta, añades un comodín al final: el <b>NONCE</b> ('Number used ONCE' o número de un solo uso). "
            "Empiezas probando: <code>Venta + 0</code> ¿Da 4 ceros? No. <code>Venta + 1</code> ¿Da 4 ceros? No. "
            "Pruebas sucesivamente hasta que tras 42,000 intentos encuentras el número ganador. "
            "Ese trabajo computacional de probar miles de veces es el <b>Proof-of-Work</b> y el <b>Nonce</b> es la llave que lo demuestra.",
            analogy_body
        )
    ]
    t_a2 = Table([[a2_p]], colWidths=[letter[0] - 72])
    t_a2.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#fefce8")),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBEFORE', (0,0), (-1,-1), 3, colors.HexColor("#eab308")),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#fef08a")),
    ]))
    story.append(t_a2)
    story.append(Spacer(1, 5))

    # Analogía 3: JSON Canónico
    a3_p = [
        Paragraph("<b>💡 3. ¿Qué es la Serialización Canónica (JSON)? ➔ El 'Molde Oficial Inalterable'</b>", analogy_title),
        Spacer(1, 2),
        Paragraph(
            "Si dos personas escriben la misma carta pero una pone un espacio extra o un salto de renglón, para la computadora "
            "son textos distintos y generarían huellas SHA-256 completamente diferentes. La serialización canónica pasa los datos "
            "por un molde estandarizado para que cualquier máquina (en PHP o Python) arme el texto exactamente igual antes de minar.",
            analogy_body
        )
    ]
    t_a3 = Table([[a3_p]], colWidths=[letter[0] - 72])
    t_a3.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#fefce8")),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBEFORE', (0,0), (-1,-1), 3, colors.HexColor("#eab308")),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#fef08a")),
    ]))
    story.append(t_a3)
    story.append(Spacer(1, 8))

    # SECCIÓN 2: LÍNEAS EXACTAS DE CÓDIGO
    story.append(Paragraph("2. Mapa de Archivos y Líneas Exactas en el Proyecto", h1_style))
    
    code_map_data = [
        [
            Paragraph("Apartado / Acción", th_style),
            Paragraph("Archivo y Línea Exacta", th_style),
            Paragraph("¿Qué hace exactamente en nuestro sistema?", th_style)
        ],
        [
            Paragraph("<b>1. Carga Útil (Payload)</b>", td_style),
            Paragraph("<code>procesar_transferencia.php</code><br/><b>Líneas 71 a 81</b>", td_code),
            Paragraph("Empaqueta en el arreglo asociativo <code>$payloadBloque</code>: gorra, dueño anterior, nuevo dueño, costo, estampa de tiempo UTC y el <code>hash_anterior</code>.", td_style)
        ],
        [
            Paragraph("<b>2. Serialización Canónica</b>", td_style),
            Paragraph("<code>procesar_transferencia.php</code><br/><b>Línea 96</b>", td_code),
            Paragraph("Ejecuta <code>json_encode($payloadBloque, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</code> garantizando formato idéntico.", td_style)
        ],
        [
            Paragraph("<b>3. Regla de Dificultad</b>", td_style),
            Paragraph("<code>procesar_transferencia.php</code><br/><b>Líneas 119 a 122</b>", td_code),
            Paragraph("Fija <code>$dificultad = '0000'</code> (consenso de 4 ceros), inicializa <code>$nonce = 0</code> y toma el tiempo con <code>microtime(true)</code>.", td_style)
        ],
        [
            Paragraph("<b>4. Motor PoW (Bucle)</b>", td_style),
            Paragraph("<code>procesar_transferencia.php</code><br/><b>Líneas 124 a 143</b>", td_code),
            Paragraph("Bucle <code>while(true)</code> que concatena <code>$datos_json . $nonce</code>, calcula <code>hash('sha256', ...)</code> e incrementa <code>$nonce++</code>.", td_style)
        ],
        [
            Paragraph("<b>5. Tiempo de Cómputo</b>", td_style),
            Paragraph("<code>procesar_transferencia.php</code><br/><b>Línea 145</b>", td_code),
            Paragraph("Calcula los segundos exactos de minado con <code>$tiempoTotal = round(microtime(true) - $tiempoInicio, 4)</code>.", td_style)
        ],
        [
            Paragraph("<b>6. Vista Previa en Pantalla</b>", td_style),
            Paragraph("<code>admin.php</code><br/><b>Líneas 767 a 792</b>", td_code),
            Paragraph("Función JavaScript <code>actualizarJsonCanonica()</code> que sincroniza la vista previa del bloque en tiempo real antes de minar.", td_style)
        ]
    ]
    t_map = Table(code_map_data, colWidths=[130, 160, 250])
    t_map.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), c_dark),
        ('ALIGN', (0,0), (-1,-1), 'LEFT'),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor("#cbd5e1")),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor("#f8fafc")]),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING', (0,0), (-1,-1), 6),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    story.append(t_map)

    # SALTO DE PÁGINA PARA LA SECCIÓN DE EQUIVALENCIAS Y PREGUNTAS
    story.append(PageBreak())

    # SECCIÓN 3: EQUIVALENCIAS PHP VS PYTHON
    story.append(Paragraph("3. Tabla de Equivalencias: PHP Nativo vs Python (Google Colab)", h1_style))
    story.append(Paragraph("Si el profesor pregunta cómo se relaciona esto con los ejercicios de Google Colab en Python, explica esta correspondencia directa:", body_style))
    story.append(Spacer(1, 4))

    equiv_data = [
        [
            Paragraph("Concepto Blockchain", th_style),
            Paragraph("Implementación en PHP (CapLedger)", th_style),
            Paragraph("Equivalente en Python (Google Colab)", th_style)
        ],
        [
            Paragraph("<b>1. Librería Criptográfica</b>", td_style),
            Paragraph("Nativa de PHP (sin librerías externas):<br/><code>hash('sha256', $cadena)</code>", td_code),
            Paragraph("Módulo estándar de Python:<br/><code>import hashlib</code><br/><code>hashlib.sha256(cadena.encode()).hexdigest()</code>", td_code)
        ],
        [
            Paragraph("<b>2. Serialización JSON</b>", td_style),
            Paragraph("<code>json_encode($array, JSON_UNESCAPED_SLASHES)</code>", td_code),
            Paragraph("<code>import json</code><br/><code>json.dumps(payload, sort_keys=True)</code>", td_code)
        ],
        [
            Paragraph("<b>3. Validación de Dificultad</b>", td_style),
            Paragraph("<code>str_starts_with($hash, '0000')</code>", td_code),
            Paragraph("<code>hash_candidate.startswith('0000')</code>", td_code)
        ],
        [
            Paragraph("<b>4. Contador de Nonce</b>", td_style),
            Paragraph("<code>$nonce = 0;</code> ... <code>$nonce++;</code>", td_code),
            Paragraph("<code>nonce = 0</code> ... <code>nonce += 1</code>", td_code)
        ],
        [
            Paragraph("<b>5. Medición de Tiempo</b>", td_style),
            Paragraph("<code>microtime(true)</code>", td_code),
            Paragraph("<code>import time; time.time()</code>", td_code)
        ],
        [
            Paragraph("<b>6. Enlace Bloque Previo</b>", td_style),
            Paragraph("<code>$hashAnterior = $ultimo['hash_bloque'];</code>", td_code),
            Paragraph("<code>hash_anterior = cadena_bloques[-1]['hash']</code>", td_code)
        ]
    ]
    t_eq = Table(equiv_data, colWidths=[120, 210, 210])
    t_eq.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), c_dark),
        ('ALIGN', (0,0), (-1,-1), 'LEFT'),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor("#cbd5e1")),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor("#f8fafc")]),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING', (0,0), (-1,-1), 6),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    story.append(t_eq)
    story.append(Spacer(1, 8))

    # SECCIÓN 4: CÓDIGO CARA A CARA
    story.append(Paragraph("4. El Algoritmo de Minado PoW Cara a Cara", h1_style))

    php_code = (
        "// PHP (procesar_transferencia.php, L. 124-137)\n"
        "$dificultad = '0000';\n"
        "$nonce = 0;\n"
        "while (true) {\n"
        "    // 1. Concatenar JSON con Nonce\n"
        "    $candidato = $datos_json . $nonce;\n"
        "    // 2. Generar huella SHA-256\n"
        "    $hash = hash('sha256', $candidato);\n"
        "    // 3. Validar dificultad de 4 ceros\n"
        "    if (str_starts_with($hash, $dificultad)) {\n"
        "        $hash_bloque = $hash;\n"
        "        break; // ¡Bloque Minado!\n"
        "    }\n"
        "    $nonce++;\n"
        "}"
    )

    py_code = (
        "# Python (Equivalente en Google Colab)\n"
        "import hashlib\n"
        "dificultad = '0000'\n"
        "nonce = 0\n"
        "while True:\n"
        "    # 1. Concatenar JSON con Nonce\n"
        "    candidato = datos_json + str(nonce)\n"
        "    # 2. Generar huella SHA-256\n"
        "    h = hashlib.sha256(candidato.encode()).hexdigest()\n"
        "    # 3. Validar dificultad de 4 ceros\n"
        "    if h.startswith(dificultad):\n"
        "        hash_bloque = h\n"
        "        break # ¡Bloque Minado!\n"
        "    nonce += 1"
    )

    p_php = Paragraph(php_code.replace("\n", "<br/>").replace(" ", "&nbsp;"), code_style)
    p_py  = Paragraph(py_code.replace("\n", "<br/>").replace(" ", "&nbsp;"), code_style)

    code_comparison = Table([[p_php, p_py]], colWidths=[265, 275])
    code_comparison.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), c_dark),
        ('TOPPADDING', (0,0), (-1,-1), 8),
        ('BOTTOMPADDING', (0,0), (-1,-1), 8),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor("#334155")),
    ]))
    story.append(code_comparison)
    story.append(Spacer(1, 8))

    # SECCIÓN 5: PREGUNTAS TÍPICAS DEL PROFESOR
    story.append(Paragraph("5. Banco de Preguntas Típicas del Profesor y Cómo Defenderlas", h1_style))

    q1 = (
        "<b>❓ Pregunta 1: '¿Por qué no usaron una librería externa como Web3.php para el minado?'</b><br/>"
        "<b>Respuesta para lucirte:</b> <i>'Porque queríamos implementar los fundamentos de Blockchain desde los cimientos "
        "(bare-metal). Una librería externa oculta la matemática; al programar el bucle PoW y la función SHA-256 de forma nativa "
        "demostramos exactamente cómo itera el Nonce y cómo se resuelve la prueba de trabajo a nivel algorítmico.'</i>"
    )
    t_q1 = Table([[Paragraph(q1, body_style)]], colWidths=[letter[0] - 72])
    t_q1.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#faf5ff")),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBEFORE', (0,0), (-1,-1), 3, colors.HexColor("#a855f7")),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#e9d5ff")),
    ]))
    story.append(t_q1)
    story.append(Spacer(1, 4))

    q2 = (
        "<b>❓ Pregunta 2: '¿Qué pasaría si cambiamos la dificultad de '0000' a '000000' (6 ceros)?'</b><br/>"
        "<b>Respuesta para lucirte:</b> <i>'En el sistema hexadecimal (base 16), cada cero adicional multiplica el espacio de búsqueda por 16. "
        "Con 4 ceros se requieren en promedio 16⁴ = 65,536 intentos (tarda fracciones de segundo); pero con 6 ceros se requieren en promedio "
        "16⁶ = 16.7 millones de intentos. El servidor elevaría su uso de CPU y tardaría varios segundos en responder, "
        "que es exactamente como Bitcoin regula dinámicamente su dificultad ante mayor poder de cómputo.'</i>"
    )
    t_q2 = Table([[Paragraph(q2, body_style)]], colWidths=[letter[0] - 72])
    t_q2.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#faf5ff")),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBEFORE', (0,0), (-1,-1), 3, colors.HexColor("#a855f7")),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#e9d5ff")),
    ]))
    story.append(t_q2)
    story.append(Spacer(1, 4))

    q3 = (
        "<b>❓ Pregunta 3: '¿Por qué para minar usan SHA-256 y para contraseñas de usuario usaron BCrypt?'</b><br/>"
        "<b>Respuesta para lucirte:</b> <i>'Porque tienen propósitos opuestos: SHA-256 es una función ultrarrápida diseñada para verificar integridad "
        "y calcular millones de hashes por segundo en Proof-of-Work. En cambio, para contraseñas un hash rápido es un peligro porque facilita ataques "
        "de fuerza bruta masivos; por eso para usuarios se usa BCrypt, que tiene costo computacional lento (Key Stretching) y Salting automático.'</i>"
    )
    t_q3 = Table([[Paragraph(q3, body_style)]], colWidths=[letter[0] - 72])
    t_q3.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor("#faf5ff")),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBEFORE', (0,0), (-1,-1), 3, colors.HexColor("#a855f7")),
        ('BOX', (0,0), (-1,-1), 0.5, colors.HexColor("#e9d5ff")),
    ]))
    story.append(t_q3)

    # Construir documento con NumberedCanvas
    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"PDF generado exitosamente en: {output_path}")

if __name__ == '__main__':
    out_pdf = r"c:\Users\corte\OneDrive\Documentos\Proyecto Blockchain\CapLedger\Guia_Exposicion_Integrante_3_PoW_y_Hashing.pdf"
    if len(sys.argv) > 1:
        out_pdf = sys.argv[1]
    create_guide_pdf(out_pdf)

