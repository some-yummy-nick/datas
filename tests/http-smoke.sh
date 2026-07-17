#!/usr/bin/env sh
set -eu

APP_PORT="${APP_PORT:-$(awk -F= '$1 == "APP_PORT" {print $2; found=1} END {if (!found) print "8080"}' .env 2>/dev/null)}"
BASE_URL="${BASE_URL:-http://localhost:${APP_PORT}}"

curl -fsS "$BASE_URL/health" >/dev/null
curl -fsS "$BASE_URL/api/products" >/dev/null
curl -fsS "$BASE_URL/api/admin/reports/sales" >/dev/null
curl -fsS "$BASE_URL/api/admin/reports/top-products" >/dev/null

echo "HTTP smoke tests passed."
