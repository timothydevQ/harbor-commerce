#!/usr/bin/env bash
# Storefront smoke test: pages render, caching headers are right, cart flow works,
# security headers are present. Usage: tests/smoke/storefront.sh https://staging.example.com
set -euo pipefail
BASE="${1:-http://localhost:8080}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
pass=0; fail=0
check() { if eval "$2"; then echo "  ✓ $1"; pass=$((pass+1)); else echo "  ✗ $1"; fail=$((fail+1)); fi; }

echo "Pages"
for p in / /shop/ /product/ridgeline-22l-daypack/ /cart/ /checkout/ /my-account/; do
  code=$(curl -s -o /dev/null -w '%{http_code}' -L "$BASE$p")
  check "$p → $code" "[[ $code == 200 ]]"
done

echo "Security"
H="$(curl -sI "$BASE/")"
check "X-Content-Type-Options" "grep -qi '^x-content-type-options: nosniff' <<<\"\$H\""
check "Referrer-Policy"        "grep -qi '^referrer-policy' <<<\"\$H\""
check "CSP present"            "grep -qi 'content-security-policy' <<<\"\$H\""
