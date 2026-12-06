# History & Changelog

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
