---
title: QA en Docker con WooCommerce 10.3+ (Coming Soon, Blocks y HPOS)
tags: [docker, woocommerce, qa, checkout-blocks, hpos]
updated: 2026-12-09
sources: [docker/docker-compose.yml, docker/scripts/run-matrix-tests.sh, plugin-wordpress/pressvitals-pay-with-codi/includes/class-wc-gateway-pvc-codi-blocks.php]
confidence: high
---
# QA en Docker con WooCommerce 10.3+ (`wp-woo`)

## 1. Modo "Coming Soon" por defecto
- Las instalaciones nuevas de WooCommerce activan `woocommerce_coming_soon = yes` por defecto.
- Síntoma: `/shop/` y `/checkout/` muestran *"Great things are on the horizon"* y bloquean la tienda para visitantes.
- Solución en el contenedor `docker-wp-woo-1`:
  ```bash
  docker exec -u www-data docker-wp-woo-1 wp option update woocommerce_coming_soon no
  ```

## 2. Producto de prueba mínimo (`$0.01 MXN`)
- Configurar moneda y producto virtual (evita pedir dirección/envío durante demos):
  ```bash
  wp option update woocommerce_currency MXN
  wp post meta update 11 _regular_price 0.01
  wp post meta update 11 _price 0.01
  wp post meta update 11 _virtual yes
  wp post meta update 11 _stock_status instock
  ```

## 3. Checkout Blocks y HPOS
- WooCommerce 10.3 crea `/checkout/` usando el bloque `<!-- wp:woocommerce/checkout -->` en lugar del shortcode clásico.
- La pasarela requiere:
  - `WC_Gateway_PVC_CoDi_Blocks` (`includes/class-wc-gateway-pvc-codi-blocks.php`, extendiendo `AbstractPaymentMethodType`).
  - Script frontend ES5 `assets/js/pvc-wc-blocks.js` registrado con `wc.wcBlocksRegistry.registerPaymentMethod`.
  - Declaración explícita en `before_woocommerce_init` vía `FeaturesUtil::declare_compatibility` para `custom_order_tables` y `cart_checkout_blocks`.
