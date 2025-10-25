#!/usr/bin/env bash
set -euo pipefail
URL="${1:-http://localhost:8080}"; TIMEOUT="${2:-60}"
for i in $(seq 1 "$TIMEOUT"); do
  code=$(curl -s -o /dev/null -w "%{http_code}" "$URL" || true)
  [[ "$code" =~ ^(200|302)$ ]] && exit 0
  sleep 1
done
exit 1
