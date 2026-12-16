---
title: Envío y publicación en WordPress.org Plugin Directory
tags: [wordpress, wporg, pcp, release, svn]
updated: 2026-12-16
sources: [plugin-wordpress/pressvitals-pay-with-codi/readme.txt, scripts/build-zip.py, .github/workflows/deploy.yml]
confidence: high
---
# Envío a WordPress.org (`pressvitals-pay-with-codi`)

## Checklist pre-envío verificado
- `Tested up to` en `readme.txt` actualizado a la última versión soportada (`7.2`) para pasar `outdated_tested_upto_header` de Plugin Check (PCP).
- `wp plugin check pressvitals-pay-with-codi --format=table` -> `Success: Checks complete. No errors found.` (exit `0`).
- `wp i18n make-pot` ejecutado para mantener `languages/pressvitals-pay-with-codi.pot` sincronizado con los textos JS/PHP.
- `External services` en `readme.txt` enlaza `https://pey.mx/legal/terminos-api` y `https://pey.mx/legal/aviso-de-privacidad` (ambos `HTTP 200`), e `Installation` / `Key Features` enlazan el repo público `https://github.com/merolhack/pressvitals-pay-with-codi` para desplegar `infra-aws/`.
- Paquete generado con `python3 scripts/build-zip.py` en `dist/pressvitals-pay-with-codi-1.0.0.zip` (`16,433` bytes, `17` entradas bajo `pressvitals-pay-with-codi/`, sin `.env`, `.git` ni `Zone.Identifier`).

## Estado del envío inicial (2026-12-09)
- **Formulario:** `https://wordpress.org/plugins/developers/add/` (cuenta `merolhack` / `merolhack@gmail.com`).
- **Slug inicial asignado:** `pressvitals-pay-with-codi`.
- **Automated Plugin Scanning:** `Pass`.
- **Estado:** `Awaiting Review — This plugin has not yet been reviewed.`
- **Actualización subida (2026-12-09):** *"New version of PressVitals Pay with CoDi uploaded for review."* con `dist/pressvitals-pay-with-codi-1.0.0.zip` (`18,293` bytes, hash PCP `8482e7ee4e7ff5c8af5ddeabe3d828e7`), incorporando WooCommerce Checkout Blocks + HPOS, estado inicial `pending` para `order-pay`, temporizador de 1 s y `.pot` regenerado (`0` errores / `0` warnings en PCP).

## Siguientes pasos tras aprobación
1. Configurar secrets `SVN_USERNAME` y `SVN_PASSWORD` en GitHub.
2. Publicar el tag `v1.0.0` para que `.github/workflows/deploy.yml` suba `trunk/`, `tags/1.0.0/` y `.wordpress-org/` (`assets/`) al SVN oficial.

## Revisión WordPress.org y remediación v1.0.1 (2026-12-09)
- **Review ID:** `AUTOPREREVIEW pressvitals-pay-with-codi/merolhack/9Dec26/T1 9Dec26/4.4` (`P0TDX425042HGN`).
- **Hallazgos reportados:**
  1. Prefijos globales cortos (`pvc_` < 4 caracteres).
  2. `GET /status/(?P<id>[a-zA-Z0-9_-]+)` autorizado solo con `check_nonce` (disponible a invitados, permitiendo consultar cualquier `charge_id`).
  3. Webhook con estado distinto de `PAID` marcando `set_transient` y disparando `pressvitals_codi_payment_completed`.
- **Correcciones implementadas en `1.0.1`:**
  - **Prefijos únicos (`pvcodi_` / `PVCODI_`):** migración completa de clases, constantes, opciones, transients, metas WooCommerce y handles JS/CSS; migración automática única en `PVCODI_Admin_Settings::maybe_migrate_options()` y fallback `PVC_SHARED_SECRET`.
  - **Seguridad REST (`PVCODI_REST_API`):** `GET /status/{id}` exige `status_token` HMAC-SHA256 ligado a `charge_id + expires` (con 300 s de gracia) además del nonce REST o `manage_options`, devolviendo solo `{ charge_id, status }`; `POST /create` valida token HMAC con expiración, propiedad/estado/monto de orden WooCommerce e idempotencia (`pvcodi_idem_*`); `POST /webhook` usa `verify_webhook_signature` como `permission_callback` (sin `__return_true`).
  - **Webhook estricto (`PAID`):** solo `PAID` ejecuta `complete()` y `payment_complete()`, validando coincidencia de `amount_mxn`, `currency` y `wp_order_id`. `PENDING`, `FAILED`, `EXPIRED`, `CANCELLED` y estados desconocidos se registran en log y no completan pagos ni revierten órdenes pagadas.
