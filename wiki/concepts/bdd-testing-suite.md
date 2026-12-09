---
title: Suite de Pruebas BDD (Sin WooCommerce y Con WooCommerce)
tags: [bdd, gherkin, pytest, woocommerce, standalone, qa]
updated: 2026-12-09
sources: [tests/bdd/features/pago_sin_woocommerce.feature, tests/bdd/features/pago_con_woocommerce.feature, tests/bdd/test_bdd_pagos.py]
confidence: high
---
# Suite de Pruebas BDD (`tests/bdd/`)

## 1. Cobertura Gherkin (`# language: es`)
- `tests/bdd/features/pago_sin_woocommerce.feature` (contra `http://localhost:8081` / `docker-wp-latest-1`):
  1. Renderizado del shortcode `[pressvitals_codi_pay]` (`.pvc-box`, `data-token`, botón `Pagar con CoDi®`, `"Tiempo restante: "`, sin WooCommerce).
  2. Rechazo HTTP `403` al manipular el monto frente a `data-token` en `POST /wp-json/pressvitals-codi/v1/create`.
  3. Webhook HMAC (`401` firma inválida, `200 {"ok":true}` con `WP_SHARED_SECRET`, transient `pvc_done_<md5>` e idempotencia).
- `tests/bdd/features/pago_con_woocommerce.feature` (contra `http://localhost:8083` / `docker-wp-woo-1`):
  1. Tienda activa sin *Coming Soon*, producto `Prueba CoDi WooCommerce`, `pvc_codi` habilitada y `WC_Gateway_PVC_CoDi_Blocks` cargado.
  2. Pedido en estado `pending` renderizando `order-pay/<id>/` sin *"cannot be paid for"*, con `data-charge-id`, `data-expires-at` y `"Tiempo restante: "`.
  3. Liquidación automática e idempotente vía webhook HMAC (`is_paid() === true`, `transaction_id === charge_id`, exactamente 1 nota `CoDi® confirmado. Charge: ...`).

## 2. Ejecución y Lecciones Aprendidas
- Comando único (BDD + Lambdas AWS):
  ```bash
  infra-aws/.venv/bin/pytest tests/bdd/ infra-aws/tests/ -v
  ```
  Resultado verificado: **`12 passed`** (`7` BDD + `5` unitarias AWS).
- **Precedencia `.env` vs `os.environ`:** `_load_env_secret()` debe leer primero `.env` del repositorio porque el entorno de WSL puede arrastrar un `WP_SHARED_SECRET` previo de otra sesión.
- **Bug real detectado en navegador (Pedido #13 -> #18):** `WC_Gateway_PVC_CoDi::process_payment()` dejaba el pedido en `on-hold` y WooCommerce bloqueaba `/checkout/order-pay/` con *"cannot be paid for"*. Al cambiar a `pending`, el Pedido `#18` (`0.01 MXN`) completó el ciclo real hasta `processing` + `order-received/18/` (`transaction_id: 7d62a6206dd1435ca982d836e2bde6ff`).
