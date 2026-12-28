#!/bin/bash
# Start WordPress with the three plugins and run tests/test.php. Needs wp-playground-cli on the PATH.
cd "$(dirname "$0")/.."
wp-playground-cli server --port 9473 --wp "${WP:-latest}" --php "${PHPV:-8.3}" --workers 6 --verbosity quiet \
  --mount "$PWD:/wordpress/wp-content/plugins/coupon-code-format-for-woocommerce" \
  --mount "$PWD/tests/test.php:/wordpress/ccf-test.php" --blueprint tests/blueprint.json &
pid=$!
trap 'kill $pid' EXIT
for i in $(seq 90); do
  sleep 2
  [ "$(curl -s -m 5 -o /dev/null -w '%{http_code}' http://127.0.0.1:9473/wp-login.php)" = 200 ] && break
done
curl -s -m 600 http://127.0.0.1:9473/ccf-test.php | tee /tmp/ccf-test.txt
grep -q '^all passed$' /tmp/ccf-test.txt
