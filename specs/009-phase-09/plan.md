# P09 plan and security boundaries

1. Verify and merge reviewed P08, record deferred gates (medium).
2. Inspect actual local account/phone metadata, provider contract and reference (high).
3. Implement atomic unique verified identity and single-use HMAC challenges with bounded phone/IP/session limits, no privileged takeover and no reliance on unverified billing metadata (high).
4. Integrate session-specific proof with both native checkout paths, preserve cart/coupon and order-pay routes; retain actual WC-required email (high).
5. Add bounded wishlist with explicit guest-to-user merge and authorization (medium/high).
6. Verify adversarial, concurrency, browser and scoped offline order behavior; no real SMS, email or payments (high).
7. Document, commit/push, CI and independent review (low).

Missing authoritative provider configuration and account/template capabilities mean real delivery is not approved and must fail closed. Fake delivery requires explicit local-only guard and must not expose codes publicly. Existing password login is not sufficient proof for checkout. Local services were stopped on initial inspection; implementation and runtime validation remain outstanding.
