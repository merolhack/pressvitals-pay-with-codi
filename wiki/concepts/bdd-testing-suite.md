---
title: Suite de Pruebas BDD (Sin WooCommerce y Con WooCommerce)
tags: [bdd, gherkin, pytest, woocommerce, standalone, qa]
updated: 2027-01-02
sources: [tests/bdd/features/pago_sin_woocommerce.feature, tests/bdd/features/pago_con_woocommerce.feature, tests/bdd/test_bdd_pagos.py, infra-aws/tests/test_lambdas.py]
confidence: high
---
# Suite de Pruebas BDD (`tests/bdd/`)

## 1. Cobertura Gherkin (`# language: es`)
- `tests/bdd/features/pago_sin_woocommerce.feature` (contra `http://localhost:8081` / `docker-wp-latest-1`):
  1. Renderizado del shortcode `[pressvitals_codi_pay]` (`.pvcodi-box`, `data-token`, `data-expires`, botón `Pagar con CoDi®`, `"Tiempo restante: "`, sin WooCommerce).
  2. Seguridad REST: `POST /wp-json/pressvitals-codi/v1/create` sin nonce (`401`) y monto manipulado (`403`); `GET /wp-json/pressvitals-codi/v1/status/{id}` sin nonce (`401`), sin `status_token` (`403`) y con `status_token` de otro `charge_id` (`403`).
  3. Webhook HMAC (`401` firma inválida, `200 {"ok":true}` con `WP_SHARED_SECRET`, transient `pvcodi_done_<md5>` e idempotencia).
- `tests/bdd/features/pago_con_woocommerce.feature` (contra `http://localhost:8083` / `docker-wp-woo-1`):
  1. Tienda activa sin *Coming Soon*, producto `Prueba CoDi WooCommerce`, pasarela `pvcodi` (`woocommerce_pvcodi_settings`) habilitada y `PVCODI_WC_Gateway_Blocks` cargado.
  2. Pedido en estado `pending` renderizando `order-pay/<id>/` sin *"cannot be paid for"*, con `data-charge-id`, `data-status-token`, `data-expires-at` y `"Tiempo restante: "`; validación de `status_token` en `/status/{id}` y rechazo `403` en `/create` sin `order_key` ni sesión.
  3. Liquidación automática e idempotente vía webhook HMAC (`is_paid() === true`, `transaction_id === charge_id`, exactamente 1 nota `CoDi® confirmado. Charge: ...`), replay tardío `EXPIRED` que no revierte orden pagada, matriz de estados no pagados (`PENDING`, `FAILED`, `EXPIRED`, `CANCELLED`, `UNKNOWN_STATE`) y rechazo por monto o referencia (`wp_order_id`) distintos.
- `test_bdd_docker_debug_logs_clean`: verifica `debug.log` limpio en `docker-wp-latest-1` y `docker-wp-woo-1`.

## 2. Ejecución y Lecciones Aprendidas
- Comando único (BDD + Lambdas AWS):
  ```bash
  infra-aws/.venv/bin/pytest tests/bdd/ infra-aws/tests/ -v
  ```
  Conteo recolectado actual (`2027-01-02`): **`22` tests** (`13` BDD en `tests/bdd/test_bdd_pagos.py` + `9` unitarias AWS en `infra-aws/tests/test_lambdas.py`, incluyendo cobertura de `check_status`).
  Nota: los `12` tests BDD contra WordPress requieren la matriz Docker activa (`docker-wp-latest-1` / `docker-wp-woo-1`); `test_bdd_feature_files_well_formed` y las `9` unitarias AWS corren en local sin Docker.
- **Precedencia `.env` vs `os.environ`:** `_load_env_secret()` debe leer primero `.env` del repositorio porque el entorno de WSL puede arrastrar un `WP_SHARED_SECRET` previo de otra sesión.
- **Bug real detectado en navegador (Pedido #13 -> #18):** `WC_Gateway_PVC_CoDi::process_payment()` dejaba el pedido en `on-hold` y WooCommerce bloqueaba `/checkout/order-pay/` con *"cannot be paid for"*. Al cambiar a `pending`, el Pedido `#18` (`0.01 MXN`) completó el ciclo real hasta `processing` + `order-received/18/` (`transaction_id: 7d62a6206dd1435ca982d836e2bde6ff`).
