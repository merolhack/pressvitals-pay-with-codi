# language: es
Característica: Pago con CoDi en WordPress sin WooCommerce (Modo Standalone)
  Como visitante o desarrollador de WordPress sin WooCommerce
  Quiero generar y confirmar cobros CoDi mediante el shortcode [pressvitals_codi_pay]
  Para recibir pagos sin comisiones y disparar acciones personalizadas de forma segura

  Escenario: Renderizado del widget CoDi standalone con shortcode
    Dado que el sitio standalone está activo sin WooCommerce en http://localhost:8081
    Cuando visito la página /prueba-codi-shortcode/
    Entonces la página contiene el contenedor ".pvc-box" con "data-token" y el botón "Pagar con CoDi®"
    Y el script localizado incluye "Tiempo restante: "

  Escenario: Rechazo de manipulación de monto en el shortcode
    Dado que tengo un nonce REST y el token firmado de la página /prueba-codi-shortcode/
    Cuando envío POST /wp-json/pressvitals-codi/v1/create con el monto alterado a "999.00"
    Entonces el endpoint responde HTTP 403

  Escenario: Confirmación de pago standalone por webhook firmado HMAC e idempotencia
    Dado que existe un cobro standalone simulado con charge_id único
    Cuando envío POST /wp-json/pressvitals-codi/v1/webhook con firma inválida
    Entonces el endpoint responde HTTP 401
    Cuando envío POST /wp-json/pressvitals-codi/v1/webhook firmado con WP_SHARED_SECRET
    Entonces el endpoint responde HTTP 200 con ok true
    Y el transient de idempotencia "pvc_done_<md5>" queda registrado
    Y un segundo envío idéntico no vuelve a disparar la acción "pressvitals_codi_payment_completed"
