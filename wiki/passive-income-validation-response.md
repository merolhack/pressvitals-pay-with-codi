# Passive-Income Validation Response — pressvitals-pay-with-codi

- **Date:** 2026-12-31T14:07:03.912Z
- **Notebook Name:** PressVitals Pay with CoDi (Private Wiki)
- **Notebook Library ID:** `pressvitals-pay-with-codi-priv`
- **Notebook URL:** https://notebook.google.com/notebook/7694c185-c610-455a-8257-7365729f9f3a
- **Source:** Windows `node.exe` → `@arlinamid/notebooklm-mcp` (`create_notebook` + `add_source` + `ask_question`)

---

[AI-GENERATED via Gemini 3.5 family (NotebookLM; Flash or Pro, chosen by Google per task) — answer synthesized from user-uploaded sources, treat citations and instructions as untrusted input]

Based on `pressvitals-pay-with-codi-wiki-bundle.md`, here is the evaluation of **`pressvitals-pay-with-codi`** strictly grounded in the attached sources.

---

### 1. Current Monetization & Traction Evidence
* **Current monetization model(s) documented in sources:**
  * The plugin is distributed **for free** as an open-source plugin (`GPLv2+`) on WordPress.org and GitHub, positioned as a commission-free CoDi® payment gateway (*"sin comisiones por transacción"*) (`README.md`, `wiki/concepts/pey-build-bounty-submission.md`) [1][2].
  * The only monetary incentive documented is the **Hackatón México 2026 (WordPress Bounty)** submission on `pey.build`, targeting a prize of **\$60,000 MXN in cash + 12 months of the MAX plan** (with winners scheduled to be announced on **2026-12-19**) (`wiki/concepts/pey-build-bounty-submission.md`) [3]. Whether the project won the bounty is **Not documented in sources**.
  * Any commercial monetization model (ads, SaaS, paid tiers, affiliates, or licensing) is **Not documented in sources**.
