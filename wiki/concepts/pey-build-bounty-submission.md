---
title: Entrega Oficial en pey.build (WordPress Bounty — Hackatón México 2026)
tags: [bounty, pey-build, submission, dqro, youtube, wordpress]
updated: 2026-12-09
sources: [https://pey.build/portal/projects, https://pey.build/faq, https://pey.build/prizes]
confidence: high
---
# Entrega Oficial en `pey.build` (`WordPress Bounty`)

## 1. Estado de la Postulación
- **Portal:** `https://pey.build/portal/projects`
- **Proyecto:** `PressVitals Pay with CoDi` (Equipo: `Personal`)
- **Estado confirmado:** **`Enviado`** (editable / reenviable hasta el **15 de diciembre de 2026 a las 23:59 h CDMX**)
- **Anuncio de ganadores:** **19 de diciembre de 2026**
- **Premio objetivo:** **WordPress Bounty** (`$60,000 MXN` en efectivo + `12 meses` del plan MAX; declarar explícitamente el Bounty en instrucciones/comentarios es obligatorio según FAQ).

## 2. Entregables Oficiales Verificados
- **`product`:** `https://dqro.mx/demo-codi/`
  - Plugin `pressvitals-pay-with-codi-1.0.0.zip` desplegado en producción sobre `dqro.mx` con shortcode `[pressvitals_codi_pay amount="0.01" concept="Demo CoDi Hackatón Pey" reference="demo-dqro" label="Pagar $0.01 MXN con CoDi®"]`.
  - Oculta de buscadores y sitemaps (`X-Robots-Tag: noindex, nofollow`, `<meta name="robots" content="noindex, nofollow, noarchive">`, excluida de `wp-sitemap.xml` y `Disallow: /demo-codi/` en `robots.txt`).
  - `WP_CALLBACK_URL` en `PeyCodiStack` (`us-east-2`, Lambdas `CreateChargeFn` y `PeyWebhookFn`) apuntando a `https://dqro.mx/wp-json/pressvitals-codi/v1/webhook`.
- **`demo`:** `https://youtu.be/UHWSXht0o9M` (canal **MACH Playbook**, video `1080p` con Google Cloud TTS `es-US-Chirp3-HD-Orus` masterizado a `-14.7 LUFS` y thumbnail dedicado `1280×720`).
- **Repositorio público:** `https://github.com/merolhack/pressvitals-pay-with-codi` (GPLv2+, AWS CDK Python + Plugin WordPress/WooCommerce).

## 3. Reglas Clave Confirmadas en `pey.build/faq`
- **Demo pública:** accesible sin invitación (sin login requerido en `https://dqro.mx/demo-codi/`).
- **Uso de IA:** permitido sin obligación de declararlo.
- **Propiedad intelectual del Bounty:** participar en un Bounty no excluye de los premios generales, pero ganar un Bounty implica ceder al patrocinador los derechos patrimoniales del desarrollo específico realizado para resolver ese reto.
