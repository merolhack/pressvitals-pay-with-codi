# PressVitals Pay with CoDi (`pressvitals-pay-with-codi`)

**Pasarela de pagos CoDi® sin comisiones por transacción para WordPress y WooCommerce, impulsada por el API de Pey (`pey.mx`) y una arquitectura Serverless en AWS (`us-east-2`).**

Desarrollado bajo la suite **PressVitals** para el **Hackatón México 2026 (WordPress Bounty)** y diseñado para operar en producción en portales mexicanos como `dqro.mx` y `freelancemexico.com.mx`.

---

## Arquitectura Serverless en `us-east-2`

```mermaid
flowchart LR
    WP["WordPress Plugin<br/>(Shortcode / WooCommerce)"] -- "POST /v1/charges<br/>GET /v1/charges/{id}<br/>HMAC-SHA256" --> APIGW["Amazon API Gateway<br/>(us-east-2 /prod)"]
    APIGW --> L_CREATE["Lambda create_charge<br/>(Python 3.12 stdlib)"]
    APIGW --> L_STATUS["Lambda check_status<br/>(Python 3.12 stdlib)"]
    APIGW --> L_WEBHOOK["Lambda pey_webhook<br/>(Standard Webhooks)"]
    L_CREATE -- "POST /codi/qr | /codi/pn<br/>Bearer PEY_API_KEY" --> PEY["API Pey (api.pey.mx)<br/>Banxico CoDi®"]
    PEY -- "POST /v1/webhooks/pey<br/>whsec_ HMAC-SHA256" --> APIGW
    L_CREATE <--> DDB[("Amazon DynamoDB<br/>PeyCodiTransactions<br/>(PeyRefIndex + OrderIndex)")]
    L_STATUS <--> DDB
    L_WEBHOOK <--> DDB
    L_WEBHOOK -- "POST /wp-json/pressvitals-codi/v1/webhook<br/>HMAC-SHA256" --> WP
```

### Arquitectura Híbrida (WordPress Core + WooCommerce)

1. **Modo Standalone (cualquier WordPress):**
   - Shortcode `[pressvitals_codi_pay amount="99.00" concept="Plan Pro" reference="order_123"]`.
   - Expone el hook `do_action( 'pressvitals_codi_payment_completed', $payload )` para activar suscripciones, membresías o descargas sin dependencias de WooCommerce.
2. **Modo WooCommerce (`WC_Payment_Gateway`):**
   - Detecta automáticamente `class_exists( 'WooCommerce' )` y registra **Pagar con CoDi® (Pey)** (`WC_Gateway_PVC_CoDi`) en *WooCommerce → Ajustes → Pagos*.
   - Marca el pedido como pagado (`$order->payment_complete( $charge_id )`) y registra una nota privada con el folio CoDi®.
3. **Backend Serverless AWS (Capa Gratuita / Always Free):**
   - **AWS CDK (Python)** sin VPC ni NAT Gateway (`billing_mode=PAY_PER_REQUEST`, logs con retención de 7 días).
   - **3 Lambdas Python 3.12** con solo `stdlib` y `boto3`.

---

## Instalación Rápida

### 1. Backend en AWS (`infra-aws/`)

```bash
cp .env.example .env
# Completa PEY_API_KEY, PEY_WEBHOOK_SECRET, WP_SHARED_SECRET y credenciales AWS en .env
set -a; source .env; set +a

cd infra-aws
python3 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
npx aws-cdk bootstrap
npx aws-cdk deploy --require-approval never
```

### 2. Plugin en WordPress (`plugin-wordpress/pressvitals-pay-with-codi/`)

1. Instala el paquete limpio generado con `python3 scripts/build-zip.py` (`dist/pressvitals-pay-with-codi-1.0.0.zip`) o monta la carpeta en `wp-content/plugins/`.
2. Activa **PressVitals Pay with CoDi**.
3. En **Ajustes → PressVitals CoDi**, configura la **URL de API Gateway** y la **Secret Key compartida** (o define `PVC_SHARED_SECRET` en `wp-config.php`), elige modo **QR CoDi®** o **Push al celular** y pulsa **Probar conexión con AWS**.

### 3. Shortcode y WooCommerce

- **Shortcode Standalone:**
  ```text
  [pressvitals_codi_pay amount="99.00" concept="Mini-Sitio Pro" reference="sub_001"]
  ```
- **Hook de confirmación:**
  ```php
  add_action( 'pressvitals_codi_payment_completed', function ( array $payload ) {
      // $payload['charge_id'], $payload['status'], $payload['amount_mxn'], $payload['wp_order_id']
  } );
  ```
- **WooCommerce:** Activa **Pagar con CoDi® (Pey)** en *WooCommerce → Ajustes → Pagos*.

---

## Seguridad

- **Cero credenciales en el repositorio:** Todas las llaves (`PEY_API_KEY`, `PEY_WEBHOOK_SECRET`, `WP_SHARED_SECRET`, credenciales AWS) viven exclusivamente en `.env` (ignorado por Git).
- **Autenticación AWS ↔ WordPress:** Cada petición entre WordPress y API Gateway se firma con HMAC-SHA256 (`X-PressVitals-Timestamp` + `X-PressVitals-Signature`) y ventana anti-replay de 300 segundos.
- **Integridad del Shortcode:** El monto, concepto y referencia se firman en servidor con `wp_salt( 'auth' )` para impedir alteraciones en el navegador.
- **Standard Webhooks + Idempotencia:** `pey_webhook` valida la firma `whsec_` sobre el *raw body* exacto y actualiza DynamoDB con `ConditionExpression: attribute_not_exists(paid_at)`. En WordPress, `PVC_REST_API::complete()` usa un transient de 24 h para disparar `pressvitals_codi_payment_completed` una sola vez.
- **Estándares WordPress.org:** Cumple `WordPress-Core` (PHPCS 0 errores / 0 advertencias), Plugin Check (PCP) y sanitización/escape estricto en todas las entradas y salidas.

---

## Empaquetado y Publicación en WordPress.org (SVN)

- **Generar ZIP distribuible limpio:**
  ```bash
  python3 scripts/build-zip.py
  # Genera dist/pressvitals-pay-with-codi-1.0.0.zip respetando .distignore
  ```
- **Despliegue automático a SVN:** El workflow [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) usa `10up/action-wordpress-plugin-deploy@stable` al publicar un GitHub Release (`SVN_USERNAME`, `SVN_PASSWORD`), sincronizando `/trunk/`, `/tags/<version>/` y `/assets/` desde `.wordpress-org/`.

---

## Entorno de QA Multi-Versión (Docker)

```bash
cd docker
docker compose --env-file ../.env up -d
bash scripts/run-matrix-tests.sh
```

Valida WordPress 6.7 (PHP 8.2), WordPress 6.6 (PHP 8.1) y WordPress 6.7 + WooCommerce 10.3.0 con `WP_DEBUG_LOG` activo.

---

## Licencia y Autoría

Desarrollado por **PressVitals** (`merolhack`). Código abierto bajo licencia **GPLv2 or later**.
