# Prompt para Antigravity IDE — PressVitals Pay with CoDi: correcciones de seguridad WordPress.org

Copia y pega todo lo que sigue en Antigravity IDE, dentro del repo `merolhack/pressvitals-pay-with-codi`.

---

Trabaja en el repo `pressvitals-pay-with-codi`. Lee primero `AGENTS.md`, `README.md`, `PLAN.md` y la estructura de `plugin-wordpress/pressvitals-pay-with-codi/`, `tests/bdd/` y `.github/` antes de tocar código.

## Contexto

El 9 de diciembre de 2026, WordPress.org dejó el plugin **en pendiente** (pended) hasta corregir tres problemas de seguridad. Si no hay acción en tres meses, lo rechazan. Además, el workflow "Deploy to WordPress.org" falló el 5 de diciembre en el paso "Update readme & assets" (commit `a9343b6`) y el paso de subir a SVN nunca corrió, así que nada se publicó.

Tu trabajo es corregir los tres problemas, verificarlo con pruebas, y dejar el diff listo para mi revisión. **No hagas commit ni push** hasta que yo lo apruebe. No envíes nada a WordPress.org.

## Tarea 1 — Prefijos únicos

Audita todo el plugin y asegúrate de que **todo** lo que vive en el espacio global tenga un prefijo único y suficientemente largo, por ejemplo `pressvitals_pay_with_codi_` para funciones y variables, y una constante/clase equivalente para lo demás. Nada genérico ni corto.

Revisa como mínimo:

- Funciones, clases, interfaces, traits y constantes globales.
- Hooks propios (`add_action` / `add_filter` con nombres propios), acciones AJAX (`wp_ajax_...` / `wp_ajax_nopriv_...`).
- Nombres de opciones, transients, meta keys (post, user, order), claves de sesión y cookies.
- Rutas REST propias, shortcodes, bloques, widgets y handles de `wp_enqueue_script` / `wp_enqueue_style`.
- Cualquier identificador que pueda colisionar con otro plugin, un tema o el propio WordPress.

Si algo ya tiene un prefijo correcto, déjalo. Si renombras algo que sea API pública o que ya esté guardado en base de datos (opciones, meta), documenta la migración o la compatibilidad hacia atrás en tu reporte; no rompas instalaciones existentes en silencio.

Corre PHPCS con el estándar de WordPress (`phpcs.xml` del repo) y, si está disponible, el Plugin Check de WordPress.org. Deja constancia del resultado.

## Tarea 2 — El `permission_callback` REST no debe autorizar solo con nonce

Problema señalado por WordPress.org: el `permission_callback` de la ruta REST usa un nonce, pero un nonce **no autoriza un cargo específico**. Un nonce prueba intención, no que este usuario pueda crear o confirmar este cobro, por este monto, para esta orden.

Corrige el endpoint para que, además del nonce, verifique todo lo siguiente antes de crear o confirmar cualquier cargo. Deniega por defecto:

1. **Capacidad y propiedad:** el usuario actual tiene la capacidad adecuada, o la petición está ligada de forma verificable a la orden y al cliente de esa orden (sesión de checkout, token firmado de un solo uso, o equivalente). Un visitante anónimo no debe poder disparar un cargo para una orden ajena.
2. **Vínculo con la orden:** la petición trae el ID de orden y el servidor carga la orden y comprueba que existe, que está en un estado pagable y que el método de pago es CoDi.
3. **Monto y moneda del servidor:** el monto y la moneda se toman de la orden en el servidor, nunca del cuerpo de la petición. Si la petición trae un monto, debe coincidir exactamente o se rechaza.
4. **Token firmado con expiración:** si el flujo necesita un enlace o token, que sea firmado (HMAC con una clave del sitio), ligado a orden + monto + moneda, con expiración corta y de un solo uso o con clave de idempotencia.
5. **Idempotencia:** repetir la misma petición no debe crear dos cargos ni marcar la orden dos veces.
6. **Respuestas correctas:** `401`/`403` cuando no autoriza, sin filtrar datos de la orden. Nada de `permission_callback => '__return_true'` en rutas que muevan dinero.

