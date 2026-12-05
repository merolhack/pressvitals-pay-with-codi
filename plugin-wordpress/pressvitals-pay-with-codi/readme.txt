=== PressVitals Pay with CoDi ===
Contributors: merolhack
Tags: codi, payments, mexico, woocommerce, qr
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Commission-free CoDi payments for WordPress and WooCommerce, using a serverless AWS backend and the Pey API.

== Description ==
Accept CoDi payments (Banxico) with a QR code or a phone push notification. Works standalone with a shortcode, and as an optional WooCommerce gateway.

Shortcode: `[pressvitals_codi_pay amount="99.00" concept="Pro Plan" reference="1001"]`

Action hook fired when a payment is confirmed: `pressvitals_codi_payment_completed`.

== External services ==
This plugin sends the amount, concept and order reference to your own AWS API Gateway endpoint, which in turn uses the Pey API (https://pey.mx) to create the CoDi charge. Terms: https://pey.mx/legal/terminos-api

== Changelog ==
= 1.0.0 =
* Initial release.
