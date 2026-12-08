"""Catálogos de opciones usados por el buscador público del SEACE.

Los códigos son los valores que el formulario JSF envía al servidor (extraídos
del propio buscador público). Se mantienen aquí para no depender de un scraping
adicional en cada petición.
"""

from __future__ import annotations

from datetime import date

DEPARTAMENTOS: list[dict[str, str]] = [
    {"id": "2", "nombre": "AMAZONAS"},
    {"id": "3", "nombre": "ANCASH"},
    {"id": "4", "nombre": "APURIMAC"},
    {"id": "5", "nombre": "AREQUIPA"},
    {"id": "6", "nombre": "AYACUCHO"},
    {"id": "7", "nombre": "CAJAMARCA"},
    {"id": "8", "nombre": "CALLAO"},
    {"id": "9", "nombre": "CUSCO"},
    {"id": "10", "nombre": "HUANCAVELICA"},
    {"id": "11", "nombre": "HUANUCO"},
    {"id": "12", "nombre": "ICA"},
    {"id": "13", "nombre": "JUNIN"},
    {"id": "14", "nombre": "LA LIBERTAD"},
    {"id": "15", "nombre": "LAMBAYEQUE"},
    {"id": "16", "nombre": "LIMA"},
    {"id": "17", "nombre": "LORETO"},
    {"id": "18", "nombre": "MADRE DE DIOS"},
    {"id": "19", "nombre": "MOQUEGUA"},
    {"id": "20", "nombre": "PASCO"},
    {"id": "21", "nombre": "PIURA"},
    {"id": "22", "nombre": "PUNO"},
    {"id": "23", "nombre": "SAN MARTIN"},
    {"id": "24", "nombre": "TACNA"},
    {"id": "25", "nombre": "TUMBES"},
    {"id": "26", "nombre": "UCAYALI"},
]

DEPARTAMENTOS_IDS = {item["nombre"]: item["id"] for item in DEPARTAMENTOS}

OBJETOS: list[dict[str, str]] = [
    {"id": "62", "nombre": "Bien"},
    {"id": "63", "nombre": "Consultoría de Obra"},
    {"id": "64", "nombre": "Obra"},
    {"id": "65", "nombre": "Servicio"},
]

OBJETOS_IDS = {item["nombre"].casefold(): item["id"] for item in OBJETOS}

TIPOS_SELECCION: list[dict[str, str]] = [
    {"id": "271", "nombre": "Adjudicación Simplificada"},
    {"id": "82", "nombre": "Licitación Pública"},
    {"id": "75", "nombre": "Concurso Público"},
    {"id": "74", "nombre": "Adjudicación Directa Selectiva"},
    {"id": "73", "nombre": "Adjudicación Directa Pública"},
    {"id": "385", "nombre": "Selección de Consultores Individuales"},
    {"id": "384", "nombre": "Subasta Inversa Electrónica"},
    {"id": "104", "nombre": "Compras por catálogo (Convenio Marco)"},
    {"id": "293", "nombre": "Contratación Directa"},
    {"id": "386", "nombre": "Comparación de Precios"},
    {"id": "1877", "nombre": "Licitación Pública Abreviada"},
    {"id": "1883", "nombre": "Concurso Público Abreviado"},
]

TIPOS_IDS = {item["nombre"].casefold(): item["id"] for item in TIPOS_SELECCION}

ANIOS = [str(year) for year in range(date.today().year, 2003, -1)]


def catalogos() -> dict:
    """Devuelve los catálogos listos para consumir desde el frontend."""
    return {
        "departamentos": DEPARTAMENTOS,
        "objetos": OBJETOS,
        "tipos_seleccion": TIPOS_SELECCION,
        "anios": ANIOS,
    }
