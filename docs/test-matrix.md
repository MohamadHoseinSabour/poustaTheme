# P01 risk and phase plan — draft

| Risk | Required evidence / owner phase |
|---|---|
| XSS, CSRF, authorization and unsafe media/links | capability/nonce/escaping and synthetic negative cases P03/P10 |
| private consultation records and retention | denied reads/writes, protected visibility, history, erasure P10; retention policy owner decision |
| OTP replay, rate limits, account collision, open redirect | synthetic attempts, atomic consumption, generic responses and return validation P09 |
| guest order creation and cart preservation | direct checkout and Store API denial, coupon/session continuity, order-pay/callback and extension test-mode flows P08/P09 |
| HPOS, gateway/shipping extensions | WC CRUD and installed extension test facilities P08/P12; no implementation of payment/shipping |
| runtime external assets and HTTP exposure | clean browser waterfall, offline-local test, narrowly recorded transactional exceptions; .htaccess defense-in-depth, non-Apache equivalent and release allowlist P02/P12/P13 |
| RTL, accessibility, responsive | 360/390/430/768/1024/1280/1440, keyboard/focus/escape/reduced motion, no unintended overflow P04–P12 |
| code duplication and quality | P02 first meaningful CI: PHP lint, WPCS, reviewed PHPStan level, jscpd new findings, critical real tests; no fake empty green check |
| performance and privacy | measured cache-disabled baseline, LCP/CLS and request inventory P02/P12; no private cart/account/OTP public caching |

Dependency order: P02 foundation → P03 native data/settings → P04 shared UI → P05 catalog / P06 product → P07 homepage (split if needed); P08 cart/checkout coordinates with P09 OTP/account regression; P10 content/consultation, P11 quiz/routine, P12 whole-site audit, P13 owner-approved release. All V1 approved features are P0; optional polish P2, a small nonblocking improvement may be P1. No loyalty, recent views, restock alerts/history, view statistics, newsletter, paid gift wrap, detailed shipment tracking, custom order PDFs or internal AI engine. Native order status and actual downloadable products remain.
