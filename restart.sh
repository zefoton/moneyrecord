#!/usr/bin/env bash
# Restart cepat Money Record: stop lalu start kembali dan bersihkan cache.
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
exec "${APP_DIR}/start.sh" restart