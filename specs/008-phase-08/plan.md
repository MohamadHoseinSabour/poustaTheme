# P08 plan

1. Verify P07 review and merge (medium).
2. Inspect reference, WC pages, integrations and local settings (medium).
3. Use native cart and classic checkout, add scoped presentation (medium/high).
4. Enforce authentication before classic order processing and Store API draft creation, preserve existing order endpoints (high).
5. Test real guest cart, valid-nonce denial and supported authenticated flow using disposable fixtures; no real communications or payment (high).
6. Document actual blockers, CI, private screenshots and draft PR (low).

Local baseline: WP 7.2, WC 10.5.4, PHP 8.2.29, IRR, WooCommerce/Persian WooCommerce/Persian WooCommerce SMS active. Cart page 9 is native Cart Block, checkout page 10 is classic shortcode; account page 11 is native shortcode. Guest checkout changed yes to no; the actual WC 10.5.4 checkout registration option `woocommerce_enable_signup_and_login_from_checkout` was and remains no, account registration no. All installed gateways disabled, no shipping zones or methods. HPOS option yes. Never infer payment compatibility from static checks. Checkout email remains native-required unless a verified integration permits otherwise.
