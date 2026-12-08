"""Scraper del buscador público del SEACE mediante sus peticiones AJAX internas.

El sitio es una aplicación JSF/PrimeFaces. El botón "Buscar" visible usa un
token de reCAPTCHA, pero el formulario AJAX equivalente devuelve los mismos
resultados; este cliente reproduce ese flujo respetando ViewState y cookies.
"""

from __future__ import annotations

import asyncio
import time
from dataclasses import dataclass, replace
from typing import Any
from urllib.parse import urljoin

import httpx

from ..config import CACHE_TTL, MAX_PAGES, REQUEST_TIMEOUT, SEACE_BASE_URL, SEACE_USER_AGENT
from .parser import extraer_updates, parsear_action, parsear_filas, parsear_paginador, parsear_viewstate

FORM_ID = "tbBuscador:idFormBuscarProceso"
TABLE_ID = f"{FORM_ID}:dtProcesos"
RESULTADOS_ID = f"{FORM_ID}:pnlGrdResultadosProcesos"
POR_PAGINA = 15


class SeaceError(Exception):
    """Error al consultar o interpretar la respuesta del SEACE."""


@dataclass(frozen=True)
class ConsultaParams:
    query: str = ""
    anio: str | None = None
    objeto_id: str | None = None
    departamento_id: str | None = None
    tipo_id: str | None = None
    pagina: int = 1


@dataclass
class ScrapeResult:
    proyectos: list[dict[str, Any]]
    total: int
    pagina: int
    paginas: int
    por_pagina: int = POR_PAGINA
    desde_cache: bool = False


def _clave_cache(params: ConsultaParams) -> tuple:
    return (
        params.query.strip().casefold(),
        params.anio or "",
        params.objeto_id or "",
        params.departamento_id or "",
        params.tipo_id or "",
        params.pagina,
    )


