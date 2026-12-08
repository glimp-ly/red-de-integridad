"""FastAPI: API de búsqueda + geolocalización y página web local."""

from __future__ import annotations

import time
from typing import Any

from fastapi import FastAPI, HTTPException, Query
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import FileResponse
from fastapi.staticfiles import StaticFiles

from . import __version__, catalogs
from .config import SEACE_BASE_URL, STATIC_DIR
from .geo import get_geo_index, normalizar
from .schemas import BuscarResponse, Proyecto, Ubicacion
from .seace.client import ConsultaParams, SeaceError, cliente_seace

app = FastAPI(
    title="SEACE Geo API",
    description="Busca proyectos del buscador público del SEACE y los muestra en un mapa.",
    version=__version__,
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=False,
    allow_methods=["GET"],
    allow_headers=["*"],
)

app.mount("/static", StaticFiles(directory=STATIC_DIR), name="static")


def _resolver_id(valor: str | None, opciones: list[dict[str, str]]) -> str | None:
    if not valor:
        return None
    texto = valor.strip()
    for opcion in opciones:
        if texto == opcion["id"]:
            return opcion["id"]
    normalizado = normalizar(texto)
    for opcion in opciones:
        if normalizado == normalizar(opcion["nombre"]):
            return opcion["id"]
    return None


def _nombre_de(id_opcion: str | None, opciones: list[dict[str, str]]) -> str | None:
    if not id_opcion:
        return None
    for opcion in opciones:
        if opcion["id"] == id_opcion:
            return opcion["nombre"]
    return None


@app.get("/", include_in_schema=False)
def pagina_principal() -> FileResponse:
    return FileResponse(STATIC_DIR / "index.html")


@app.get("/api/salud")
def salud() -> dict[str, Any]:
    return {
        "estado": "ok",
        "version": __version__,
        "registros_ubigeo": len(get_geo_index().registros),
        "fuente": SEACE_BASE_URL,
    }


@app.get("/health", include_in_schema=False)
@app.get("/api/health", include_in_schema=False)
def health() -> dict[str, str]:
    return {"status": "ok"}


@app.get("/api/catalogos")
def obtener_catalogos() -> dict[str, Any]:
    return catalogs.catalogos()


@app.get("/api/geo/sugerencias")
def sugerencias_geo(q: str = Query("", max_length=120)) -> dict[str, Any]:
    return {"sugerencias": get_geo_index().sugerencias(q)}


@app.get("/api/buscar", response_model=BuscarResponse)
async def buscar_proyectos(
    q: str = Query("", max_length=300, description="Texto de la descripción del objeto"),
    departamento: str | None = Query(None, description="ID o nombre del departamento"),
    anio: str | None = Query(None, description="Año de convocatoria"),
    objeto: str | None = Query(None, description="ID o nombre del objeto de contratación"),
    tipo: str | None = Query(None, description="ID o nombre del tipo de selección"),
    pagina: int = Query(1, ge=1, le=50),
) -> BuscarResponse:
    inicio = time.perf_counter()
    dep_id = _resolver_id(departamento, catalogs.DEPARTAMENTOS)
    obj_id = _resolver_id(objeto, catalogs.OBJETOS)
    tip_id = _resolver_id(tipo, catalogs.TIPOS_SELECCION)
    anio_id = anio.strip() if anio and anio.strip() in catalogs.ANIOS else None
    # El buscador del SEACE no devuelve resultados sin un año de convocatoria.
    if anio_id is None and not anio:
        anio_id = catalogs.ANIOS[0]
    dep_nombre = _nombre_de(dep_id, catalogs.DEPARTAMENTOS)

    params = ConsultaParams(
        query=q,
        anio=anio_id,
        objeto_id=obj_id,
        departamento_id=dep_id,
        tipo_id=tip_id,
        pagina=pagina,
    )

    try:
        resultado = await cliente_seace.buscar(params)
    except SeaceError as exc:
        raise HTTPException(status_code=502, detail=str(exc)) from exc

    geo = get_geo_index()
    proyectos: list[Proyecto] = []
    departamentos: set[str] = set()
    con_ubicacion = 0

    for fila in resultado.proyectos:
        ubicacion = geo.extraer_ubicacion(fila.get("descripcion"), dep_nombre)
        if ubicacion["lat"] is not None:
            con_ubicacion += 1
            if ubicacion["departamento"]:
                departamentos.add(ubicacion["departamento"])
        proyectos.append(
            Proyecto(
                numero=fila["numero"],
                entidad=fila.get("entidad") or "Entidad no identificada",
                fecha_publicacion=fila.get("fecha_publicacion"),
                nomenclatura=fila.get("nomenclatura"),
                objeto=fila.get("objeto"),
                descripcion=fila.get("descripcion") or "",
                monto=fila.get("monto"),
                moneda=fila.get("moneda"),
                version_seace=fila.get("version_seace"),
                codigo_snip=fila.get("codigo_snip"),
                cui=fila.get("cui"),
                ubicacion=Ubicacion(**ubicacion),
                ids=fila.get("ids", {}),
                seace_url=SEACE_BASE_URL,
            )
        )

    return BuscarResponse(
        query=q,
        filtros={
            "departamento": dep_nombre,
            "anio": anio_id,
            "objeto": _nombre_de(obj_id, catalogs.OBJETOS),
            "tipo": _nombre_de(tip_id, catalogs.TIPOS_SELECCION),
        },
        total=resultado.total,
        pagina=resultado.pagina,
        paginas=resultado.paginas,
        por_pagina=resultado.por_pagina,
        resultados=proyectos,
        con_ubicacion=con_ubicacion,
        departamentos=sorted(departamentos),
        desde_cache=resultado.desde_cache,
        duracion_ms=int((time.perf_counter() - inicio) * 1000),
    )
