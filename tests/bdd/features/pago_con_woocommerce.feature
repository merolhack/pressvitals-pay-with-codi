# language: es
Característica: Pago con CoDi en WordPress con WooCommerce (Pasarela y Checkout Blocks)
  Como comprador o administrador de una tienda WooCommerce
  Quiero pagar pedidos con CoDi® tanto en Checkout clásico como en Checkout Blocks
  Para que el pedido pase a pagado automáticamente al recibir el webhook firmado

  Escenario: Tienda activa y pasarela CoDi registrada para WooCommerce Blocks y HPOS
    Dado que el sitio WooCommerce está activo en http://localhost:8083
    Cuando visito la tienda /shop/
    Entonces la tienda no muestra modo Coming Soon y lista el producto "Prueba CoDi WooCommerce"
    Y los plugins "woocommerce" y "pressvitals-pay-with-codi" están activos
    Y la pasarela "pvc_codi" está habilitada con soporte de Checkout Blocks

  Escenario: Pedido WooCommerce pendiente renderiza recibo CoDi con expiración en order-pay
    Dado que existe un pedido WooCommerce temporal en estado "pending" con método "pvc_codi"
    Cuando visito la URL real de pago del pedido "/checkout/order-pay/<id>/"
    Entonces la página responde HTTP 200 sin el error "cannot be paid for"
    Y el HTML contiene "data-charge-id", "data-expires-at" y "Tiempo restante: "

  Escenario: Liquidación automática e idempotente de pedido WooCommerce vía webhook HMAC
    Dado que existe un pedido WooCommerce temporal en estado "pending" con método "pvc_codi"
    Cuando envío POST /wp-json/pressvitals-codi/v1/webhook firmado con WP_SHARED_SECRET para ese charge_id
    Entonces el endpoint responde HTTP 200 con ok true
    Y el pedido queda marcado como pagado con transaction_id igual al charge_id
    Y el pedido registra la nota privada "CoDi® confirmado. Charge: <charge_id>"
    Y un segundo envío idéntico mantiene una sola nota de confirmación
