---
title: Envío y publicación en WordPress.org Plugin Directory
tags: [wordpress, wporg, pcp, release, svn]
updated: 2026-12-09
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
