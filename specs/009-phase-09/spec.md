# P09 phone OTP, account and wishlist

Status: BLOCKED / INCOMPLETE. Base merge `75459be7a47efd5c02fbccbe580a8cbf5a09e2f3`; branch `phase/09-account-otp-wishlist`. P08 is approved for MVP continuation only, not release or visual approval.

Use native WP users, session tokens and WC account/cart. Iranian phone verification must be atomic, rate-limited, session-bound, fail closed, and never attach ambiguous legacy or privileged accounts. Require proof on new classic and Store API checkout while preserving existing order/payment routes. A bounded guest wishlist merges into private per-user storage after authenticated acknowledgement. No real SMS without separate authorization. P10 and P09 merge are not authorized.

A01 reviewed P08/ancestry; A02 documented provider and local-only fake; A03 secure atomic identity/challenge; A04 account/checkout session integration; A05 private wishlist; A06 actual isolated security/browser tests; A07 exact-head CI/privacy; A08 honest report and independent review.
