# P09 tasks

- [x] T01 MEDIUM — P08 reviewed c09accadc1e0e29fc90f1508ae2619f4bc20ac17; docs-only closeout f216f1c, successful CI 48901928134/48901932885; normal merge 75459be7a47efd5c02fbccbe580a8cbf5a09e2f3; phase branch based on actual main.
- [ ] T02 HIGH — Local identity and SMS integration inspected; official pattern-request example identified. Production provider account, response semantics and authorized real delivery remain unverified.
- [x] T03 HIGH — P09-A local core: keyed challenge storage, unique identity, database locks/conditional consume, bounded rates/attempts, collision and privileged-account refusal, native session proof, same-origin/CSRF endpoints and WP-CLI-only guarded fake. Actual WP integration and two-process race tests pass. Real SMS adapter remains disabled/unimplemented pending verified provider response contract; this is not production readiness.
- [ ] T04 HIGH — OTP proof now issued and checked against native session and identity in local integration tests; customer-facing account UI, browser checkout and cart/coupon preservation remain open. Ordinary HTTP has no SMS provider enabled and new checkout remains unavailable.
- [ ] T05 MEDIUM/HIGH — Bounded private wishlist, guest merge and ownership.
- [ ] T06 HIGH — Adversarial, concurrency, real browser and isolated WC integration tests.
- [ ] T07 LOW — Report, handoff, PR and exact-head CI; stop for review.
