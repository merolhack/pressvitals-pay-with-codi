#!/usr/bin/env bash
# Instala WP, activa el plugin y verifica debug.log vacio en cada servicio de la matriz.
# Requiere: docker compose up -d --env-file ../.env (desde docker/)
set -u
export GIT_PAGER=cat
cd "$(dirname "$0")/.." || exit 1
fail=0
for svc in wp-latest wp-previous wp-woo; do
  echo "== $svc =="
  C="docker compose --env-file ../.env exec -T -u www-data $svc"
  if ! docker compose --env-file ../.env exec -T $svc which wp >/dev/null 2>&1; then
    docker compose --env-file ../.env exec -T $svc bash -c 'curl -sSLo /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar && chmod +x /usr/local/bin/wp'
  fi
  $C wp core install --url="http://localhost" --title=QA --admin_user=admin --admin_password="$(openssl rand -hex 8)" --admin_email=qa@example.com --skip-email 2>&1 | tail -1
  [ "$svc" = "wp-woo" ] && $C wp plugin install woocommerce --version=10.3.0 --activate 2>&1 | tail -1
  $C wp plugin activate pressvitals-pay-with-codi 2>&1 | tail -1
  $C wp eval 'echo do_shortcode("[pressvitals_codi_pay amount=\"0.01\" concept=\"QA\" reference=\"1\"]") ? "shortcode ok\n" : "shortcode FAIL\n";'
  if $C bash -c 'grep -vE "Automatic (plugin |theme )?updates" wp-content/debug.log 2>/dev/null | grep -q .'; then echo "debug.log CON ERRORES"; $C cat wp-content/debug.log | head -20; fail=1; else echo "debug.log limpio"; fi
done
exit $fail
