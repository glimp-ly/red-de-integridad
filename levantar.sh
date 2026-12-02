#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

PROD=false
RUN_SEED=false
RUN_DJI=false
RUN_TEST=false

mostrar_ayuda() {
    cat <<'EOF'
Uso: ./levantar.sh [opciones]

Compila los assets frontend (Vite), levanta los contenedores Docker, instala
dependencias si faltan, ejecuta migraciones, limpia cachés y verifica el servidor.

Opciones:
  --prod       Modo producción: optimiza autoloader de Composer y genera cachés
               de configuración, rutas y vistas (config:cache, route:cache, view:cache).
  --seed       Ejecuta php artisan db:seed --force tras migrar.
  --dji        Importa declaraciones juradas (php artisan declaraciones:importar).
  --test       Ejecuta la suite de pruebas (php artisan test) antes de cachear config.
  -h, --help   Muestra esta ayuda y termina.
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --prod)
            PROD=true
            ;;
        --seed)
            RUN_SEED=true
            ;;
        --dji)
            RUN_DJI=true
            ;;
        --test)
            RUN_TEST=true
            ;;
        -h|--help)
            mostrar_ayuda
            exit 0
            ;;
        *)
            echo "Error: opción desconocida '$1'." >&2
            echo "Usa './levantar.sh --help' para ver las opciones disponibles." >&2
            exit 1
            ;;
    esac
    shift
done

if ! command -v docker >/dev/null 2>&1; then
    echo "Error: Docker no está instalado o no se encuentra en PATH." >&2
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    echo "Error: el daemon de Docker no está en ejecución o no tienes permisos." >&2
    exit 1
fi

if docker compose version >/dev/null 2>&1; then
    COMPOSE=(docker compose)
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE=(docker-compose)
else
    echo "Error: ni 'docker compose' ni 'docker-compose' están disponibles." >&2
    exit 1
fi

echo "==> [1/5] Verificando archivo .env..."
if [[ ! -f .env ]]; then
    if [[ ! -f .env.example ]]; then
        echo "Error: no existe .env ni .env.example en $ROOT_DIR." >&2
        exit 1
    fi
    cp .env.example .env
    echo "    Se creó .env a partir de .env.example."
fi

echo "==> [2/5] Compilando assets frontend (npm run build)..."
NECESITA_NPM_INSTALL=false
if [[ ! -d node_modules ]]; then
    NECESITA_NPM_INSTALL=true
elif [[ -f package-lock.json && -f node_modules/.package-lock.json && package-lock.json -nt node_modules/.package-lock.json ]]; then
    NECESITA_NPM_INSTALL=true
elif [[ -f package-lock.json && ! -f node_modules/.package-lock.json ]]; then
    NECESITA_NPM_INSTALL=true
fi

if command -v npm >/dev/null 2>&1; then
    if [[ "$NECESITA_NPM_INSTALL" == true ]]; then
        if [[ -f package-lock.json ]]; then
            npm ci
        else
            npm install
        fi
    fi
    npm run build
else
    echo "    npm no encontrado en el host; compilando con contenedor temporal node:22-alpine..."
    NODE_CMD=""
    if [[ "$NECESITA_NPM_INSTALL" == true ]]; then
        if [[ -f package-lock.json ]]; then
            NODE_CMD="npm ci && "
        else
            NODE_CMD="npm install && "
        fi
    fi
    NODE_CMD="${NODE_CMD}npm run build"
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$ROOT_DIR:/app" \
        -w /app \
        node:22-alpine \
        sh -c "$NODE_CMD"
fi

echo "==> [3/5] Construyendo y levantando contenedores Docker..."
env UID="$(id -u)" GID="$(id -g)" "${COMPOSE[@]}" up -d --build

APP_LISTO=false
for _ in $(seq 1 30); do
    if "${COMPOSE[@]}" exec -T app php -v >/dev/null 2>&1; then
        APP_LISTO=true
        break
    fi
    sleep 1
done

if [[ "$APP_LISTO" != true ]]; then
    echo "Error: el contenedor 'app' no respondió a tiempo." >&2
    exit 1
fi

echo "==> [4/5] Verificando Composer, migraciones y cachés de Laravel..."
NECESITA_COMPOSER=false
if [[ ! -f vendor/autoload.php ]] || [[ -f composer.lock && composer.lock -nt vendor/autoload.php ]] || [[ "$PROD" == true ]]; then
    NECESITA_COMPOSER=true
fi

if [[ "$NECESITA_COMPOSER" == true ]]; then
    COMPOSER_ARGS=(install --no-interaction --prefer-dist)
    if [[ "$PROD" == true && "$RUN_TEST" == false ]]; then
        COMPOSER_ARGS+=(--no-dev --optimize-autoloader)
    elif [[ "$PROD" == true ]]; then
        COMPOSER_ARGS+=(--optimize-autoloader)
    fi
    "${COMPOSE[@]}" exec -T app composer "${COMPOSER_ARGS[@]}"
fi

if ! grep -Eq '^APP_KEY=' .env || grep -Eq '^APP_KEY=[[:space:]]*$' .env; then
    echo "    Generando APP_KEY..."
    "${COMPOSE[@]}" exec -T app php artisan key:generate --force
fi

"${COMPOSE[@]}" exec -T app php artisan migrate --force

if [[ "$RUN_SEED" == true ]]; then
    "${COMPOSE[@]}" exec -T app php artisan db:seed --force
fi

if [[ ! -L public/storage && ! -e public/storage ]]; then
    "${COMPOSE[@]}" exec -T app php artisan storage:link
fi

"${COMPOSE[@]}" exec -T app php artisan optimize:clear
"${COMPOSE[@]}" exec -T app php artisan cache:clear

if [[ "$RUN_DJI" == true ]]; then
    "${COMPOSE[@]}" exec -T app php artisan declaraciones:importar
fi

if [[ "$RUN_TEST" == true ]]; then
    echo "==> Ejecutando suite de pruebas (php artisan test)..."
    "${COMPOSE[@]}" exec -T app php artisan test
fi

if [[ "$PROD" == true ]]; then
    echo "    Generando cachés de producción (config, route, view)..."
    "${COMPOSE[@]}" exec -T app php artisan config:cache
    "${COMPOSE[@]}" exec -T app php artisan route:cache
    "${COMPOSE[@]}" exec -T app php artisan view:cache
fi

echo "==> [5/5] Reiniciando servicio app y verificando salud..."
env UID="$(id -u)" GID="$(id -g)" "${COMPOSE[@]}" restart app

SALUD_OK=false
for _ in $(seq 1 30); do
    if curl -fsS "http://127.0.0.1:8000/up" >/dev/null 2>&1; then
        SALUD_OK=true
        break
    fi
    sleep 1
done

if [[ "$SALUD_OK" != true ]]; then
    echo "Error: http://127.0.0.1:8000/up no respondió correctamente tras reiniciar." >&2
    "${COMPOSE[@]}" logs --tail=30 app || true
    exit 1
fi

echo ""
echo "Listo. Red de Integridad Lambayeque está arriba y verificada."
echo "  - URL local: http://localhost:8000"
echo "  - Estado /up: OK"
