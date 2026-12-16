# History & Changelog

## 2026-12-16 (v1.0.1 — WordPress.org Approval, SVN Launch & Security Hardening)
- **WordPress.org Directory Launch**:
  - Approved by the WordPress.org Plugins Team (`Review ID: P0TDX425042HGN`) and deployed to official SVN (`trunk/`, `tags/1.0.1/`, `assets/`) via GitHub Release `1.0.1` (`Deploy to WordPress.org` run `49860459196`).
  - Verified live at `https://wordpress.org/plugins/pressvitals-pay-with-codi/` (`HTTP 200 OK`) and `api.wordpress.org/plugins/info/1.2/`.
- **Security & Standards Hardening (`v1.0.1`)**:
  - Migrated all global classes, options, transients, meta keys, and asset handles to unique `pvcodi_` / `PVCODI_` prefixes with automatic one-time option migration.
  - Added HMAC-signed expiring `status_token` verification on `/status/{id}`, order/amount/ownership + idempotency checks on `/create`, and strict `PAID`-only webhook completion with amount/currency/order matching.
- **CI/CD & Repository Hygiene**:
  - Added automated `WordPress Plugin Check (PCP)` (`wordpress/plugin-check-action@v1`) and `PHPCS (WordPress-Core)` jobs to `.github/workflows/ci.yml`.
  - Added `scripts/bump-version.sh`, re-enabled `push` asset/readme sync in `.github/workflows/deploy.yml`, added `SVN_USERNAME`/`SVN_PASSWORD` to `.env.example`, and ignored `wiki/raw/*.eml` in `.gitignore`.

## 2026-12-05 (v1.0.0 — WordPress.org Distribution, PHPCS Compliance & SVN CI/CD)
- **WordPress-Core & i18n Compliance**:
  - Updated plugin headers (`Requires at least: 6.0`, `Requires PHP: 7.4`, `Domain Path: /languages`) in `pressvitals-pay-with-codi.php`.
  - Standardized `'pressvitals-pay-with-codi'` text domain, added `/* translators: ... */` comments before `sprintf()`, aligned associative arrays, and escaped all admin UI labels (`esc_html_e`, `wp_kses_post`).
  - Added [`phpcs.xml`](phpcs.xml) (`WordPress-Core` + `WordPress.WP.I18n`), passing with 0 errors and 0 warnings.
  - Generated [`languages/pressvitals-pay-with-codi.pot`](plugin-wordpress/pressvitals-pay-with-codi/languages/pressvitals-pay-with-codi.pot) via `wp i18n make-pot`.
- **WordPress.org Directory & Packaging**:
  - Completed [`readme.txt`](plugin-wordpress/pressvitals-pay-with-codi/readme.txt) in standard English with FAQ, Screenshots, and `External services` disclosures (AWS API Gateway + `api.pey.mx`).
  - Generated `.wordpress-org/` PNG assets (`icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png`, `screenshot-1.png` to `screenshot-3.png`) via [`scripts/generate-wporg-assets.py`](scripts/generate-wporg-assets.py).
  - Created [`.distignore`](.distignore) and [`scripts/build-zip.py`](scripts/build-zip.py) to produce clean `dist/pressvitals-pay-with-codi-1.0.0.zip` packages.
- **CI/CD & Documentation**:
  - Added [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) using `10up/action-wordpress-plugin-deploy@stable` (`SLUG: pressvitals-pay-with-codi`, `ASSETS_DIR: .wordpress-org`, `BUILD_DIR: plugin-wordpress/pressvitals-pay-with-codi`).
  - Updated [`README.md`](README.md) with `us-east-2` architecture diagram, quickstart, security model, and SVN release instructions.

## 2026-12-05 (Initial Serverless AWS + Hybrid WordPress Build)
- Deployed `PeyCodiStack` in `us-east-2` (`ApiUrl`, `PeyWebhookUrl`, DynamoDB `PeyCodiTransactions`, 3 Python 3.12 Lambdas).
- Built hybrid WordPress plugin (standalone shortcode + `WC_Gateway_PVC_CoDi`) and multi-version Docker QA matrix (`wp-latest`, `wp-previous`, `wp-woo`).
- Verified `GET /transaction/api-key` -> HTTP 200 and `POST /codi/qr` -> HTTP 400 `INVALID_STATE` pending Banxico CoDi® bank account activation in Pey portal.
