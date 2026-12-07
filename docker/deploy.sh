#!/usr/bin/env bash
set -euo pipefail

# Rebuild dan deploy stack PHQrueue via Podman Compose / Docker Compose.

ENGINE="auto"
NO_CACHE=false
SKIP_BUILD=false
WITH_CLOUDFLARE=false
NO_CLOUDFLARE=false
DOWN_ONLY=false
SKIP_HEALTH_CHECK=false

usage() {
    cat <<'EOF'
Penggunaan: ./docker/deploy.sh [opsi]

Opsi:
  --engine <auto|podman|docker>  Pilih container engine (default: auto)
  --no-cache                     Rebuild image tanpa build cache
  --skip-build                   Deploy ulang tanpa rebuild image
  --with-cloudflare              Paksa aktifkan compose.cloudflare.yml
  --no-cloudflare                Nonaktifkan compose.cloudflare.yml meski token ada di .env
  --down                         Hentikan seluruh container stack (volume tetap aman)
  --skip-health-check            Lewati pengecekan HTTP /up setelah deploy
  -h, --help                     Tampilkan bantuan ini
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --engine)
            ENGINE="${2:-}"
            shift 2
            ;;
        --no-cache)
            NO_CACHE=true
            shift
            ;;
        --skip-build)
            SKIP_BUILD=true
            shift
            ;;
        --with-cloudflare)
            WITH_CLOUDFLARE=true
            shift
            ;;
        --no-cloudflare)
            NO_CLOUDFLARE=true
            shift
            ;;
        --down)
            DOWN_ONLY=true
            shift
            ;;
        --skip-health-check)
            SKIP_HEALTH_CHECK=true
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        *)
            echo "[ERROR] Opsi tidak dikenal: $1" >&2
            usage
            exit 1
            ;;
    esac
done

if [[ "$WITH_CLOUDFLARE" == "true" && "$NO_CLOUDFLARE" == "true" ]]; then
    echo "[ERROR] Tidak dapat menggunakan --with-cloudflare dan --no-cloudflare bersamaan." >&2
    exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
cd "$PROJECT_ROOT"

resolve_engine() {
    case "$ENGINE" in
        podman|docker)
            if ! command -v "$ENGINE" >/dev/null 2>&1; then
                echo "[ERROR] Engine '$ENGINE' tidak ditemukan di PATH." >&2
                exit 1
            fi
            echo "$ENGINE"
            ;;
        auto)
            if command -v podman >/dev/null 2>&1; then
                echo "podman"
            elif command -v docker >/dev/null 2>&1; then
                echo "docker"
            else
                echo "[ERROR] Tidak ditemukan 'podman' maupun 'docker' di PATH." >&2
                exit 1
            fi
            ;;
        *)
            echo "[ERROR] Nilai --engine harus auto, podman, atau docker." >&2
            exit 1
            ;;
    esac
}

read_env_val() {
    local key="$1"
    local file="$2"
    local line
    line="$(grep -E "^[[:space:]]*${key}=" "$file" | tail -n 1 || true)"
    line="${line#*=}"
    line="${line%$'\r'}"
    # Hapus kutip pembuka & penutup jika ada
    line="${line#\"}"
    line="${line%\"}"
    line="${line#\'}"
    line="${line%\'}"
    printf '%s' "$line"
}

cleanup_stale_podman_nat() {
    local port="$1"
    if [[ ! "$port" =~ ^[0-9]+$ ]]; then
        return 0
    fi

    if command -v podman >/dev/null 2>&1 && podman machine list >/dev/null 2>&1; then
        podman machine ssh "
chains=\$(iptables -t nat -S 2>/dev/null | awk '/^-A NETAVARK-DN-.*--dport ${port} / {print \$2}' | sort -u)
for c in \$chains; do
    if ! iptables -t nat -S NETAVARK-HOSTPORT-DNAT 2>/dev/null | grep -q \"\$c\"; then
        iptables -t nat -F \"\$c\" 2>/dev/null || true
        iptables -t nat -X \"\$c\" 2>/dev/null || true
        echo \"    [WARN] Membersihkan rule NAT stale Podman: \$c\"
    fi
done
" 2>/dev/null || true
    fi
}

check_http_health() {
    local url="$1"
    local max_attempts="${2:-15}"
    local delay="${3:-2}"
    local code=""

    if ! command -v curl >/dev/null 2>&1; then
        return 1
    fi

    for ((i = 1; i <= max_attempts; i++)); do
        code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$url" || true)"
        if [[ "$code" =~ ^[23][0-9][0-9]$ ]]; then
            echo "$code"
            return 0
        fi
        if [[ "$i" -lt "$max_attempts" ]]; then
            sleep "$delay"
        fi
    done

    return 1
}

RESOLVED_ENGINE="$(resolve_engine)"
echo ""
echo "==> Menggunakan engine: $RESOLVED_ENGINE"

if [[ ! -f .env ]]; then
    if [[ ! -f .env.docker.example ]]; then
        echo "[ERROR] File .env maupun .env.docker.example tidak ditemukan." >&2
        exit 1
    fi
    cp .env.docker.example .env
    echo "    [WARN] File .env belum ada — disalin dari .env.docker.example."
fi

