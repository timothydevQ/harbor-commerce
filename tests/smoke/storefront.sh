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
check "No X-Powered-By"        "! grep -qi '^x-powered-by' <<<\"\$H\""
check "xmlrpc blocked"         "[[ \$(curl -s -o /dev/null -w '%{http_code}' -X POST $BASE/xmlrpc.php) =~ ^(403|404|405)$ ]]"
check "User REST hidden"       "[[ \$(curl -s -o /dev/null -w '%{http_code}' $BASE/wp-json/wp/v2/users) =~ ^(401|403|404)$ ]]"

echo "Cart flow"
PID=$(curl -s "$BASE/wp-json/wc/store/v1/products?search=Ridgeline" | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j[0]["id"] ?? "";')
check "Store API finds product" "[[ -n '$PID' ]]"
curl -s -c "$JAR" -b "$JAR" -o /dev/null "$BASE/?add-to-cart=$PID"
CART="$(curl -s -c "$JAR" -b "$JAR" "$BASE/cart/")"
check "Item in cart"           "grep -q 'Ridgeline' <<<\"\$CART\""
check "Free-shipping bar"      "grep -q 'harbor-fsb' <<<\"\$CART\""
CH="$(curl -sI -b "$JAR" "$BASE/checkout/")"
check "Checkout not cacheable" "grep -qi 'cache-control:.*no-store' <<<\"\$CH\""
CO="$(curl -s -b "$JAR" "$BASE/checkout/")"
check "Email field first"      "php -r '\$h=stream_get_contents(STDIN); exit(strpos(\$h,\"billing_email_field\") < strpos(\$h,\"billing_first_name_field\") ? 0 : 1);' <<<\"\$CO\""
check "Harbor Pay offered"     "grep -q 'payment_method_harbor_pay' <<<\"\$CO\""
check "Order bump offered"     "grep -q 'harbor_order_bump' <<<\"\$CO\""

echo; echo "passed=$pass failed=$fail"
[[ $fail -eq 0 ]]
