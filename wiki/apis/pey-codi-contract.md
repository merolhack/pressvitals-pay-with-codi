---
title: Contrato Pey CoDi (api.pey.mx)
tags: [pey, codi, api, webhooks]
updated: 2026-12-05
sources: [raw/pey_openapi.json, raw/pey_llms.txt, raw/ref_pey_skill_codi.md, raw/ref_pey_http_lambda.py, raw/ref_ensayo_real.md, raw/ref_standard_webhooks.ts]
confidence: medium
---
# Contrato Pey CoDi

- Base: `https://api.pey.mx`, `Authorization: Bearer <PEY_API_KEY>`. Sin sandbox (api.dev.pey.mx => 403); probar con $0.01 MXN reales.
- Montos en **PESOS** (number JSON). Usar `Decimal`, nunca centavos.
- `POST /codi/qr` body: `amount`, `concept` (<=40), `expiration` (0 o >=360 s), `numRef` (^[0-9]{1,7}$), `generateImage`, `bankAccountId`, `metadata`. Resp: `{id (IDC), qrString, qrImage(base64 PNG)}`.
- `POST /codi/pn` body: `amount`>0, `phoneNumber` (10 digitos), `concept`, `expiration`>=360, `numRef`, `bankAccountId`, `metadata`. Resp: `{transactionId, codiId}`.
- `POST /bank-account`, `GET /bank-account/{id}`; `GET /transaction/{id}` (estado PAID), `GET /transaction/codi/qr/{id}`.
- No hay llave de idempotencia: no reintentar POST a ciegas.
- Webhooks (Standard Webhooks): eventos `codi.qr.payment_received` (incluye `codiQrId`, `transactionId`, amount, concept, numRef) y `codi.pn.payment_received`. Firma: base64(HMAC-SHA256(base64decode(secret sin `whsec_`), `{webhook-id}.{webhook-timestamp}.{raw_body}`)), cabecera `webhook-signature: v1,<sig>`. Deduplicar por `webhook-id`.

## Hallazgos de la primera prueba real (2026-12-05)
- Endpoint `POST /codi/qr`, `Authorization: Bearer`, `amount` numerico en pesos: **confirmados** (Pey los acepta y valida el body).
- `404` ("Pey respondio 404"): causado por enviar `bankAccountId` con un valor placeholder. Solo enviarlo si es un ULID real (la Lambda ya lo valida); vacio = cuenta CoDi de la API key.
- `400 INVALID_STATE "API key does not have CoDi enabled"`: la API key no tiene cuenta de pago tipo `codi` activa. Se resuelve en portal.pey.mx (Finance > CoDi): el alta con Banxico tarda hasta 5 dias habiles; Pey ofrece una cuenta de prueba de activacion inmediata.
- La Lambda ahora registra en CloudWatch `pey_error` con metodo, ruta, claves del request y respuesta (sin secretos).

## Supuestos pendientes de verificar en el primer cobro real
- Forma exacta del envelope (`type`+`data` vs plano): el handler acepta ambos.
- Si `metadata` regresa en el webhook: no se depende de ello; se mapea por `pey_ref` (IDC / transactionId) via GSI `PeyRefIndex`.

## Contrato interno AWS <-> WordPress
Cabeceras `X-PressVitals-Timestamp` (epoch s, tolerancia 300) y `X-PressVitals-Signature` = hex HMAC-SHA256(`WP_SHARED_SECRET`, `ts.body`) (GET: body vacio).
Rutas: `POST /v1/charges`, `GET /v1/charges/{id}`, `POST /v1/webhooks/pey` (Pey), callback a WP `POST /wp-json/pressvitals-codi/v1/webhook`.
