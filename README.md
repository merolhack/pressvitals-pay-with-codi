# PressVitals Pay with CoDi (`pressvitals-pay-with-codi`)

**Pasarela de pagos CoDi® sin comisiones por transacción para WordPress y WooCommerce, impulsada por el API de Pey (`pey.mx`) y una arquitectura Serverless en AWS.**

Desarrollado bajo la suite **PressVitals** para el **Hackatón México 2026 (WordPress Bounty)** y diseñado para operar en producción en portales mexicanos de alto rendimiento como `dqro.mx` y `freelancemexico.com.mx`.

---

## Arquitectura Híbrida (WordPress Core + WooCommerce)

A diferencia de las pasarelas tradicionales que obligan a instalar WooCommerce (sobrecargando servidores compartidos), **PressVitals Pay with CoDi** opera bajo un enfoque híbrido desacoplado:

1. **Modo Standalone (Cualquier instalación de WordPress):**
   * Renderiza botones de cobro y modales con código QR CoDi® dinámico mediante el shortcode `[pressvitals_codi_pay amount="99.00" concept="Plan Pro" reference="order_123"]` o bloque nativo.
   * Expone el hook de acción `do_action( 'pressvitals_codi_payment_completed', $payment_data )` para activar suscripciones, membresías o descargas en plugins propios (como `dqro.mx` o `fm-core-engine`) sin dependencias externas.
2. **Modo WooCommerce (`WC_Payment_Gateway`):**
   * Detecta automáticamente si `class_exists( 'WooCommerce' )` está activo y registra **"Pagar con CoDi® (Pey)"** en *WooCommerce → Ajustes → Pagos*.
   * Actualiza el estado del pedido (`pending` → `processing` / `completed`) en tiempo real al recibir la confirmación del webhook.
3. **Backend Serverless en AWS (100% Capa Gratuita / Always Free):**
   * **AWS CDK (Python):** Infraestructura como código reproducible con un solo comando (`cdk deploy`).
   * **AWS Lambda (Python 3.12 stdlib) + Amazon API Gateway:** Orquestación de cobros contra `https://api.pey.mx` y validación criptográfica de *Standard Webhooks* (`HMAC-SHA256`).
   * **Amazon DynamoDB:** Persistencia de órdenes, estados de transacción e idempotencia de webhooks.

---

## Estructura del Repositorio

```text
pressvitals-pay-with-codi/
├── AGENTS.md                       # Reglas estrictas para agentes IA (Aider, Ollama, NIM, Groq)
├── PLAN.md                         # Hoja de ruta técnica y estrategia de ingesta de conocimiento
├── README.md                       # Documentación principal del proyecto
├── wiki/                           # LLM Wiki (Karpathy pattern) + okf.md
│   ├── raw/                        # Fuentes crudas: docs.pey.mx, skills y referencias GitHub
│   ├── index.md                    # Catálogo estructurado de conocimiento
│   └── log.md                      # Bitácora cronológica de decisiones y hallazgos
├── infra-aws/                      # Proyecto AWS CDK en Python
│   ├── app.py                      # Punto de entrada CDK
│   ├── cdk.json
│   ├── requirements.txt
│   ├── stacks/
│   │   └── pey_codi_stack.py       # API Gateway + Lambdas Python + Tabla DynamoDB
│   └── lambdas/
│       ├── create_charge/          # POST /charges -> Llama a api.pey.mx
│       ├── pey_webhook/            # POST /webhooks/pey -> Verifica firma y notifica a WP
│       └── check_status/           # GET /charges/{id} -> Consulta estado en DynamoDB
├── plugin-wordpress/               # Plugin oficial WordPress (Estándares WP.org / PCP)
│   └── pressvitals-pay-with-codi/
│       ├── pressvitals-pay-with-codi.php
│       ├── readme.txt
│       ├── uninstall.php
│       ├── includes/
│       │   ├── class-pvc-aws-client.php
│       │   ├── class-pvc-rest-api.php
│       │   ├── class-pvc-shortcode.php
│       │   ├── class-pvc-admin-settings.php
│       │   └── class-wc-gateway-pvc-codi.php
│       └── assets/
│           ├── js/pvc-checkout.js
│           └── css/pvc-checkout.css
└── docker/                         # Entorno multi-versión WordPress + WooCommerce para QA
    ├── docker-compose.yml
    └── scripts/
        └── run-matrix-tests.sh
```

---

## Despliegue Rápido

### 1. Backend en AWS (CDK Python)
```bash
cd infra-aws
python3 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
export PEY_API_KEY="tu_llave_live_pey"
export PEY_WEBHOOK_SECRET="whsec_tu_secreto"
export WP_SHARED_SECRET="secreto_entre_aws_y_wp"
cdk bootstrap
cdk deploy
```

### 2. Entorno de Pruebas Multi-WordPress (Docker)
```bash
cd docker
docker compose up -d
# Levanta WordPress 6.7 (Última estable), WordPress 6.6 (Estable previa) y WordPress + WooCommerce
```

---

## Licencia y Autoría

Desarrollado por **PressVitals** (`merolhack`). Código abierto bajo licencia **GPLv2 or later** compatible con el directorio oficial de `wordpress.org/plugins`.