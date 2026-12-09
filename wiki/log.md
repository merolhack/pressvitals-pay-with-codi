# Log

## [2026-12-05] ingest | wiki/raw poblado (scripts/ingest-wiki-raw.sh)
## [2026-12-05] rule | AGENTS.md secciones 6 (Zone.Identifier) y 7 (credenciales en .env); .env.example, .gitignore, scripts/clean-zone-identifier.sh
## [2026-12-05] build | infra-aws (CDK, 3 Lambdas, tests), plugin-wordpress (core, shortcode, Woo gateway), docker/ matriz QA
## [2026-12-05] release-prep | phpcs.xml (0 errores/warnings), .pot, readme.txt WP.org, .wordpress-org/ assets, .distignore, build-zip.py, deploy.yml, README.md, HISTORY.md
## [2026-12-08] verify+fix | Primer cobro real CoDi $0.01 MXN verificado end-to-end (QR -> pago real -> webhook -> DynamoDB PAID -> polling WP); temporizador desacoplado del polling a 1 s con formato MM:SS en pvc-checkout.js, shortcode y WC gateway
## [2026-12-09] release+wiki | Tested up to 7.2 + .pot + PCP 0 errores + ZIP dist/pressvitals-pay-with-codi-1.0.0.zip enviado a WordPress.org (Pass / Awaiting Review); lecciones ingestadas en wiki y reglas globales de Antigravity IDE
## [2026-12-09] feat+qa | Soporte WooCommerce Checkout Blocks (AbstractPaymentMethodType + pvc-wc-blocks.js) y HPOS; PCP 0 errores; matriz Docker (wp-latest, wp-previous, wp-woo) limpia; ZIP regenerado
