---
title: Guión y Estrategia de Video Demo (WordPress Bounty — pey.build)
tags: [bounty, video, demo, pey-build, google-ai-pro, notebooklm, veo]
updated: 2026-12-09
sources: [PLAN.md, README.md]
confidence: high
---
# Video Demo para WordPress Bounty (`pey.build`)

## 1. Higiene previa a grabar
- No mostrar `.env`, llaves AWS ni `wiki/raw/cdk-deployer_accessKeys.csv` en pantalla.
- Orden de pestañas recomendado: (1) GitHub `README.md` con diagrama Mermaid, (2) AWS Console `us-east-2` (`PeyCodiStack` + DynamoDB `PeyCodiTransactions`), (3) `http://localhost:8083/shop/`, (4) `http://localhost:8081/prueba-codi-shortcode/`, (5) `https://wordpress.org/plugins/developers/add/` + terminal limpia.

## 2. Guión estructurado (`2:45 min`)
1. **0:00–0:25 · Gancho:** Presentación de `PressVitals Pay with CoDi` (híbrido: WooCommerce + WordPress Standalone, CoDi® sin comisiones vía Pey + AWS CDK Python).
2. **0:25–0:55 · Arquitectura AWS CDK:** `PeyCodiStack` en `us-east-2` (`0 USD`, sin NAT Gateways), 3 Lambdas Python 3.12 (`stdlib` + `boto3`), API Gateway, DynamoDB con idempotencia, HMAC-SHA256 + Standard Webhooks.
3. **0:55–1:45 · Demo real WooCommerce:** Checkout Blocks (`Pagar con CoDi®`) -> `order-pay` con QR real y contador 1 s -> pago real `$0.01 MXN` -> `Order received` + pedido en `Processing` con folio CoDi®.
4. **1:45–2:10 · Demo real Standalone:** `[pressvitals_codi_pay]` sin WooCommerce, token firmado con `wp_salt` y hook `pressvitals_codi_payment_completed`.
5. **2:10–2:45 · Calidad y cierre:** `pytest` (`12 passed`), `wp plugin check` (`0 errors`) y envío `Awaiting Review` en WordPress.org.

## 3. Qué generar con IA (Google AI Pro + Gemini Notebook) vs Grabación manual

### Con IA (Google AI Pro: Veo 3 / Flow / NotebookLM / Gemini)
- **B-roll visual sin texto pequeño (Veo 3 / Flow):** clips cortos de 5 s para intro, transición abstracta de arquitectura serverless (Lambda -> API Gateway -> DynamoDB) y cierre.
- **Gemini Notebook (NotebookLM):** cargar `README.md`, `PLAN.md` y `wiki/` para generar un *Audio/Video Overview* o tarjetas de apoyo para ensayar el ritmo y extraer visuales conceptuales de arquitectura.
- **Voiceover limpio (opcional):** locución generada/refinada a partir del guión para evitar cortes o ruido de micrófono.

### Grabación manual obligatoria (credibilidad técnica)
- Consola real de AWS (`PeyCodiStack`, Lambdas, ítem `PAID` en DynamoDB).
- Checkout real de WooCommerce Blocks, QR CoDi®, comprobante bancario de `$0.01 MXN` y transición automática a `Order received`.
- Shortcode standalone real en `:8081`.
- Terminal real ejecutando `pytest` (`12 passed`) y `wp plugin check` (`0 errors`), más la pestaña real de WordPress.org.

## 4. Prompts listos para Veo 3 / Google Flow (b-roll 5 s, sin texto ilegible)
- **Intro (5 s):** `Smooth 5-second motion graphics intro on a clean light background: minimal WordPress-style dashboard card sliding into frame beside a glowing green QR payment badge, modern fintech aesthetic, crisp vector motion, no small text.`
- **Transición Serverless (5 s):** `Clean 5-second animated tech visualization: glowing data pulses traveling from a web storefront node through an API gateway to three serverless compute nodes and a database cylinder, deep slate and emerald palette, no text labels.`
- **Cierre (5 s):** `Minimalist 5-second outro animation: a crisp emerald checkmark circle expanding smoothly with subtle geometric ripples on a bright clean canvas, modern SaaS fintech style, no small text.`

## 5. Automatización de captura con MCP (`chrome-devtools` + `ffmpeg-avtool`)
- **Captura por pestaña (`chrome-devtools`):** `screencast_start(pageId, filePath)` y `screencast_stop(pageId)` graban archivos `.mp4` directamente mientras el agente navega y hace clic por escena (evita exponer otras pestañas personales).
- **Edición y ensamblado (`ffmpeg-avtool`):** `concat_videos`, `image_to_video` (ej. comprobante CoDi® del Pedido `#18` o diagramas) y `ffmpeg_raw` permiten unir los clips de pantalla real, b-roll de Veo 3 y pista de voz en un `.mp4` final 1080p.

## 6. Pipeline ejecutado y lecciones aprendidas (Video 1080p verificado)
- **Entregable final:** `dist/video-demo/pressvitals-pay-with-codi-demo-1080p.mp4` (`1920x1080`, `30 fps`, H.264 + AAC `192k` `48 kHz`, `104.20 s`, `5.54 MB`, ignorado bajo `/dist/`).
- **Grabación `chrome-devtools` en WSL:** `screencast_start(pageId)` rechaza rutas `filePath` explícitas cuando el workspace es UNC de WSL; omitir `filePath` graba en `mkdtemp` y permite copiar el `.mp4` al terminar `screencast_stop`.
- **Fallback B-roll cuando Veo 3 devuelve 404:** Usar escenas HTML/CSS/SVG en **`100vw × 100vh`** (no `1920px` fijos, que se recortan en pantallas con escalado DPI 125% de Windows) y tarjetas compactas (`220px`) para evitar recortes laterales como el de `DynamoDB`.
- **Recorte de tiempos muertos y prueba bancaria real:** Detectar el instante exacto de transición `order-pay` → `Order received` con `ffmpeg -vf "select=gt(scene,0.12),showinfo"` y componer lado a lado las capturas reales del comprobante bancario CoDi® (Pedido `#20`, `$0.01 MXN`, Folio `353e2b3ba335897be0c0`) sobre lienzo `#0f172a`.
