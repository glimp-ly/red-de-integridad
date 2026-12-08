# SEACE Geo

API en **FastAPI** que consulta el [Buscador Público del SEACE](https://prod2.seace.gob.pe/seacebus-uiwd-pub/buscadorPublico/buscadorPublico.xhtml) mediante web scraping y muestra los proyectos sobre un mapa interactivo, junto con una página web local de interfaz azul/blanca.

## ¿Qué hace?

1. Inicia una sesión HTTP contra el buscador del SEACE (JSF/PrimeFaces).
2. Reproduce la petición AJAX interna del botón «Buscar» (ViewState + cookies + parámetros del formulario).
3. Parsea la tabla de resultados: entidad, fecha, nomenclatura, objeto, descripción, monto, CUI/SNIP, etc.
4. Extrae la ubicación de la descripción (`DISTRITO DE …`, `PROVINCIA DE …`, `DEPARTAMENTO DE …`) y la cruza con el catálogo **UBIGEO del INEI** (1 891 distritos con latitud/longitud).
5. Devuelve los proyectos con coordenadas y la web los pinta como marcadores en **Leaflet + OpenStreetMap** (no requiere API key de Google Maps).

> Las coordenadas son de la **capital del distrito**, no del punto exacto de la obra. Es una ubicación aproximada a nivel distrito / provincia / departamento.

## Estructura

```text
app/
  main.py            # endpoints FastAPI y página principal
  config.py          # URLs, timeouts y TTL de caché
  catalogs.py        # códigos de departamentos, objetos y tipos del SEACE
  schemas.py         # modelos Pydantic
  geo.py             # índice UBIGEO + extracción de ubicación
  seace/
    client.py        # sesión, scraping AJAX, paginación y caché
    parser.py        # parseo de respuestas JSF/PrimeFaces
data/ubigeo.csv      # catálogo UBIGEO con coordenadas
static/
  index.html         # interfaz web
  styles.css         # diseño azul/blanco
  app.js             # búsqueda, tarjetas y mapa Leaflet
requirements.txt
```

## Instalación y ejecución

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
uvicorn app.main:app --reload --host 127.0.0.1 --port 8000
```

Abre <http://127.0.0.1:8000>.

Documentación interactiva: <http://127.0.0.1:8000/docs>.

## Endpoints

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/` | Página web local |
| GET | `/api/salud` | Estado del servicio y número de registros UBIGEO |
| GET | `/api/health` | Healthcheck simple |
| GET | `/api/catalogos` | Departamentos, años, objetos y tipos de selección |
| GET | `/api/buscar` | Búsqueda principal (con geolocalización) |
| GET | `/api/geo/sugerencias?q=lima` | Sugerencias de ubigeo |

Ejemplo:

```text
GET /api/buscar?q=carretera&anio=2026&departamento=16&objeto=64&pagina=1
```

Parámetros de `/api/buscar`:

- `q`: texto a buscar en la descripción del objeto (máx. 300 caracteres).
- `anio`, `departamento`, `objeto`, `tipo`: aceptan el **ID** del catálogo o su nombre.
- `pagina`: 1..50 (15 resultados por página, según el SEACE).

> El buscador del SEACE solo devuelve resultados cuando se envía un año de convocatoria. Si no envías `anio`, la API usa el año actual automáticamente.

Respuesta (resumen):

```json
{
  "total": 998,
  "pagina": 1,
  "paginas": 67,
  "por_pagina": 15,
  "con_ubicacion": 14,
  "departamentos": ["MADRE DE DIOS", "PUNO", "TACNA"],
  "resultados": [
    {
      "numero": 1,
      "entidad": "MUNICIPALIDAD DISTRITAL DE LAS PIEDRAS",
      "nomenclatura": "LP-ABR-4-2026-MDLP/CS-1",
      "objeto": "Obra",
      "descripcion": "EJECUCION DE OBRA … DISTRITO DE LAS PIEDRAS, PROVINCIA DE TAMBOPATA, DEPARTAMENTO DE MADRE DE DIOS",
      "monto": 4999900.0,
      "moneda": "PEN",
      "ubicacion": {
        "departamento": "Madre de Dios",
        "provincia": "Tambopata",
        "distrito": "Las Piedras",
        "lat": -12.3389,
        "lon": -69.0308,
        "precision": "distrito",
        "texto": "Las Piedras, Tambopata, Madre de Dios"
      }
    }
  ]
}
```

## Configuración (variables de entorno opcionales)

| Variable | Valor por defecto | Uso |
| --- | --- | --- | 
| `SEACE_BASE_URL` | URL del buscador público | Permite apuntar a otro entorno |
| `SEACE_TIMEOUT` | `60` | Timeout HTTP en segundos |
| `SEACE_CACHE_TTL` | `300` | Caché de búsquedas en segundos |
| `SEACE_MAX_PAGES` | `50` | Límite de páginas por consulta |
| `SEACE_USER_AGENT` | Chrome (Windows) | User-Agent de las peticiones |

## Notas

- El buscador del SEACE usa un token reCAPTCHA en la interfaz, pero el endpoint AJAX interno devuelve los mismos resultados; el scraper usa ese flujo y no necesita credenciales.
- Las búsquedas se serializan y se cachean 5 minutos para no saturar el sitio del OECE.
- Si el SEACE cambia sus IDs internos (`j_idt…`), habrá que actualizar `app/seace/client.py` y `app/catalogs.py`.
- Este proyecto es de uso informativo sobre datos públicos. Úsalo de forma responsable.

## Fuente de datos

- Buscador público: OSCE / SEACE.
- Ubigeo con coordenadas: [MichaelSuarez0/ubigeos_peru](https://github.com/MichaelSuarez0/ubigeos_peru) (datos INEI), incluido localmente en `data/ubigeo.csv`.
- Mapa: Leaflet + OpenStreetMap.
