#!/bin/bash
# Start WordPress with the three plugins and run tests/test.php. Needs wp-playground-cli on the PATH.
cd "$(dirname "$0")/.."
wp-playground-cli server --port 9473 --wp "${WP:-latest}" --php "${PHPV:-8.3}" --workers 6 \
  --mount "$PWD:/wordpress/wp-content/plugins/coupon-code-format-for-woocommerce" \
  --blueprint tests/blueprint.json &
pid=$!
trap 'kill $pid' EXIT
out=$(mktemp)
for i in $(seq 90); do
  sleep 2
  [ "$(curl -s -m 5 -o /dev/null -w '%{http_code}' http://127.0.0.1:9473/wp-login.php)" = 200 ] && break
done
curl -sS -L -b '' -m 600 -w '\n(HTTP %{http_code}, %{size_download} bytes)\n' http://127.0.0.1:9473/wp-content/plugins/coupon-code-format-for-woocommerce/tests/test.php | tee "$out"
grep -q '^all passed$' "$out"