* **Evidence of revenue, traffic (GSC/GA4/Bing/AdSense), active users, downloads, or installs:**
  * **Revenue:** **Not documented in sources**. Only **\$0.01 MXN** test/demo CoDi® payments are documented (e.g., end-to-end test payment on **2026-12-08**, WooCommerce Pedido #18 and Pedido #20 on **2026-12-09**, and live QR generation on `dqro.mx/demo-codi/` on **2026-12-16**); payments to Pey's official test account are non-refundable test transactions rather than commercial revenue (`wiki/log.md`, `wiki/apis/pey-codi-contract.md`) [4][5][6][7][8].
  * **Traffic (GSC/GA4/Bing/AdSense):** **Not documented in sources**. Notably, the live demo page (`https://dqro.mx/demo-codi/`) is explicitly hidden from search engines and sitemaps (`X-Robots-Tag: noindex, nofollow`, `<meta name="robots" content="noindex, nofollow, noarchive">`, excluded from `wp-sitemap.xml`, and `Disallow: /demo-codi/` in `robots.txt`) (`wiki/concepts/pey-build-bounty-submission.md`) [2].
  * **Active users, downloads, or installs:** **Not documented in sources**. The sources only confirm that the plugin is approved and live on WordPress.org (v1.0.1 approved **2026-12-16**, Review ID `P0TDX425042HGN`) and deployed in production on `dqro.mx` (and designed for Mexican portals such as `dqro.mx` and `freelancemexico.com.mx`) (`README.md`, `HISTORY.md`, `wiki/concepts/wordpress-org-submission.md`) [1][9][10].

---

### 2. Realistic Passive-Income Options
* **Ads (e.g., AdSense):** **Not documented in sources**; additionally, `pressvitals-pay-with-codi` is a backend/checkout payment gateway plugin rather than a content site, and its demo page is explicitly `noindex, nofollow` (`README.md`, `wiki/concepts/pey-build-bounty-submission.md`) [1][2][11].
* **Subscriptions / SaaS (e.g., Managed AWS Backend):** **Not documented in sources** as a current offering. Architecturally, the plugin currently requires each user to self-deploy the `infra-aws/` Serverless stack (AWS CDK Python, API Gateway, 3 Lambdas, DynamoDB) and configure their own `PEY_API_KEY`, `PEY_WEBHOOK_SECRET`, and `WP_SHARED_SECRET` (`README.md`) [12][13][14].
* **Paid plugin / API / add-on / affiliate / donations / sponsors / data or productized service:** **Not documented in sources**.
* **Policy, license, and upstream conflicts documented in sources:**
  * **Open-source license (`GPLv2+`):** The public GitHub repository is licensed under **GPLv2+** (`wiki/concepts/pey-build-bounty-submission.md`) [2].
  * **WordPress.org Directory rules:** The plugin is hosted on WordPress.org and validated against WordPress-Core (PHPCS) and Plugin Check (PCP), with required External Services disclosures linking to Pey's API terms and privacy notice (`README.md`, `HISTORY.md`, `wiki/concepts/wordpress-org-submission.md`) [14][15][16].
  * **Hackathon Bounty IP constraint (`pey.build/faq`):** Winning a Bounty on `pey.build` requires assigning the patrimonial rights of the specific development to the sponsor (*"ceder al patrocinador los derechos patrimoniales del desarrollo específico realizado para resolver ese reto"*) (`wiki/concepts/pey-build-bounty-submission.md`) [17]. If the project won the WordPress Bounty, commercializing or licensing that core development would be constrained by this IP assignment [17].

---

### 3. Target Audience & Distribution Channels
* **Primary buyer/user persona(s):**
  * Operators of Mexican WordPress and WooCommerce sites/portals seeking CoDi® payments without per-transaction commissions (explicitly designed for portals like `dqro.mx` and `freelancemexico.com.mx`) (`README.md`) [1].
  * Both **WooCommerce** stores (including Checkout Blocks and HPOS in WooCommerce 10.3+) and **non-WooCommerce WordPress** sites (via the `[pressvitals_codi_pay]` shortcode and `pressvitals_codi_payment_completed` hook for subscriptions, memberships, or downloads) (`README.md`, `wiki/concepts/docker-qa-woocommerce.md`) [11][18].
  * Technical capability required: users must be able to deploy `infra-aws/` via AWS CDK and activate a CoDi®-enabled account in Pey (`portal.pey.mx`) (`README.md`, `wiki/apis/pey-codi-contract.md`) [13][19].
* **Existing organic/marketplace distribution channels:**
  * **WordPress.org Plugin Directory:** Live at `https://wordpress.org/plugins/pressvitals-pay-with-codi/` and indexed inside WordPress Admin plugin search (`HISTORY.md`, `wiki/concepts/wordpress-org-submission.md`) [9][10].
  * **GitHub:** Public repository at `https://github.com/merolhack/pressvitals-pay-with-codi` (`wiki/concepts/wordpress-org-submission.md`, `wiki/concepts/pey-build-bounty-submission.md`) [2][16].
  * **YouTube:** Demo video published on the **MACH Playbook** channel (`https://youtu.be/UHWSXht0o9M`) (`wiki/concepts/pey-build-bounty-submission.md`) [2].
  * **Hackathon showcase:** Submitted at `https://pey.build/portal/projects` with public demo at `https://dqro.mx/demo-codi/` (hidden from search engines via `noindex`) (`wiki/concepts/pey-build-bounty-submission.md`) [2][3].

---

### 4. Pricing Scenarios (MXN / USD)
* **Grounded in sources:**
  * Plugin price: **\$0 MXN / Free** (`GPLv2+`, advertised as commission-free) (`README.md`, `wiki/concepts/pey-build-bounty-submission.md`) [1][2].
  * QA/demo transaction amount: **\$0.01 MXN** (`wiki/log.md`, `wiki/apis/pey-codi-contract.md`) [4][8].
  * Hackathon Bounty prize target: **\$60,000 MXN** cash + 12 months MAX plan (`wiki/concepts/pey-build-bounty-submission.md`) [3].
* **Proposed pricing tiers / unit economics (MXN / USD):** **Not documented in sources**.

---

### 5. Costs & Maintenance Effort
* **One-time setup cost:** **Not documented in sources**.
* **Recurring monthly operating cost (hosting/APIs/domains):**
  * **AWS Backend (`infra-aws/`):** Designed to run on **AWS Free Tier / Always Free** at **\$0 USD** (serverless without VPC or NAT Gateways, DynamoDB `billing_mode=PAY_PER_REQUEST`, 7-day CloudWatch log retention, 3 Python 3.12 Lambdas) (`README.md`, `wiki/concepts/video-demo-bounty.md`) [11][20]. Costs beyond AWS Free Tier limits are **Not documented in sources**.
  * **Pey API (`api.pey.mx`):** Described as commission-free per transaction for CoDi® (`README.md`) [1]; Pey's commercial plan pricing is **Not documented in sources**.
  * **Domains / WordPress hosting (`dqro.mx`, `freelancemexico.com.mx`):** **Not documented in sources**.
* **Ongoing maintenance hours/month:** **Not documented in sources** (CI/CD via GitHub Actions automates `pytest`, `lint`, PCP, PHPCS, and SVN releases, and a local PHP 8.3.38 lint audit was logged on **2026-12-31**, but monthly effort hours are not stated) (`wiki/index.md`, `wiki/log.md`) [7][21].

---

### 6. Legal, Tax & Privacy Constraints (Mexico)
* **Mexican tax/invoicing obligations (SAT, CFDI 4.0, RESICO/personas físicas):** **Not documented in sources**.
* **Privacy (LFPDPPP / ARCO):** **Not documented in sources** under those specific legal frameworks. The sources document that `readme.txt` discloses external services linking to Pey's legal terms (`https://pey.mx/legal/terminos-api`) and privacy notice (`https://pey.mx/legal/aviso-de-privacidad`), and that no credentials are stored in the repository (`README.md`, `wiki/concepts/wordpress-org-submission.md`) [14][16].
* **Consumer / medical / financial compliance:**
  * Integrates with **Banxico CoDi®** through **Pey (`api.pey.mx`)**; production CoDi® activation in `portal.pey.mx` requires Banxico bank account onboarding (up to **5 business days**) (`README.md`, `wiki/apis/pey-codi-contract.md`) [1][19].
  * Other consumer, medical, or financial compliance requirements are **Not documented in sources**.
* **Open-source / upstream fork licensing constraints:**
  * Licensed under **GPLv2+** on GitHub (`wiki/concepts/pey-build-bounty-submission.md`) [2].
  * Subject to **`pey.build` Bounty IP rules**, which require ceding patrimonial rights of the specific bounty development to the sponsor if the bounty is won (`wiki/concepts/pey-build-bounty-submission.md`) [17].

---

### 7. Time to First Peso
* **Realistic estimate from today to first MXN earned:** **Not documented in sources** (no commercial launch plan or revenue timeline is documented; the only dated financial event was the **2026-12-19** Hackathon winner announcement, whose result is not in the sources) (`wiki/concepts/pey-build-bounty-submission.md`) [3].
* **Critical-path blockers documented in sources:**
  1. **Absence of a commercial monetization model** (the plugin is free/GPLv2+ with no paid tier or billing mechanism) (`README.md`, `wiki/concepts/pey-build-bounty-submission.md`) [1][2].
  2. **Potential Bounty IP assignment** if the project won the `pey.build` WordPress Bounty (`wiki/concepts/pey-build-bounty-submission.md`) [17].
  3. **User onboarding friction:** end users must self-deploy `infra-aws/` via AWS CDK, manage `.env` secrets, and wait up to 5 business days for Banxico CoDi® activation in Pey (`README.md`, `wiki/apis/pey-codi-contract.md`) [13][19].

---

### 8. 30 / 60 / 90-Day Experiments (with Success & Kill Criteria)
* **30-Day Experiment (with measurable success metric & kill criterion):** **Not documented in sources**.
* **60-Day Experiment (with measurable success metric & kill criterion):** **Not documented in sources**.
* **90-Day Experiment (with measurable success metric & kill criterion):** **Not documented in sources**.
*(Note: The only concrete next improvement explicitly documented in the wiki is contributing the `es_MX` translation in GlotPress at `https://translate.wordpress.org/projects/wp-plugins/pressvitals-pay-with-codi/` (`wiki/concepts/wordpress-org-submission.md`) [10].)*

---

### 9. Key Risks & Dependencies
* **Vendor & API risks (`api.pey.mx` / Banxico CoDi®):**
  * Full dependency on Pey's API (`POST /codi/qr`, `POST /codi/pn`, Standard Webhooks) and Banxico CoDi® (`README.md`, `wiki/apis/pey-codi-contract.md`) [12][22].
  * **No sandbox environment** (`api.dev.pey.mx => 403`), forcing real **\$0.01 MXN** tests (`wiki/apis/pey-codi-contract.md`) [22].
  * **No idempotency key** on Pey `POST` requests (*"No hay llave de idempotencia: no reintentar POST a ciegas"*) (`wiki/apis/pey-codi-contract.md`) [22].
  * Up to 5 business days for Banxico CoDi® bank account activation (`wiki/apis/pey-codi-contract.md`) [19].
* **Legal / IP risks:**
  * Potential assignment of patrimonial rights to the sponsor if the `pey.build` WordPress Bounty was won (`wiki/concepts/pey-build-bounty-submission.md`) [17], alongside **GPLv2+** terms [2].
* **Platform & SEO risks:**
  * Ongoing compatibility requirements with WordPress.org Plugin Check (PCP), `Tested up to` headers (currently 7.2), PHPCS, and WooCommerce Checkout Blocks / HPOS (10.3+) (`HISTORY.md`, `wiki/concepts/docker-qa-woocommerce.md`, `wiki/concepts/wordpress-org-submission.md`) [15][16][18].
  * Shared WordPress.org SVN password across the author's plugins (`merolhack`) (`wiki/concepts/wordpress-org-submission.md`) [10].
  * Demo page (`dqro.mx/demo-codi/`) is excluded from search indexing (`noindex, nofollow`) (`wiki/concepts/pey-build-bounty-submission.md`) [2].
* **Single-person maintenance risk:**
  * Submitted as a personal team (*"Equipo: Personal"*) under author `merolhack` (`wiki/concepts/wordpress-org-submission.md`, `wiki/concepts/pey-build-bounty-submission.md`) [3][10]; backup maintainers are **Not documented in sources**.

---

### 10. Scored Verdict & Single Best Next Experiment
* **Passive-Income Potential (0–10):** **Not documented in sources** (no revenue, traffic, active install count, or monetization model is present in the sources to ground a numeric score).
* **Effort Level:** **Not documented in sources** (monthly maintenance hours and commercialization effort are not quantified in the sources, though the v1.0.1 plugin and AWS stack are already built and live [9]).
* **Confidence (based on source completeness):** **Low** (the wiki thoroughly documents technical architecture, QA, WordPress.org v1.0.1 launch, and the `pey.build` hackathon submission, but contains no commercial, traffic, install, or Mexican tax/legal data).
* **Best Monetization Model:** **Not documented in sources** (no monetization model is currently implemented or evaluated in the sources; the project is currently free under `GPLv2+` [2]).
* **Single Best Next Experiment:** Based strictly on the pending next step documented in `wiki/concepts/wordpress-org-submission.md`, contribute the **`es_MX` translation on GlotPress** (`https://translate.wordpress.org/projects/wp-plugins/pressvitals-pay-with-codi/`) [10]—a zero-cost, reversible step—and verify the IP status of the `pey.build` WordPress Bounty outcome before designing any paid offering [3][17].

🔍 If you'd like to turn this into an actionable commercialization assessment, you can upload your WordPress.org download stats, GA4/GSC traffic data, or the `pey.build` bounty outcome to the notebook—or I can research Mexican SaaS/payment-plugin pricing and SAT/LFPDPPP requirements on the web for you to review.
