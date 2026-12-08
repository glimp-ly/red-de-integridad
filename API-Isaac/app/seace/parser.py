"""Parseo de las respuestas JSF/PrimeFaces del buscador del SEACE."""

from __future__ import annotations

import re
from typing import Any

from bs4 import BeautifulSoup

UPDATE_RE = re.compile(r'<update id="([^"]+)"><!\[CDATA\[(.*?)\]\]></update>', re.S)
VIEWSTATE_XML_RE = re.compile(
    r'<update id="j_id1:javax.faces.ViewState:0"><!\[CDATA\[(.*?)\]\]></update>', re.S
)
VIEWSTATE_HTML_RE = re.compile(
    r'<input[^>]*name="javax\.faces\.ViewState"[^>]*value="([^"]+)"', re.I
)
ACTION_RE = re.compile(
    r'<form[^>]*id="tbBuscador:idFormBuscarProceso"[^>]*action="([^"]+)"', re.I
)


def extraer_updates(respuesta: str) -> dict[str, str]:
    """Convierte la respuesta parcial AJAX en un mapa id -> HTML."""
    return {identificador: contenido for identificador, contenido in UPDATE_RE.findall(respuesta)}


def parsear_viewstate(respuesta: str) -> str | None:
    encontrado = VIEWSTATE_XML_RE.search(respuesta)
    if encontrado:
        return encontrado.group(1).strip()
    encontrado = VIEWSTATE_HTML_RE.search(respuesta)
    return encontrado.group(1) if encontrado else None


def parsear_action(html: str) -> str | None:
    encontrado = ACTION_RE.search(html)
    return encontrado.group(1) if encontrado else None


def _texto_de(tag: Any) -> str:
    """Texto visible de un tag, descartando los bloques <script> de PrimeFaces."""
    limpio = BeautifulSoup(str(tag), "html.parser")
    for script in limpio.find_all("script"):
        script.decompose()
    return " ".join(limpio.stripped_strings).strip()


def _numero(texto: str) -> float | None:
    limpio = re.sub(r"[^\d.,-]", "", texto or "")
    if not limpio or limpio in {"-", ".", ","}:
        return None
    if "," in limpio and "." in limpio:
        limpio = limpio.replace(",", "")
    elif "," in limpio:
        limpio = limpio.replace(",", ".")
    try:
        return float(limpio)
    except ValueError:
        return None


def _ids_de_fila(fila: Any) -> dict[str, str]:
    ids: dict[str, str] = {}
    for nodo in fila.find_all(onclick=True):
        onclick = nodo.get("onclick", "")
        for clave in ("nidConvocatoria", "nidProceso", "nidSistema", "ntipo"):
            if clave in ids:
                continue
            encontrado = re.search(rf"'{clave}'\s*,\s*'([^']*)'", onclick)
            if encontrado:
                ids[clave] = encontrado.group(1)
    return ids


def parsear_filas(html: str) -> list[dict[str, Any]]:
    """Extrae los proyectos de la tabla de resultados (HTML o fragmento `<tr>`)."""
    soup = BeautifulSoup(html, "html.parser")
    tbody = soup.find("tbody", id=re.compile(r"dtProcesos_data$"))
    if tbody is None and soup.find("tr"):
        envoltorio = BeautifulSoup(
            "<table><tbody>" + html + "</tbody></table>", "html.parser"
        )
        tbody = envoltorio.find("tbody")
    if tbody is None:
        return []

    proyectos: list[dict[str, Any]] = []
    for fila in tbody.find_all("tr", recursive=False):
        clases = " ".join(fila.get("class", []))
        if "ui-datatable-empty-message" in clases:
            continue
        celdas = fila.find_all("td", recursive=False)
        if len(celdas) < 12:
            continue
        textos = [_texto_de(celda) for celda in celdas]
        moneda_txt = textos[10]
        moneda = "PEN" if "sol" in moneda_txt.lower() else (
            "USD" if "dólar" in moneda_txt.lower() or "dolar" in moneda_txt.lower() else moneda_txt or None
        )
        try:
            numero = int(re.sub(r"\D", "", textos[0]) or 0)
        except ValueError:
            numero = len(proyectos) + 1

        proyectos.append(
            {
                "numero": numero,
                "entidad": textos[1],
                "fecha_publicacion": textos[2] or None,
                "nomenclatura": textos[3] or None,
                "objeto": textos[5] or None,
                "descripcion": textos[6],
                "codigo_snip": re.sub(r"^Código SNIP\s*", "", textos[7], flags=re.I) or None,
                "cui": re.sub(r"^Código (?:Único|Unico) de Inversi[oó]n\s*", "", textos[8], flags=re.I) or None,
                "monto": _numero(textos[9]),
                "moneda": moneda,
                "version_seace": textos[11] or None,
                "ids": _ids_de_fila(fila),
            }
        )
    return proyectos


def parsear_paginador(html: str) -> dict[str, int]:
    """Extrae total de registros, página actual y tamaño de página."""
    texto = _texto_de(BeautifulSoup(html, "html.parser"))
    total = re.search(r"del total\s*([\d,.]+)", texto, re.I)
    pagina = re.search(r"P[aá]gina:\s*(\d+)\s*/\s*(\d+)", texto, re.I)
    filas = re.search(r"rows\s*:\s*(\d+)", html)
    return {
        "total": int(re.sub(r"\D", "", total.group(1))) if total else 0,
        "pagina": int(pagina.group(1)) if pagina else 1,
        "paginas": int(pagina.group(2)) if pagina else 1,
        "por_pagina": int(filas.group(1)) if filas else 15,
    }
