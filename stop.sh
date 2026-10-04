#!/usr/bin/env bash
# Menghentikan seluruh container Money Record (data tetap aman di named volume).
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
docker compose -f "${APP_DIR}/docker-compose.yml" down
echo "✓ Container stopped."