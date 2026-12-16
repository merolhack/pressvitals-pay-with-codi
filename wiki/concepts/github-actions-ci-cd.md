---
title: GitHub Actions CI y Despliegue SVN a WordPress.org
tags: [github-actions, ci, cd, svn, wordpress-org, pytest]
updated: 2026-12-16
sources: [.github/workflows/ci.yml, .github/workflows/deploy.yml, scripts/bump-version.sh]
confidence: high
---
# GitHub Actions CI y Deploy SVN

## 1. Causa raíz de los fallos `#1` y `#2` en `Deploy to WordPress.org`
- El workflow original `.github/workflows/deploy.yml` incluía un disparador `on: push` cuando cambiaba `readme.txt` o `.wordpress-org/**`.
- En cada push ejecutaba el job `Update readme & assets` (`10up/action-wordpress-plugin-asset-update@stable`), pero:
  1. El plugin sigue en `Awaiting Review` en WordPress.org, por lo que el repositorio SVN `https://plugins.svn.wordpress.org/pressvitals-pay-with-codi` aún no existe.
  2. Los secrets `SVN_USERNAME` y `SVN_PASSWORD` aún no están configurados en GitHub.
- Resultado: los runs `#1` (`a9343b6`) y `#2` (`009b267`) fallaron en el paso `WordPress Plugin Asset Update`.

## 2. Separación CI vs CD
- **`.github/workflows/ci.yml` (`CI`):** corre en cada `push` a `main` y `pull_request` con **4 jobs** (verificado en verde en run `49864167635`):
  - `aws-tests`: Python 3.12 + `pytest boto3` -> `pytest infra-aws/tests/ -v`.
  - `plugin-lint-and-zip`: verifica ausencia de `*:Zone.Identifier`, `php -l` (PHP 8.2), `node --check` (Node 20) y `python3 scripts/build-zip.py`.
  - `plugin-check`: `wordpress/plugin-check-action@v1` sobre `plugin-wordpress/pressvitals-pay-with-codi`.
  - `phpcs`: `wp-coding-standards/wpcs:^3.0` con `phpcs.xml` (`WordPress-Core` + `WordPress.WP.I18n`), usando block scalar `|` en `run:` para evitar errores de sintaxis YAML con comillas.
- **`.github/workflows/deploy.yml` (`Deploy to WordPress.org`):**
  - `release: published`: ejecuta `10up/action-wordpress-plugin-deploy@stable` subiendo `/trunk`, `/tags/<version>` y `/assets` (`.wordpress-org/`).
  - `push` a `main` en `.wordpress-org/**` o `plugin-wordpress/pressvitals-pay-with-codi/readme.txt` (y `workflow_dispatch`): actualiza assets/readme sin crear nueva versión.
- **`scripts/bump-version.sh <X.Y.Z>`:** sincroniza `Version:`, `PVCODI_VERSION` y `Stable tag:` antes de crear cada release.

## 3. Lección crítica: PowerShell 5.1 + `stdin` en `gh secret set`
- **Incidente:** al ejecutar `'<valor>' | gh secret set SVN_PASSWORD` en Windows PowerShell 5.1, el pipeline agrega `\r\n` al `stdin`. En runners Linux (`ubuntu-latest`), el carácter `\r` residual corrompe el secreto y provoca `svn: E215004: Authentication failed` incluso con la contraseña correcta.
- **Regla permanente (guardada en `C:\Users\lenin\.gemini\GEMINI.md`):** prohibido pasar secretos por pipeline de texto en PowerShell 5.1; enviar siempre bytes ASCII exactos sin salto de línea mediante Python `subprocess.run(['gh', 'secret', 'set', ...], input=val.strip().encode('ascii'))` leyendo desde `.env` sin imprimir el valor.
