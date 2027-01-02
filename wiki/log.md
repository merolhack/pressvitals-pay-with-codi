# Log

## [2026-12-05] ingest | wiki/raw poblado (scripts/ingest-wiki-raw.sh)
## [2026-12-05] rule | AGENTS.md secciones 6 (Zone.Identifier) y 7 (credenciales en .env); .env.example, .gitignore, scripts/clean-zone-identifier.sh
## [2026-12-05] build | infra-aws (CDK, 3 Lambdas, tests), plugin-wordpress (core, shortcode, Woo gateway), docker/ matriz QA
## [2026-12-05] release-prep | phpcs.xml (0 errores/warnings), .pot, readme.txt WP.org, .wordpress-org/ assets, .distignore, build-zip.py, deploy.yml, README.md, HISTORY.md
## [2026-12-08] verify+fix | Primer cobro real CoDi $0.01 MXN verificado end-to-end (QR -> pago real -> webhook -> DynamoDB PAID -> polling WP); temporizador desacoplado del polling a 1 s con formato MM:SS en pvc-checkout.js, shortcode y WC gateway
## [2026-12-09] release+wiki | Tested up to 7.2 + .pot + PCP 0 errores + ZIP dist/pressvitals-pay-with-codi-1.0.0.zip enviado a WordPress.org (Pass / Awaiting Review); lecciones ingestadas en wiki y reglas globales de Antigravity IDE
## [2026-12-09] feat+qa | Soporte WooCommerce Checkout Blocks (AbstractPaymentMethodType + pvc-wc-blocks.js) y HPOS; PCP 0 errores; matriz Docker (wp-latest, wp-previous, wp-woo) limpia; ZIP regenerado
## [2026-12-09] wiki | Ingesta modular de WooCommerce 10.3+ en Docker (Coming Soon, producto virtual $0.01 MXN, Blocks/HPOS) en wiki/concepts/docker-qa-woocommerce.md
## [2026-12-09] test+bdd | Suite BDD Gherkin (tests/bdd/features/*.feature + test_bdd_pagos.py) para Sin WooCommerce y Con WooCommerce; 12/12 pruebas pasando (BDD + AWS Lambdas)
## [2026-12-09] verify+fix | Fix estado inicial WooCommerce on-hold -> pending para order-pay; pago real WooCommerce $0.01 MXN verificado end-to-end (Pedido #18 -> processing, order-received)
## [2026-12-09] wiki+ia | Ingesta modular de bdd-testing-suite.md, video-demo-bounty.md y actualización de wordpress-org-submission.md; salud de ai-router/Groq/NIM/Ollama verificada (todos online)
## [2026-12-09] ci+wiki | Diagnóstico de GitHub Actions (#1/#2), creación de .github/workflows/ci.yml, acotación de deploy.yml a release/workflow_dispatch e ingesta modular en wiki/concepts/github-actions-ci-cd.md
## [2026-12-09] video+qa | Video demo 1080p ensamblado en dist/video-demo/pressvitals-pay-with-codi-demo-1080p.mp4 (1:42 min, H.264 + AAC, voiceover es-MX-JorgeNeural) con B-roll HTML/CSS, AWS Console, pago real CoDi $0.01 MXN en WooCommerce (Pedido #20), Shortcode standalone y QA 12/12 passed
## [2026-12-09] audio+qa | Voiceover actualizado a Google Cloud TTS (es-US-Chirp3-HD-Orus, LINEAR16 48 kHz) con guión re-puntuado, capturas reales del Pedido #20 en app bancaria, masterización 2-pass (-14 LUFS, alimiter -1.5 dB) y verificación QA automatizada (cero clipping)
## [2026-12-09] wiki | Ingesta modular del pipeline de video 1080p (video-demo-bounty.md §6), audio Google Cloud TTS + QA (concepts/audio-tts-qa-pipeline.md) y corrección de dicción/encuadre 0:19 DynamoDB
## [2026-12-09] rule | AGENTS.md §4: limpieza obligatoria de contenedores Docker al terminar pruebas
## [2026-12-09] deploy+verify | WP_CALLBACK_URL actualizado a https://dqro.mx/wp-json/pressvitals-codi/v1/webhook en .env y PeyCodiStack (us-east-2) vía CDK deploy; verificado en CreateChargeFn/PeyWebhookFn y endpoint REST en dqro.mx (HTTP 401 sin firma)
## [2026-12-09] submit+wiki | Entrega oficial confirmada en https://pey.build/portal/projects (estado Enviado, WordPress Bounty, product=https://dqro.mx/demo-codi/, demo=https://youtu.be/UHWSXht0o9M) e ingestada en wiki/concepts/pey-build-bounty-submission.md
## [2026-12-09] security+qa | v1.0.1: migración de prefijos pvc_ -> pvcodi_ / PVC_ -> PVCODI_ (con migración automática de opciones), status_token HMAC con expiración + idempotencia y verificación de orden/monto en REST, validación estricta PAID + monto/moneda/referencia en webhook; 18/18 pytest (AWS+BDD), PCP 0 errores, ZIP dist/pressvitals-pay-with-codi-1.0.1.zip generado (sin commit/push)
## [2026-12-09] wiki+release | PHPCS WordPress-Core 8/8 (0 errores/warnings en Docker composer:2), ZIP v1.0.1 (22,434 bytes) subido a WordPress.org, codebase-memory reindexado e ingesta modular en wiki/concepts/wordpress-org-submission.md y wiki/index.md

