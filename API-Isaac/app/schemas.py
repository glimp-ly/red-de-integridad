"""Modelos de respuesta de la API."""

from __future__ import annotations

from typing import Any

from pydantic import BaseModel, Field


class Ubicacion(BaseModel):
    departamento: str | None = None
    provincia: str | None = None
    distrito: str | None = None
    lat: float | None = None
    lon: float | None = None
    precision: str | None = Field(default=None, description="distrito | provincia | departamento | null")
    texto: str | None = None
    fuente: str | None = None


class Proyecto(BaseModel):
    numero: int
    entidad: str
    fecha_publicacion: str | None = None
    nomenclatura: str | None = None
    objeto: str | None = None
    descripcion: str
    monto: float | None = None
    moneda: str | None = None
    version_seace: str | None = None
    codigo_snip: str | None = None
    cui: str | None = None
    ubicacion: Ubicacion
    ids: dict[str, Any] = Field(default_factory=dict)
    seace_url: str


class BuscarResponse(BaseModel):
    query: str
    filtros: dict[str, str | None]
    total: int
    pagina: int
    paginas: int
    por_pagina: int
    resultados: list[Proyecto]
    con_ubicacion: int
    departamentos: list[str]
    desde_cache: bool = False
    duracion_ms: int = 0
    fuente: str = "SEACE - Buscador Público"
