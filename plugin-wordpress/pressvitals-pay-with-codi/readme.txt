=== PressVitals Pay with CoDi ===
Contributors: merolhack
Tags: codi, payments, mexico, woocommerce, qr
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Commission-free CoDi payments for WordPress and WooCommerce, powered by a serverless AWS backend and the Pey API.

== Description ==

**PressVitals Pay with CoDi** is a hybrid, commission-free **CoDi® (Banxico)** payment gateway for WordPress and WooCommerce. Built for Mexican businesses, marketplaces, and high-performance sites, it supports both QR code payments and mobile push notifications without forcing WooCommerce on standalone sites.

= Key Features =

* **Standalone Mode (No WooCommerce Required):** Render dynamic CoDi® QR codes anywhere using the `[pressvitals_codi_pay]` shortcode. Listen to the `pressvitals_codi_payment_completed` action hook to activate memberships, digital downloads, or custom workflows.
* **Optional WooCommerce Gateway:** Automatically registers **Pagar con CoDi® (Pey)** (`PVCODI_WC_Gateway`) when WooCommerce is active. Supports order status transitions (`pending` -> `processing` / `completed`) and records the CoDi® charge ID in order notes.
* **QR & Push Notifications:** Supports dynamic CoDi® QR codes (with countdown timer and automatic 3-second polling) as well as 10-digit mobile push requests (`/codi/pn`).
* **Zero-Cost Serverless Backend:** Designed to connect to your own AWS API Gateway + AWS Lambda + Amazon DynamoDB stack (included in the public repository under [`infra-aws/`](https://github.com/merolhack/pressvitals-pay-with-codi/tree/main/infra-aws)), keeping API keys off the WordPress database.
* **Cryptographic Security:** Requests between WordPress and AWS are signed with HMAC-SHA256 (`X-PressVitals-Timestamp` + `X-PressVitals-Signature`, 300-second replay window). Frontend shortcode amounts and concepts are tamper-protected with an HMAC token (`wp_salt('auth')`).

= Shortcode Usage =

`[pressvitals_codi_pay amount="99.00" concept="Pro Plan" reference="order_1001" label="Pagar con CoDi®"]`

= Developer Hook =

`
add_action( 'pressvitals_codi_payment_completed', function ( array $payload ) {
    // $payload['charge_id'], $payload['status'], $payload['amount_mxn'], $payload['wp_order_id']
} );
`

== Installation ==

1. Deploy the serverless backend from `infra-aws/` in the public repository (https://github.com/merolhack/pressvitals-pay-with-codi) using AWS CDK (`cdk deploy`), or use your existing PressVitals CoDi AWS API Gateway endpoint.
2. Upload the `pressvitals-pay-with-codi` folder to `/wp-content/plugins/` or install the ZIP file via **Plugins → Add New**.
3. Activate **PressVitals Pay with CoDi** in WordPress.
4. Go to **Settings → PressVitals CoDi**, enter your **API Gateway URL** and **Shared Secret Key** (or define `PVCODI_SHARED_SECRET` in `wp-config.php`), choose **QR CoDi®** or **Push**, and click **Save Changes**.
5. Click **Probar conexión con AWS** to verify HMAC authentication against your AWS API Gateway.
6. (Optional) If using WooCommerce, go to **WooCommerce → Settings → Payments** and enable **Pagar con CoDi® (Pey)**.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
No. WooCommerce is completely optional. You can accept CoDi® payments on any WordPress page or post using `[pressvitals_codi_pay]` and handle fulfillment with the `pressvitals_codi_payment_completed` action hook.

= Does Pey charge per-transaction commissions on CoDi®? =
No. CoDi® transfers settle directly to your registered Mexican CLABE bank account with 0% commission from Pey.

= Can customers tamper with the shortcode amount in the browser? =
No. The shortcode signs the `amount`, `concept`, and `reference` server-side using `wp_salt( 'auth' )`. The REST `/create` endpoint rejects any request whose token does not match.

= Why does it use an AWS backend instead of calling Pey directly from WordPress? =
Offloading `PEY_API_KEY` and `PEY_WEBHOOK_SECRET` to AWS Lambda + DynamoDB ensures your live payment credentials never live in WordPress options and guarantees idempotent webhook processing even under shared hosting constraints.

== Screenshots ==

1. Settings screen under Settings → PressVitals CoDi with AWS API Gateway URL, shared secret, mode selector, and live connection test.
2. Standalone `[pressvitals_codi_pay]` widget displaying a dynamic CoDi® QR code, countdown timer, and instant confirmation.
3. WooCommerce checkout and receipt page with the Pagar con CoDi® (Pey) payment gateway.

== External services ==

This plugin connects to two external services to process CoDi® payments:

1. **Your AWS API Gateway Backend** (configured by the site administrator under *Settings → PressVitals CoDi*):
   * When a customer initiates a payment or the checkout widget polls for status, the plugin sends the payment amount (in MXN), concept, order reference, optional 10-digit phone number (in Push mode), site host, and webhook callback URL to your AWS API Gateway endpoint.
   * All requests are signed with HMAC-SHA256 using your shared secret.

2. **Pey API (`https://api.pey.mx`)** (invoked by your AWS Lambda backend):
   * Your AWS Lambda backend forwards the amount, concept, numeric reference, and optional phone number to Pey to generate a Banxico CoDi® QR code or push notification and verify payment settlement via Standard Webhooks.
   * Pey Terms of Service: https://pey.mx/legal/terminos-api
   * Pey Privacy Policy: https://pey.mx/legal/aviso-de-privacidad

== Changelog ==

= 1.0.1 =
* Security: Added HMAC-signed expiring `status_token` verification on `/status/{id}` and order/amount/ownership checks on `/create` with idempotency.
* Security: Restricted webhook completion strictly to verified `PAID` status with amount, currency, and order reference matching; mapped `PENDING`, `FAILED`, `EXPIRED`, `CANCELLED`, and unknown statuses without completing payment.
* Hardening: Migrated all global classes, options, transients, meta keys, and asset handles to the unique `pvcodi_` / `PVCODI_` prefix with automatic one-time option migration.

= 1.0.0 =
* Initial release: standalone `[pressvitals_codi_pay]` shortcode, `pressvitals_codi_payment_completed` hook, optional `PVCODI_WC_Gateway` WooCommerce gateway, HMAC-signed AWS client, and WordPress.org i18n/PCP compliance.