## [2026-12-16] release+ci | Aprobación oficial WordPress.org (P0TDX425042HGN) y primer despliegue SVN v1.0.1 (run 49860459196, HTTP 200 en wp.org y Plugin Info API); .env.example (SVN), .gitignore (wiki/raw/*.eml), plugin-check en ci.yml y wiki actualizados
## [2026-12-16] ci+docs | HISTORY.md v1.0.1, scripts/bump-version.sh, job PHPCS (WordPress-Core) en ci.yml y trigger push de readme/assets en deploy.yml
## [2026-12-16] verify+wiki | Verificación en vivo en dqro.mx (plugins.php v1.0.0 activa, plugin-install.php ya indexa v1.0.1 en WP.org, demo-codi HTTP 200), whitelist Gmail confirmada e ingesta modular en wiki/concepts/wordpress-org-submission.md, github-actions-ci-cd.md e index.md
## [2026-12-16] upgrade+verify | dqro.mx actualizado in-place a v1.0.1 (migración automática pvc_->pvcodi_, AWS test pvcodi_test=ok, QR CoDi $0.01 MXN generado en vivo en /demo-codi/ sin errores JS) y wiki actualizada

## 2026-12-31 — Iteration 1 & 2 Audit (Local Only)
- **Iter 1:** Audited 8 WordPress/WooCommerce plugin PHP files, preserved 3 pre-existing dirty shell scripts.
- **Iter 2:** Verified `php -l` on PHP `8.3.38` → **8/8 files OK**. No publish/push.

## 2026-12-31 — Passive-Income Validation (Gemini Notebook, Local Only)
- Prompt saved: `wiki/passive-income-validation-prompt.md`
- Actual Notebook response saved: `wiki/passive-income-validation-response.md` (14681 chars, Notebook ID `pressvitals-pay-with-codi-priv`).
- Private Notebook only; no purchases, publishing, pushing, or submissions.

## [2027-01-02] test+wiki | Cobertura unitaria check_status y sincronización de wiki BDD (pvcodi_)
- Agregadas 4 pruebas unitarias offline para `infra-aws/lambdas/check_status/handler.py` en `infra-aws/tests/test_lambdas.py` (401 sin firma, 400 sin `charge_id`, 404 no encontrado, `PENDING` expirado → `EXPIRED`, `PAID` con `paid_at`).
- Actualizados `wiki/concepts/bdd-testing-suite.md` y `wiki/index.md` tras migración v1.0.1 (`pvc_` → `pvcodi_`, `PVCODI_WC_Gateway_Blocks`, matriz no-PAID, conteo 22 tests recolectados: 13 BDD + 9 AWS).
- Preservados los 3 scripts dirty preexistentes fuera de commit.
