# PLAN.md — Plan de Ejecución e Ingesta de Conocimiento

**Proyecto:** PressVitals Pay with CoDi (`pressvitals-pay-with-codi`)
**Objetivo:** Ganar el **WordPress Bounty ($60,000 MXN + 12 meses Plan MAX)** del Hackatón México 2026 (`pey.build`) y desplegar la pasarela CoDi® sin comisiones en `dqro.mx` y `freelancemexico.com.mx`.
**Fecha límite de entrega:** 12 de diciembre de 2026.

---

## Fase 0: Extracción de Inteligencia Previa (No empezar de cero)

De la auditoría de 49 repositorios en GitHub (`auditoria_pey_github.md`), se identificaron implementaciones probadas que resuelven los puntos críticos de `api.pey.mx`. Antes de programar, ejecuta este script en WSL (`~/projects/pressvitals-pay-with-codi`) para poblar `wiki/raw/` sin depender de `jq`:

```bash
mkdir -p ~/projects/pressvitals-pay-with-codi/wiki/{raw,apis,concepts}
cd ~/projects/pressvitals-pay-with-codi/wiki/raw

# 1. Documentación oficial optimizada para LLMs de Pey
curl -sSL "https://docs.pey.mx/llms.txt" -o pey_llms.txt
curl -sSL "https://docs.pey.mx/openapi.json" -o pey_openapi.json

# 2. Skill oficial/comunitario para agentes IA (danterobles/pey-skill-codi)
curl -sSL "https://raw.githubusercontent.com/danterobles/pey-skill-codi/main/README.md" -o ref_pey_skill_codi.md

# 3. Adaptador Python stdlib para AWS Lambda (CR-Sergio/tratoseguro-codi)
curl -sSL "https://raw.githubusercontent.com/CR-Sergio/tratoseguro-codi/main/backend/trato/adapters/pey_http.py" -o ref_pey_http_lambda.py

# 4. Lecciones reales de producción vs sandbox 403 (feraranas/pey-hackathon)
curl -sSL "https://raw.githubusercontent.com/feraranas/pey-hackathon/main/docs/ensayo-real.md" -o ref_ensayo_real.md

# 5. Verificación criptográfica Standard Webhooks (CristobalMe/puente)
curl -sSL "https://raw.githubusercontent.com/CristobalMe/puente/main/backend/src/routes/webhooks.ts" -o ref_standard_webhooks.ts
```

### Síntesis de conocimiento clave ya extraído de esos repositorios:
1. **Endpoints confirmados de `https://api.pey.mx`:**
   * `POST /bank-account`: Registro de cuenta CLABE receptora de fondos.
   * `POST /codi/qr`: Generación de código QR CoDi® dinámico (devuelve payload/imagen QR y `charge_id`).
   * `POST /codi/pn`: Solicitud de cobro CoDi® por notificación *push* al teléfono del cliente (10 dígitos).
   * `GET /codi/{id}` (o consulta de estado): Verificación de estatus de liquidación.
2. **Trampas evitadas gracias a `ensayo-real.md` y `pey_http.py`:**
   * **No perder tiempo con el sandbox `api.dev.pey.mx`** si devuelve `403`; probar directo en `https://api.pey.mx` con cobros reales de `$0.01 MXN`.
   * **No usar `requests` ni `httpx` en Lambda** si no es necesario: `urllib.request` de Python 3.12 elimina la necesidad de empaquetar *Lambda Layers* pesadas y hace el `cdk deploy` instantáneo.
   * **Validación de firma *Standard Webhooks*:** El secreto empieza con `whsec_`. Se decodifica la parte posterior a `whsec_` en Base64 y se calcula `HMAC-SHA256` sobre `${webhook-id}.${webhook-timestamp}.${raw_body}`.

---

## Fase 1: Configuración del Entorno Local y LLM Wiki (Día 1)

1. Inicializar repositorio Git en `~/projects/pressvitals-pay-with-codi` (sistema de archivos ext4 de WSL).
2. Ejecutar la **Fase 0** para descargar los 6 archivos en `wiki/raw/`.
3. Pedir a **Aider + Ollama / Groq** que compile `wiki/apis/pey-codi-contract.md` (formato `okf.md`) y `wiki/index.md` a partir de `wiki/raw/`.
4. Verificar credenciales de AWS CLI (`aws sts get-caller-identity`) y crear alerta de presupuesto en **$1.00 USD** en AWS Budgets.

---

## Fase 2: Backend Serverless en AWS CDK con Python (Días 2 y 3)

Construir `infra-aws/` cumpliendo al 100% los requisitos técnicos del Bounty:

1. **Tabla DynamoDB (`PeyCodiTransactions`):**
   * Partition Key: `charge_id` (String).
   * GSI (`OrderIndex`): `wp_site_id` + `wp_order_id`.
   * Atributos: `amount_mxn`, `concept`, `status` (`PENDING`, `PAID`, `EXPIRED`, `FAILED`), `qr_data`, `wp_callback_url`, `created_at`, `paid_at`.
