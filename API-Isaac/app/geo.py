"""Geolocalización de proyectos a partir del texto de la desucción del SEACE.

No se consulta un servicio externo de geocodificación: se usa el catálogo
UBIGEO del INEI (departamento / provincia / distrito con latitud y longitud).
Las coordenadas son la capital del distrito, no el punto exacto de la obra.
"""

from __future__ import annotations

import csv
import re
import unicodedata
from collections import defaultdict
from dataclasses import dataclass
from difflib import SequenceMatcher
from functools import lru_cache
from typing import Iterable

from .config import UBIGEO_FILE


@dataclass(frozen=True)
class Ubigeo:
    departamento: str
    provincia: str
    distrito: str
    codigo: str
    lat: float
    lon: float


def normalizar(texto: str | None) -> str:
    """Normaliza nombres para compararlos sin tildes, Ñ ni puntuación."""
    if not texto:
        return ""
    descompuesto = unicodedata.normalize("NFKD", str(texto))
    sin_tildes = "".join(c for c in descompuesto if not unicodedata.combining(c))
    limpio = re.sub(r"[^A-Z0-9]+", " ", sin_tildes.upper())
    return re.sub(r"\s+", " ", limpio).strip()


_DEPARTAMENTO_RE = re.compile(
    r"\bDEPARTAMENTO\s+(?:DE\s+|DEL\s+|DE LA\s+)?([A-Z0-9 ]{3,70}?)"
    r"(?=,|\bPROVINCIA\b|\bDISTRITO\b|\bDISTRITAL\b|\bCON\b|\bEN\b|$)"
)
_PROVINCIA_RE = re.compile(
    r"\bPROVINCIA\s+(?:DE\s+|DEL\s+|DE LA\s+)?([A-Z0-9 ]{3,70}?)"
    r"(?=,|\bDISTRITO\b|\bDISTRITAL\b|\bDEPARTAMENTO\b|\bCON\b|\bEN\b|$)"
)
_DISTRITO_RE = re.compile(
    r"\b(?:DISTRITO|DISTRITAL|DIST)\s+(?:DE\s+|DEL\s+|DE LA\s+|DE LOS\s+)?([A-Z0-9 ]{3,70}?)"
    r"(?=,|\bPROVINCIA\b|\bDEPARTAMENTO\b|\bCON\b|\bEN\b|$)"
)


