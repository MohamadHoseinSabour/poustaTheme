# P08 tasks

Owner-supplied P09 instruction accepts functional MVP at `c09accadc1e0e29fc90f1508ae2619f4bc20ac17` for continuation only. Unverified provider, callback, order-pay and full authenticated Store API shipping paths remain explicit release gates, not passes.

- [x] T01 MEDIUM — P07 reviewed a692748, docs-only closeout 61a8d7a, successful CI 48785852004/48785860196, merged f5d7e3a; new branch from main.
- [x] T02 MEDIUM — Inspect _5 and real WC configuration; cart Block, classic checkout, HPOS, no enabled gateway/shipping, SMS plugin active.
- [x] T03 MEDIUM — Native Cart Block retained; simple/variable cart, quantity, totals, valid/invalid coupon, removal and overstock rejection tested.
- [x] T04 HIGH — Auth guard and local setting; valid-token Store API and valid-nonce classic guest denial, login/cart/coupon preservation, native validation and fixed internal return tested. P09 OTP and independent security review remain release requirements.
- [x] T05 MEDIUM — Native COD test order and real confirmation; owner permitted, anonymous with/without key and another customer denied. No-cache headers verified. Existing order-pay retry and provider callbacks are untested release gates.
- [x] T06 HIGH — Browser/HTTP evidence, local offline order, notifications guard and restoration documented. Taste FAIL 36/23 warnings, focused fixes applied without a subsequent gate run; independent visual review, external providers, order-pay and callbacks remain release gates. No receipt screenshot was captured.
- [x] T07 LOW — Report and handoff updated; PR and final exact-head CI are verified after the commit.