APP_PORT="$(read_env_val APP_PORT .env)"
APP_PORT="${APP_PORT:-8080}"
APP_URL="$(read_env_val APP_URL .env)"
APP_URL="${APP_URL%/}"
APP_KEY="$(read_env_val APP_KEY .env)"
CF_TOKEN="$(read_env_val CLOUDFLARE_TUNNEL_TOKEN .env)"

USE_CLOUDFLARE=false
if [[ "$WITH_CLOUDFLARE" == "true" ]]; then
    if [[ -z "$CF_TOKEN" ]]; then
        echo "[ERROR] CLOUDFLARE_TUNNEL_TOKEN di .env masih kosong." >&2
        exit 1
    fi
    USE_CLOUDFLARE=true
elif [[ "$NO_CLOUDFLARE" == "false" && -n "$CF_TOKEN" ]]; then
    USE_CLOUDFLARE=true
fi

COMPOSE_FILES=(-f compose.yml)
if [[ "$USE_CLOUDFLARE" == "true" ]]; then
    COMPOSE_FILES+=(-f compose.cloudflare.yml)
fi

ALL_COMPOSE_FILES=(-f compose.yml)
if [[ -f compose.cloudflare.yml ]]; then
    ALL_COMPOSE_FILES+=(-f compose.cloudflare.yml)
fi

if [[ "$DOWN_ONLY" == "true" ]]; then
    echo ""
    echo "==> Menghentikan seluruh stack PHQrueue"
    "$RESOLVED_ENGINE" compose "${ALL_COMPOSE_FILES[@]}" down
    if [[ "$RESOLVED_ENGINE" == "podman" ]]; then
        cleanup_stale_podman_nat "$APP_PORT"
    fi
    echo "    [OK] Stack berhasil dihentikan (volume data tetap aman)."
    exit 0
fi

if [[ "$SKIP_BUILD" == "false" ]]; then
    echo ""
    echo "==> Membangun ulang image aplikasi (app & nginx)"
    BUILD_ARGS=(build)
    if [[ "$NO_CACHE" == "true" ]]; then
        BUILD_ARGS+=(--no-cache)
    fi
    "$RESOLVED_ENGINE" compose -f compose.yml "${BUILD_ARGS[@]}"
else
    echo ""
    echo "==> Melewati tahap build image (--skip-build)"
fi

if [[ -z "$APP_KEY" ]]; then
    echo ""
    echo "==> APP_KEY masih kosong — membuat APP_KEY baru secara otomatis"
    GENERATED_KEY="$("$RESOLVED_ENGINE" compose -f compose.yml run --rm --no-deps app php artisan key:generate --show | tail -n 1 | tr -d '\r')"
    if [[ "$GENERATED_KEY" != base64:* ]]; then
        echo "[ERROR] Gagal membuat APP_KEY otomatis." >&2
        exit 1
    fi
    if grep -qE '^APP_KEY=' .env; then
        sed -i.bak "s|^APP_KEY=.*|APP_KEY=${GENERATED_KEY}|" .env && rm -f .env.bak
    else
        printf '\nAPP_KEY=%s\n' "$GENERATED_KEY" >> .env
    fi
    echo "    [OK] APP_KEY berhasil dibuat dan disimpan ke .env"
fi

echo ""
echo "==> Menghentikan container lama dengan bersih"
"$RESOLVED_ENGINE" compose "${ALL_COMPOSE_FILES[@]}" down

if [[ "$RESOLVED_ENGINE" == "podman" ]]; then
    cleanup_stale_podman_nat "$APP_PORT"
fi

if [[ "$USE_CLOUDFLARE" == "true" ]]; then
    echo ""
    echo "==> Menjalankan stack (App + Nginx + MySQL + Cloudflare Tunnel)"
else
    echo ""
    echo "==> Menjalankan stack (App + Nginx + MySQL)"
fi

"$RESOLVED_ENGINE" compose "${COMPOSE_FILES[@]}" up -d

echo ""
echo "==> Status container"
"$RESOLVED_ENGINE" compose "${COMPOSE_FILES[@]}" ps

if [[ "$SKIP_HEALTH_CHECK" == "false" ]]; then
    echo ""
    echo "==> Verifikasi endpoint kesehatan (/up)"
    LOCAL_URL="http://127.0.0.1:${APP_PORT}/up"
    if LOCAL_CODE="$(check_http_health "$LOCAL_URL" 15 2)"; then
        echo "    [OK] Lokal (${LOCAL_URL}) -> HTTP ${LOCAL_CODE}"
    else
        echo "    [WARN] Endpoint lokal (${LOCAL_URL}) belum merespons 200 OK."
    fi

    if [[ "$USE_CLOUDFLARE" == "true" && "$APP_URL" =~ ^https?:// ]]; then
        PUBLIC_URL="${APP_URL}/up"
        if PUBLIC_CODE="$(check_http_health "$PUBLIC_URL" 10 2)"; then
            echo "    [OK] Cloudflare (${PUBLIC_URL}) -> HTTP ${PUBLIC_CODE}"
        else
            echo "    [WARN] Endpoint publik (${PUBLIC_URL}) belum merespons 200 OK."
        fi
    fi
fi

echo ""
echo "Deploy PHQrueue selesai!"
echo "    Akses lokal  : http://localhost:${APP_PORT}"
if [[ "$USE_CLOUDFLARE" == "true" && -n "$APP_URL" ]]; then
    echo "    Akses publik : ${APP_URL}"
fi