class SeaceClient:
    """Cliente con caché TTL y serialización de peticiones al SEACE."""

    def __init__(self) -> None:
        self._cache: dict[tuple, tuple[float, ScrapeResult]] = {}
        self._lock = asyncio.Lock()

    def _formulario_base(self, params: ConsultaParams, viewstate: str) -> dict[str, str]:
        campos: dict[str, str] = {
            FORM_ID: FORM_ID,
            f"{FORM_ID}:numPositionTabView": "1",
            f"{FORM_ID}:hddNumeroRuc": "",
            f"{FORM_ID}:nombreEntidad": "",
            f"{FORM_ID}:siglasEntidad": "",
            f"{FORM_ID}:numeroSeleccion": "",
            f"{FORM_ID}:descripcionObjeto": params.query.strip(),
            f"{FORM_ID}:codigoSnip": "",
            f"{FORM_ID}:CUI": "",
            f"{FORM_ID}:numeroConvocatoria": "",
            f"{FORM_ID}:dfechaInicio_input": "",
            f"{FORM_ID}:dfechaFin_input": "",
            f"{FORM_ID}:provincia_input": "",
            f"{FORM_ID}:distrito_input": "",
            f"{FORM_ID}:j_idt262_collapsed": "true",
            f"{FORM_ID}:tokenBusProSel": "",
            f"{FORM_ID}:ipClienteIpify": "",
            "javax.faces.ViewState": viewstate,
        }
        opcionales = {
            f"{FORM_ID}:j_idt207_input": params.tipo_id,
            f"{FORM_ID}:j_idt218_input": params.objeto_id,
            f"{FORM_ID}:anioConvocatoria_input": params.anio,
            f"{FORM_ID}:departamento_input": params.departamento_id,
        }
        campos.update({clave: valor for clave, valor in opcionales.items() if valor})
        return campos

    async def buscar(self, params: ConsultaParams) -> ScrapeResult:
        if not 1 <= params.pagina <= MAX_PAGES:
            raise SeaceError(f"La página debe estar entre 1 y {MAX_PAGES}.")

        clave = _clave_cache(params)
        ahora = time.monotonic()
        cacheado = self._cache.get(clave)
        if cacheado and ahora - cacheado[0] < CACHE_TTL:
            return replace(cacheado[1], desde_cache=True)

        async with self._lock:
            cacheado = self._cache.get(clave)
            ahora = time.monotonic()
            if cacheado and ahora - cacheado[0] < CACHE_TTL:
                return replace(cacheado[1], desde_cache=True)
            resultado = await self._scrapear(params)
            if len(self._cache) >= 60:
                self._cache.pop(next(iter(self._cache)))
            self._cache[clave] = (time.monotonic(), resultado)
            return resultado

    async def _scrapear(self, params: ConsultaParams) -> ScrapeResult:
        cabeceras = {
            "User-Agent": SEACE_USER_AGENT,
            "Accept-Language": "es-PE,es;q=0.9",
        }
        try:
            async with httpx.AsyncClient(
                timeout=REQUEST_TIMEOUT, follow_redirects=True, headers=cabeceras
            ) as cliente:
                inicial = await cliente.get(SEACE_BASE_URL)
                inicial.raise_for_status()
                viewstate = parsear_viewstate(inicial.text)
                action = parsear_action(inicial.text)
                if not viewstate or not action:
                    raise SeaceError("No se pudo iniciar la sesión con el buscador del SEACE.")
                url = urljoin(SEACE_BASE_URL, action)

                ajax = {
                    **cabeceras,
                    "Faces-Request": "partial/ajax",
                    "X-Requested-With": "XMLHttpRequest",
                    "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
                    "Referer": SEACE_BASE_URL,
                }
                base = self._formulario_base(params, viewstate)
                render = f"{RESULTADOS_ID} frmMesajes:gPrincipal {FORM_ID}:btnBuscarSel {FORM_ID}:pnlBuscarProceso"
                payload = {
                    **base,
                    "javax.faces.partial.ajax": "true",
                    "javax.faces.source": f"{FORM_ID}:btnBuscarSel",
                    "javax.faces.partial.execute": FORM_ID,
                    "javax.faces.partial.render": render,
                    "javax.faces.behavior.event": "action",
                    "javax.faces.partial.event": "click",
                    f"{FORM_ID}:btnBuscarSel": f"{FORM_ID}:btnBuscarSel",
                    "submit": "S",
                }
                respuesta = await cliente.post(url, data=payload, headers=ajax)
                respuesta.raise_for_status()
                updates = extraer_updates(respuesta.text)
                if not updates:
                    raise SeaceError("El SEACE devolvió una respuesta inesperada. Intenta nuevamente.")

                html_resultados = updates.get(RESULTADOS_ID, "")
                viewstate = parsear_viewstate(respuesta.text) or viewstate
                info = parsear_paginador(html_resultados) if html_resultados else {
                    "total": 0, "pagina": 1, "paginas": 1, "por_pagina": POR_PAGINA
                }
                proyectos = parsear_filas(html_resultados)

                if params.pagina > 1 and info["paginas"] >= params.pagina:
                    pagina_payload = {
                        **base,
                        "javax.faces.ViewState": viewstate,
                        "javax.faces.partial.ajax": "true",
                        "javax.faces.source": TABLE_ID,
                        "javax.faces.partial.execute": TABLE_ID,
                        "javax.faces.partial.render": TABLE_ID,
                        "javax.faces.behavior.event": "page",
                        "javax.faces.partial.event": "click",
                        f"{TABLE_ID}_pagination": "true",
                        f"{TABLE_ID}_first": str((params.pagina - 1) * POR_PAGINA),
                        f"{TABLE_ID}_rows": str(POR_PAGINA),
                        f"{TABLE_ID}_encodeFeature": "true",
                    }
                    respuesta_pagina = await cliente.post(url, data=pagina_payload, headers=ajax)
                    respuesta_pagina.raise_for_status()
                    updates_pagina = extraer_updates(respuesta_pagina.text)
                    proyectos = parsear_filas(updates_pagina.get(TABLE_ID, ""))
                    viewstate = parsear_viewstate(respuesta_pagina.text) or viewstate

        except SeaceError:
            raise
        except httpx.HTTPError as exc:
            raise SeaceError(f"No se pudo conectar con el SEACE: {exc}") from exc

        return ScrapeResult(
            proyectos=proyectos,
            total=info["total"],
            pagina=params.pagina,
            paginas=info["paginas"],
            por_pagina=info["por_pagina"] or POR_PAGINA,
        )


cliente_seace = SeaceClient()
