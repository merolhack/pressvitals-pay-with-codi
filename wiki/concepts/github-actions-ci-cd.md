---
title: GitHub Actions CI y Despliegue SVN a WordPress.org
tags: [github-actions, ci, cd, svn, wordpress-org, pytest]
updated: 2026-12-09
sources: [.github/workflows/ci.yml, .github/workflows/deploy.yml]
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
- **`.github/workflows/ci.yml` (`CI`):** corre en cada `push` a `main` y `pull_request`:
  - `aws-tests`: Python 3.12 + `pytest boto3` -> `pytest infra-aws/tests/ -v`.
  - `plugin-lint-and-zip`: verifica ausencia de `*:Zone.Identifier`, `php -l` (PHP 8.2), `node --check` (Node 20) y `python3 scripts/build-zip.py`.
- **`.github/workflows/deploy.yml` (`Deploy to WordPress.org`):** corre únicamente en `release` (`published`) o `workflow_dispatch` manual una vez aprobado el slug y configurados `SVN_USERNAME` y `SVN_PASSWORD` en GitHub Secrets.