- **Validación QA y subida:**
  - `pytest` (`infra-aws/tests/` + `tests/bdd/test_bdd_pagos.py`): `18/18` passed.
  - Plugin Check (PCP `2.2.0`): `0` errores.
  - PHPCS (`WordPress-Core` vía contenedor efímero `composer:2` + `wp-coding-standards/wpcs 3.4.1`): `8/8` archivos, `0` errores, `0` warnings.
  - Paquete `dist/pressvitals-pay-with-codi-1.0.1.zip` (`22,434` bytes, `19` entradas) subido en `wordpress.org/plugins/developers/add/` (`19-01-42_pressvitals-pay-with-codi-1.0.1.zip`) y respondido sobre el hilo HelpScout `Review in Progress`.
  - Grafo `codebase-memory` (`home-merolhack-fl-pressvitals-pay-with-codi`) actualizado en modo `full` (`586` nodos, `1,109` aristas).

## Aprobación oficial y despliegue SVN v1.0.1 (2026-12-16)
- **Review ID:** `APPROVED pressvitals-pay-with-codi/merolhack/9Dec26/T2 16Dec26/4.4 (P0TDX425042HGN)`.
- **SVN URL:** `https://plugins.svn.wordpress.org/pressvitals-pay-with-codi` (usuario `merolhack`).
- **Política de credenciales SVN y notificaciones:**
  - La contraseña SVN de WordPress.org es independiente de la contraseña web, pero **compartida por cuenta** (`merolhack`) entre todos los repositorios del mismo autor (`pressvitals-pay-with-codi` y `pressvitals-site-auditor`).
  - Respaldada en `.env` (ignorado por Git y `.distignore`) y documentada con placeholder en `.env.example` en ambos repositorios.
  - Whitelist de `plugins@wordpress.org` verificada en Gmail (correos oficiales llegan directo a Inbox).
  - Correos crudos protegidos con `wiki/raw/*.eml` en `.gitignore`.
- **Despliegue automatizado:** GitHub Release `1.0.1` + workflow `Deploy to WordPress.org` (run `49860459196`) -> `trunk/`, `tags/1.0.1/` y `assets/` desplegados (`SVN tags/1.0.1/` y `assets/` -> `HTTP 200 OK`).
- **Verificación post-release y en vivo (`dqro.mx`):**
  - `https://wordpress.org/plugins/pressvitals-pay-with-codi/` -> `HTTP 200 OK`.
  - `api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=pressvitals-pay-with-codi` -> `version: 1.0.1`, `tested: 7.2`, `download_link` activo.
  - `https://dqro.mx/wp-admin/plugin-install.php?s=PressVitals+Pay+with+CoDi&tab=search&type=term`: ya indexado y visible (`1 elemento`, `PressVitals Pay with CoDi 1.0.1`, autor `merolhack`, `Compatible con tu versión de WordPress`).
  - `https://dqro.mx/wp-admin/plugins.php`: actualizado *in-place* a **`Versión 1.0.1`** (`Reemplazar el actual con el subido`), conservando todas las opciones migradas (`pvc_*` -> `pvcodi_*`).
  - `https://dqro.mx/wp-admin/options-general.php?page=pvcodi-settings`: **Probar conexión con AWS** -> `pvcodi_test=ok`.
  - `https://dqro.mx/demo-codi/`: `HTTP 200 OK`, widget renderizado, clic en **Pagar $0.01 MXN con CoDi®** generó QR CoDi® dinámico (`data:image/png;base64,...`) + temporizador `09:54` sin errores en consola JS.
- **Siguientes mejoras (i18n):** aportar traducción `es_MX` en GlotPress (`https://translate.wordpress.org/projects/wp-plugins/pressvitals-pay-with-codi/`).