class GeoIndex:
    """Índice en memoria del UBIGEO con búsqueda tolerante a variantes de texto."""

    def __init__(self, archivo: str | None = None) -> None:
        ruta = UBIGEO_FILE if archivo is None else archivo
        self.distritos: dict[str, list[Ubigeo]] = defaultdict(list)
        self.provincias: dict[str, list[Ubigeo]] = defaultdict(list)
        self.departamentos: dict[str, list[Ubigeo]] = defaultdict(list)
        self.centros_provincia: dict[str, tuple[float, float]] = {}
        self.centros_departamento: dict[str, tuple[float, float]] = {}
        self.registros: list[Ubigeo] = []

        with open(ruta, encoding="utf-8-sig", newline="") as archivo_csv:
            for fila in csv.DictReader(archivo_csv):
                try:
                    registro = Ubigeo(
                        departamento=fila["departamento"].strip(),
                        provincia=fila["provincia"].strip(),
                        distrito=fila["distrito"].strip(),
                        codigo=fila["ubigeo"].strip(),
                        lat=float(fila["latitud"]),
                        lon=float(fila["longitud"]),
                    )
                except (KeyError, TypeError, ValueError):
                    continue
                self.registros.append(registro)
                self.distritos[normalizar(registro.distrito)].append(registro)
                self.provincias[self._clave_provincia(registro.departamento, registro.provincia)].append(registro)
                self.departamentos[normalizar(registro.departamento)].append(registro)

        for clave, items in self.provincias.items():
            self.centros_provincia[clave] = self._promedio(items)
        for clave, items in self.departamentos.items():
            self.centros_departamento[clave] = self._promedio(items)

        nombres_ordenados = sorted((k for k in self.distritos if len(k) >= 6), key=len, reverse=True)
        patron = "|".join(re.escape(n) for n in nombres_ordenados)
        self._patron_distrito = re.compile(rf"(?<![A-Z])({patron})(?![A-Z])") if patron else None

        nombres_departamento = sorted(
            (k for k in self.departamentos if len(k) >= 4), key=len, reverse=True
        )
        patron_dep = "|".join(re.escape(n) for n in nombres_departamento)
        self._patron_departamento = re.compile(rf"(?<![A-Z])({patron_dep})(?![A-Z])")

        nombres_provincia = sorted(
            {k.split("|", 1)[1] for k in self.provincias if len(k.split("|", 1)[1]) >= 5},
            key=len,
            reverse=True,
        )
        patron_prov = "|".join(re.escape(n) for n in nombres_provincia)
        self._patron_provincia = re.compile(rf"(?<![A-Z])({patron_prov})(?![A-Z])")

    @staticmethod
    def _clave_provincia(departamento: str, provincia: str) -> str:
        return f"{normalizar(departamento)}|{normalizar(provincia)}"

    @staticmethod
    def _promedio(items: Iterable[Ubigeo]) -> tuple[float, float]:
        lista = list(items)
        if not lista:
            return (-9.19, -75.02)
        return (
            round(sum(i.lat for i in lista) / len(lista), 6),
            round(sum(i.lon for i in lista) / len(lista), 6),
        )

    @staticmethod
    def _coincidencia(clave: str, candidatas: Iterable[str]) -> str | None:
        candidatas = list(candidatas)
        if not clave or not candidatas:
            return None
        if clave in candidatas:
            return clave
        mejor: str | None = None
        mejor_score = 0.0
        for candidata in candidatas:
            if len(candidata) < 5:
                continue
            if candidata.startswith(clave) or clave.startswith(candidata):
                score = 0.95
            else:
                score = SequenceMatcher(None, clave, candidata).ratio()
            if score > mejor_score:
                mejor, mejor_score = candidata, score
        return mejor if mejor_score >= 0.82 else None

    def _resolver_departamento(self, texto: str | None) -> tuple[str | None, list[Ubigeo]]:
        clave = normalizar(texto)
        if not clave:
            return None, []
        encontrada = self._coincidencia(clave, self.departamentos.keys())
        return encontrada, (self.departamentos[encontrada] if encontrada else [])

    def _resolver_provincia(
        self, texto: str | None, dep: str | None, prov_txt: str | None = None
    ) -> tuple[str | None, list[Ubigeo]]:
        clave_texto = normalizar(prov_txt)
        if dep:
            candidatas = [k for k in self.provincias if k.startswith(f"{dep}|")]
            if clave_texto:
                sufijo = f"|{clave_texto}"
                exactas = [k for k in candidatas if k.endswith(sufijo)]
                if exactas:
                    return exactas[0], self.provincias[exactas[0]]
            if len(candidatas) == 1:
                return candidatas[0], self.provincias[candidatas[0]]
            if clave_texto:
                mejor = self._coincidencia(clave_texto, [k.split("|", 1)[1] for k in candidatas])
                if mejor:
                    clave = f"{dep}|{mejor}"
                    return clave, self.provincias[clave]
            return None, []

        if not clave_texto:
            return None, []
        nombres = [k.split("|", 1)[1] for k in self.provincias]
        mejor = self._coincidencia(clave_texto, nombres)
        if not mejor:
            return None, []
        claves = [k for k in self.provincias if k.endswith(f"|{mejor}")]
        return (claves[0], self.provincias[claves[0]]) if claves else (None, [])

    def _resolver_distrito(
        self, texto: str | None, dep: str | None, prov: str | None
    ) -> Ubigeo | None:
        clave = normalizar(texto)
        if not clave:
            return None
        candidatos = self.distritos.get(clave, [])
        if not candidatos and len(clave) >= 5:
            mejor = self._coincidencia(clave, self.distritos.keys())
            candidatos = self.distritos[mejor] if mejor else []
        if not candidatos:
            return None
        if dep:
            filtrados = [d for d in candidatos if normalizar(d.departamento) == dep]
            if filtrados:
                candidatos = filtrados
        if prov:
            nombre_prov = prov.split("|", 1)[1]
            filtrados = [d for d in candidatos if normalizar(d.provincia) == nombre_prov]
            if filtrados:
                candidatos = filtrados
        return candidatos[0]

    def extraer_ubicacion(
        self, descripcion: str | None, departamento_filtro: str | None = None
    ) -> dict:
        """Devuelve la mejor ubicación detectable, con coordenadas y precisión."""
        texto = normalizar(descripcion)
        encontrado_dep = _DEPARTAMENTO_RE.search(texto)
        encontrado_prov = _PROVINCIA_RE.search(texto)
        encontrado_dist = _DISTRITO_RE.search(texto)

        detectado = bool(encontrado_dist or encontrado_prov or encontrado_dep)
        dep_del_filtro = normalizar(departamento_filtro)
        dep, items_dep = self._resolver_departamento(
            departamento_filtro if dep_del_filtro and dep_del_filtro in self.departamentos else None
        )
        if not dep and encontrado_dep:
            dep, items_dep = self._resolver_departamento(encontrado_dep.group(1))

        prov_txt = encontrado_prov.group(1) if encontrado_prov else None
        prov, items_prov = self._resolver_provincia(prov_txt, dep, prov_txt)

        registro = None
        if encontrado_dist:
            registro = self._resolver_distrito(encontrado_dist.group(1), dep, prov)
        if registro is None and self._patron_distrito and len(texto) > 12:
            coincidencia = self._patron_distrito.search(texto)
            if coincidencia:
                registro = self._resolver_distrito(coincidencia.group(1), dep, prov)
                if registro:
                    dep = normalizar(registro.departamento)
                    prov = self._clave_provincia(registro.departamento, registro.provincia)
                    detectado = True

        # Último recurso: nombres de departamento/provincia sueltos en la descripción
        # (por ejemplo "L.D. PUNO" o "CARRETERA VECINAL LM 521 ... LIMA").
        if registro is None and not prov and not dep and len(texto) > 8:
            coincidencia_dep = self._patron_departamento.search(texto)
            if coincidencia_dep:
                dep, items_dep = self._resolver_departamento(coincidencia_dep.group(1))
                detectado = bool(dep)
        if registro is None and not prov and not dep and len(texto) > 8:
            coincidencia_prov = self._patron_provincia.search(texto)
            if coincidencia_prov:
                prov, items_prov = self._resolver_provincia(
                    coincidencia_prov.group(1), None, coincidencia_prov.group(1)
                )
                detectado = bool(prov)

        if registro:
            lat, lon = registro.lat, registro.lon
            departamento, provincia, distrito = (
                registro.departamento,
                registro.provincia,
                registro.distrito,
            )
            precision = "distrito"
        elif prov and items_prov:
            lat, lon = self.centros_provincia[prov]
            departamento = items_prov[0].departamento
            provincia = items_prov[0].provincia
            distrito = None
            precision = "provincia"
        elif dep and items_dep:
            lat, lon = self.centros_departamento[dep]
            departamento = items_dep[0].departamento
            provincia = distrito = None
            precision = "departamento"
        else:
            return {
                "departamento": None,
                "provincia": None,
                "distrito": None,
                "lat": None,
                "lon": None,
                "precision": None,
                "texto": None,
                "fuente": None,
            }

        partes = [distrito, provincia, departamento] if precision == "distrito" else [
            provincia,
            departamento,
        ] if precision == "provincia" else [departamento]
        return {
            "departamento": departamento,
            "provincia": provincia,
            "distrito": distrito,
            "lat": lat,
            "lon": lon,
            "precision": precision,
            "texto": ", ".join(p for p in partes if p),
            "fuente": "descripcion" if detectado else ("filtro" if dep_del_filtro else None),
        }

    def sugerencias(self, consulta: str, limite: int = 12) -> list[dict]:
        """Sugerencias de ubigeo para autocompletado (distrito, provincia, dept.)."""
        clave = normalizar(consulta)
        if len(clave) < 3:
            return []
        vistos: set[str] = set()
        resultados: list[dict] = []
        for registro in self.registros:
            nombre = normalizar(registro.distrito)
            if not nombre.startswith(clave):
                continue
            texto = f"{registro.distrito}, {registro.provincia}, {registro.departamento}"
            if texto in vistos:
                continue
            vistos.add(texto)
            resultados.append(
                {
                    "texto": texto,
                    "ubigeo": registro.codigo,
                    "lat": registro.lat,
                    "lon": registro.lon,
                }
            )
            if len(resultados) >= limite:
                break
        return resultados


@lru_cache(maxsize=1)
def get_geo_index() -> GeoIndex:
    return GeoIndex()
