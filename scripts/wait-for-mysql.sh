#!/usr/bin/env bash
set -euo pipefail
HOST="${1:-127.0.0.1}"; PORT="${2:-3306}"; TIMEOUT="${3:-60}"
for i in $(seq 1 "$TIMEOUT"); do
  (echo > /dev/tcp/$HOST/$PORT) >/dev/null 2>&1 && exit 0
  sleep 1
done
exit 1