2. **Lambdas en Python 3.12 (`stdlib` + `boto3`):**
   * **`create_charge` (`POST /v1/charges`):**
     * Valida cabecera `X-PressVitals-Signature` enviada desde WordPress.
     * Llama a `https://api.pey.mx/codi/qr` (o `/codi/pn` si el usuario ingresa teléfono).
     * Guarda el registro inicial en DynamoDB y retorna `charge_id` y datos del QR a WordPress.
   * **`pey_webhook` (`POST /v1/webhooks/pey`):**
     * Verifica firma *Standard Webhooks* (`HMAC-SHA256`) con `PEY_WEBHOOK_SECRET`.
     * Garantiza idempotencia en DynamoDB (`ConditionExpression: attribute_not_exists(paid_at)`).
     * Envía POST firmado al webhook de WordPress (`/wp-json/pressvitals-codi/v1/webhook`) para completar la orden/suscripción.
   * **`check_status` (`GET /v1/charges/{charge_id}`):**
     * Permite al frontend de WordPress consultar el estado en tiempo real mediante *polling* ligero cada 3 segundos mientras el usuario escanea el QR.
3. **Despliegue y prueba unitaria (`pytest` + `cdk deploy`):**
   * Probar creación de cobro real por `$0.01 MXN` desde terminal con `curl` y confirmar recepción del webhook desde Pey.

---

## Fase 3: Plugin Híbrido de WordPress (`plugin-wordpress/`) (Días 4 y 5)

Construir `pressvitals-pay-with-codi` siguiendo los estándares de calidad de `pressvitals-site-auditor`:

1. **Núcleo compartido (`includes/`):**
   * `class-pvc-admin-settings.php`: Página de ajustes en *Ajustes → PressVitals CoDi* (URL de API Gateway AWS, Secret Key compartida, modo QR o Push Celular, botón "Probar conexión con AWS").
   * `class-pvc-aws-client.php`: Cliente HTTP seguro usando `wp_remote_post` y `wp_remote_get`.
   * `class-pvc-rest-api.php`:
     * `POST /wp-json/pressvitals-codi/v1/create`: Crea cobro desde el frontend con verificación de `wp_rest` nonce.
     * `GET /wp-json/pressvitals-codi/v1/status/(?P<id>[a-zA-Z0-9_-]+)`: Proxy seguro para consultar estado.
     * `POST /wp-json/pressvitals-codi/v1/webhook`: Recibe notificación de AWS Lambda, valida firma HMAC y dispara `do_action( 'pressvitals_codi_payment_completed', $payload )`.
2. **Capa 1 — Modo Standalone (Shortcode + Bloque):**
   * `[pressvitals_codi_pay amount="99.00" concept="Mini-Sitio Pro" reference="sub_001"]`
   * Interfaz limpia (`pvc-checkout.js` + `pvc-checkout.css`) que renderiza el QR CoDi® en canvas/SVG, muestra temporizador, instrucciones para app bancaria en México y confirmación visual animada al acreditarse el pago.
3. **Capa 2 — Integración WooCommerce (`class-wc-gateway-pvc-codi.php`):**
   * Cargada condicionalmente si `class_exists( 'WooCommerce' )`.
   * Soporta checkout clásico y bloques de WooCommerce, marca `$order->payment_complete( $charge_id )` y añade nota privada con el folio de rastreo CoDi®/Banxico.

---

## Fase 4: Pruebas en Docker Multi-Versión y Despliegue Real (Días 6 y 7)

1. **Matriz de contenedores Docker (`docker/docker-compose.yml`):**
   * Ejecutar batería de pruebas en **WordPress 6.7 (Standalone)**, **WordPress 6.6 (Standalone)** y **WordPress 6.7 + WooCommerce**.
   * Verificar `debug.log` vacío (0 errores/warnings) y pasar auditoría de **Plugin Check (PCP)**.
2. **Integración real en tus portales:**
   * Instalar el plugin en entorno de pruebas/producción de **`dqro.mx`** (conectado al hook `pressvitals_codi_payment_completed` para activar el *Mini-Sitio Web Pro* de `$99 MXN`) y en **`freelancemexico.com.mx`**.

---

## Fase 5: Entrega Oficial en `pey.build` (Día 8 — Antes del 12 de diciembre)

1. Grabar video demostración de 2 a 3 minutos mostrando:
   * Arquitectura en AWS Console (CDK Stack, Lambdas en Python, API Gateway y registro en DynamoDB).
   * Compra real en **WooCommerce** escaneando el QR CoDi® con app bancaria mexicana y confirmación automática del pedido.
   * Activación de suscripción en **WordPress Standalone** (`dqro.mx` / `freelancemexico.com.mx`) sin WooCommerce mediante shortcode y hook.
2. Publicar repositorio limpio en GitHub (`merolhack/pressvitals-pay-with-codi`) con `README.md`, `AGENTS.md`, `PLAN.md` y `wiki/` incluidos.
3. Subir proyecto y enlaces en el portal oficial de [pey.build](https://pey.build/).