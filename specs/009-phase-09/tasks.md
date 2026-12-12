# P09 tasks

- [x] T01 MEDIUM — P08 reviewed c09accadc1e0e29fc90f1508ae2619f4bc20ac17; docs-only closeout f216f1c, successful CI 48901928134/48901932885; normal merge 75459be7a47efd5c02fbccbe580a8cbf5a09e2f3; phase branch based on actual main.
- [ ] T02 HIGH — Local identity and SMS integration inspected; official pattern-request example identified. Production provider account, response semantics and authorized real delivery remain unverified.
- [x] T03 HIGH — P09-A local core: keyed challenge storage, unique identity, database locks/conditional consume, bounded rates/attempts, collision and privileged-account refusal, native session proof, same-origin/CSRF endpoints and WP-CLI-only guarded fake. Actual WP integration and two-process race tests pass. Real SMS adapter remains disabled/unimplemented pending verified provider response contract; this is not production readiness.
- [x] T03a HIGH — P09-A finalization: independent persistent identity key and versioned fail-closed legacy migration boundary, focused legacy-collision matching, actual HTTP cookie/nonce/logout tests using a temporary loopback-only private theme copy, isolated expiry cleanup tests. No live provider or full P09 approval.
- [x] T04 HIGH — P09-B OTP UI, native account presentation and checkout entry implemented and verified in isolated Edge; ordinary HTTP still has no enabled SMS provider, so production checkout is unavailable until release blockers are resolved.
- [x] T05 MEDIUM/HIGH — P09-C bounded private wishlist, guest merge and ownership; isolated HTTP/browser and concurrent process checks.
- [x] T06 HIGH — Adversarial, concurrency and isolated WC/browser tests passed; owner removed the previously blocked private recovery directory and its absence was verified.
- [x] T07 LOW — Owner-supplied P10 instruction records independent local-MVP continuation approval of reviewed 60a116e and CI 48998176254/48998181946; documentation-only closeout and normal merge follow. Release/provider/visual gates remain open.

## P09-B bounded package

- [x] B01 — Accessible Persian OTP interface, real endpoints, digit normalization, safe return, errors, resend and cooldown.
- [x] B02 — Native account dashboard, orders, addresses, details and logout with verified-session guards; no identity change or password customer UI.
- [x] B03 — Checkout OTP entry and guarded cart/coupon preservation; native existing-order routes retained. Actual external gateway callbacks remain unverified.
- [x] B04 — RTL responsive interface with local design assets; private mobile and desktop screenshots captured. Independent visual approval remains separate.
- [x] B05 — Real isolated Edge OTP and native password login, profile validation, order ownership, proof expiry and logout; fake provider denied in production. External gateway callbacks were not exercised.
- [x] B06 — Scoped PHP/JS, WordPress integration and duplication checks; handoff and report updated. Final SHA/CI recorded in PR after push.

## P09-C bounded package

- [x] C00 — Fail-closed POST OTP forms and early protection for native account/address/add-payment mutations even on other frontend URLs; valid-nonce negative HTTP tests.
- [x] C01 — At most 100 public parent product IDs, private per-user metadata, OTP proof and REST nonce, serialized updates, stock-aware cards.
- [x] C02 — Deterministic union preserves existing items, returns accepted/rejected/excess, retains unacknowledged guest IDs; repeatable merge.
- [x] C03/C04 — Shared cards, single product, header, drawer and native account navigation; mobile/desktop private screenshots.
- [x] C05 — Isolated Edge, real OTP, corrupted/unavailable storage, cap, invalid/private/password/deleted/out-of-stock products, two users, nonce/proof denial, failed merge, logout and concurrent WP processes. Marked fixtures removed.
- [x] C06 — Scoped regressions and documentation; final SHA/CI recorded in PR after push. Live provider and overall release compatibility remain open.

## P09-D final integration

- [x] D01 — Actual guest variation purchase, coupon and wishlist through OTP; native classic checkout creates a marked offline order. Store API missing-shipping and expired/password-only classic and Store API checks passed.
- [x] D02 — Account and wishlist no-store headers, browser Back after logout, customer isolation and prior account-action/proof/fake-provider regressions checked.
- [x] D03 — External provider, key lifecycle, shipping, gateway and callback release blockers consolidated in the phase report.
- [x] D04 — Private masked mobile/desktop views and scoped Taste evaluation; gate failed before a focused footer focus fix and was not rerun. Findings remain open for independent visual review.
- [x] D05 — Real order, test users, marked draft, coupon and temporary shipping removed; stock and COD baseline restored. Owner removed the previously blocked recovery directory; exact absence verified. Final CI is recorded in PR after push.
