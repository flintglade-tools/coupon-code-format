#!/bin/bash
# Start WordPress with the three plugins and run tests/test.php. Needs wp-playground-cli on the PATH.
cd "$(dirname "$0")/.."
log=$(mktemp)
wp-playground-cli server --port 9473 --wp "${WP:-latest}" --php "${PHPV:-8.3}" --workers 6 \
  --mount "$PWD:/wordpress/wp-content/plugins/vouchsmith-coupon-codes-for-woocommerce" \
  --blueprint tests/blueprint.json >"$log" 2>&1 &
pid=$!
trap 'kill $pid' EXIT
for i in $(seq 180); do
  grep -q 'Ready!' "$log" && break
  sleep 2
done
cat "$log"
if [ -n "$SHOTS" ]; then
  node tests/shots.js "$SHOTS" || exit 1
fi
out=$(curl -sS -L -b '' -m 600 http://127.0.0.1:9473/wp-content/plugins/vouchsmith-coupon-codes-for-woocommerce/tests/test.php)
echo "$out"
grep -q '^all passed$' <<<"$out"
