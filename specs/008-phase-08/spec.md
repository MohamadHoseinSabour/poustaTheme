# P08 native cart and authenticated checkout

Status: IN PROGRESS. Base main merge f5d7e3accdcd710c485977c6498baa5e327ab3cf; branch phase/08-cart-checkout. P07 MVP continuation approved, P10/P11/P12 visual/media requirements remain deferred.

Use the existing separate native WC cart and checkout pages; WooCommerce owns calculation, validation, shipping, gateways and order lifecycle. Guests may use the cart; newly creating/finalizing orders requires a genuine authenticated session. P09 verified phone OTP is required before release. Preserve native order-pay, order-received and callbacks. No real payment, email, SMS, carrier request or customer order. No P09 or merge.

A01 ancestry and approval; A02 distinct native pages and compatibility; A03 guest cart; A04 server-side classic and Store API guest denial; A05 native fields, totals, order access and truthful integration gaps; A06 actual tests and private screenshots; A07 source checks/CI; A08 documented evidence and independent review.
