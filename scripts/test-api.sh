#!/bin/bash
set -e

# Use php to parse JSON since python isn't installed in this image.
OUT=$(docker exec hotel-erp-api php scripts/dump-token.php 2>&1)
TOKEN=$(echo "$OUT" | docker exec hotel-erp-api php -r 'echo json_decode(stream_get_contents(STDIN), true)["token"];')
ESTAB=$(echo "$OUT" | docker exec hotel-erp-api php -r 'echo json_decode(stream_get_contents(STDIN), true)["establishment_id"];')
UUID=$(docker exec hotel-erp-api php -r 'echo \Illuminate\Support\Str::uuid()->toString();')

echo "ESTAB=$ESTAB"
echo "TOKEN=$TOKEN"

echo "=== /users/me with X-Establishment-Id ==="
docker exec hotel-erp-api curl -s -X GET "http://localhost:8000/api/v1/users/me" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "X-Establishment-Id: $ESTAB"
echo

echo "=== /reservations/availability with X-Establishment-Id ==="
docker exec hotel-erp-api curl -s -X GET "http://localhost:8000/api/v1/reservations/availability?establishment_id=$ESTAB&check_in_date=2027-01-15&check_out_date=2027-01-18&adults=2" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "X-Establishment-Id: $ESTAB"
echo

echo "=== /reservations (POST) with X-Establishment-Id ==="
docker exec hotel-erp-api curl -s -X POST "http://localhost:8000/api/v1/reservations" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "X-Establishment-Id: $ESTAB" \
  --data "{\"establishment_id\":\"$ESTAB\",\"reference\":\"TEST-$UUID\",\"check_in_date\":\"2027-01-15\",\"check_out_date\":\"2027-01-18\",\"adults\":2,\"children\":0,\"guest_full_name\":\"John Doe\",\"guest_email\":\"john@example.com\",\"guest_phone\":\"+33612345678\",\"guest_locale\":\"fr-FR\",\"guest_country_code\":\"FR\",\"idempotency_key\":\"$UUID\"}"
echo