Si el diseño actual no permite verificar todo esto, propón el cambio mínimo que sí lo permita y explícalo en el reporte antes de reescribir medio plugin.

## Tarea 3 — El webhook solo marca pagado con estado PAID confirmado

Problema señalado: el webhook, con un estado distinto de PAID, podría marcar órdenes como pagadas sin confirmación.

Corrige el manejador del webhook para que:

1. **Solo** marque la orden como pagada (`payment_complete()` o equivalente) cuando el estado sea exactamente PAID, verificado en el servidor.
2. Verifique la **autenticidad** de la notificación (firma, secreto compartido, o consulta de vuelta al proveedor según el mecanismo real de CoDi que use el plugin). Una petición sin verificar nunca completa un pago.
3. Compruebe que el **monto, la moneda y la referencia** de la notificación coinciden con la orden. Si no coinciden, no completes el pago y deja registro.
4. Mapee explícitamente los demás estados — pendiente, fallido, expirado, cancelado, desconocido — a su estado de orden correcto, **sin** completar el pago en ninguno de ellos. Un estado desconocido se registra y se ignora para efectos de pago.
5. Sea **idempotente** y resistente a repeticiones (replay): la misma notificación dos veces no debe duplicar efectos, y una notificación vieja no debe revertir una orden ya pagada.
6. Registre en log cada notificación recibida (estado, referencia, resultado) sin guardar datos sensibles ni secretos.

## Tarea 4 — El deploy que falló

Revisa el workflow "Deploy to WordPress.org" en `.github/` y el paso "Update readme & assets" que falló el 5 de diciembre. Encuentra la causa probable en el repo (readme.txt, stable tag, versión del plugin, assets en `.wordpress-org/`, `.distignore`) y corrígela si está en el código. Si la causa solo se puede ver en el log de GitHub Actions, dilo claramente en el reporte en vez de adivinar. No edites archivos de `.github/workflows/` sin señalarlo expresamente en el reporte.

Asegúrate de que la versión del plugin, el `Stable tag` de `readme.txt` y el changelog sean coherentes entre sí tras tus cambios, y sube la versión de parche si las correcciones lo ameritan.

## Verificación obligatoria

- Añade o actualiza pruebas en `tests/` que cubran, como mínimo:
  - Webhook con estado PAID verificado → orden pagada.
  - Webhook con estado pendiente, fallido, expirado, cancelado y desconocido → orden **no** pagada.
  - Webhook con monto o referencia que no coinciden → orden no pagada.
  - Webhook repetido (misma notificación dos veces) → sin efectos duplicados.
  - REST sin nonce, con nonce pero sin autorización sobre la orden, y con monto alterado → rechazado.
  - REST válido ligado a la orden correcta → permitido.
- Corre la suite de pruebas existente y las nuevas. Reporta el comando exacto y el resultado.
- Corre PHPCS y, si está disponible, Plugin Check. Reporta errores y warnings que queden.
- Genera el ZIP con `scripts/build-zip.py` y verifica que no incluya archivos de desarrollo, secretos ni `.env`.

## Entregable

Al terminar, entrégame un reporte breve con:

1. Lista de archivos modificados y qué cambió en cada uno, por tarea (1 a 4).
2. Resultado de pruebas, PHPCS/Plugin Check y generación del ZIP, con los comandos usados.
3. Cualquier decisión de diseño que hayas tomado (sobre todo en las tareas 2 y 3) y sus riesgos.
4. Un borrador de respuesta para el hilo de WordPress.org, en inglés, explicando punto por punto cómo se corrigió cada uno de los tres problemas. No lo envíes; solo déjalo listo para que yo lo revise.

Recuerda: **sin commit, sin push, sin enviar nada a WordPress.org** hasta que yo apruebe el diff.
