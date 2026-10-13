#!/usr/bin/env bash
# Menghentikan seluruh service Money Record (data tetap aman).
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
exec "${APP_DIR}/start.sh" stop