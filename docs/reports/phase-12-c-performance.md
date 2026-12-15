# Phase 12-C — Performance and Resource Optimization Report

Branch: `phase/12-quality-audit` | Accepted B3 checkpoint: `f7c6c9982631fd009798c512f54127d14ea686c9` (CI push `49420964595`, PR `49420970619`) | Draft PR: `#13`

## 1. Environment and Baseline Methodology

- **Local measurement environment:** WAMP Apache + MySQL, PHP `8.2.29`, WordPress + WooCommerce, active plugins `woocommerce`, `persian-woocommerce`, `persian-woocommerce-sms`.
- **Database/cache posture at baseline:** `autoload_bytes: 65,083 B`, `object_cache_dropin: false`, `advanced_cache_dropin: false`.
- **Measurement harness:** `tests/p12c-measure.js` using headless Microsoft Edge with browser cache disabled (`Network.setCacheDisabled`), `reducedMotion: reduce`, primary viewport `390x900`, desktop comparison `1280x900`, 3 cold-load samples per route/viewport reporting medians, distinguishing transferred bytes (`encodedDataLength`) vs encoded body bytes (`PerformanceResourceTiming.encodedBodySize`).
- **Scope notice:** Local unthrottled WAMP timings are development baselines only and must not be represented as production Core Web Vitals or field INP.

## 2. Initial Bottlenecks Identified

1. **P12-05 — WooCommerce Cart & Checkout Dependency Footprint:**
   - Native Cart Block (`cart/` ID 9) loaded 67 JS requests (`3,543,324 B` transferred) and 14 CSS requests, driven by WooCommerce Blocks and WordPress core block/UI dependencies (`wp-core` 38 files / `2,809,908 B`, `woocommerce` 33 files / `973,719 B`, including `components.min.js` ~1.80 MB).
   - Native Classic Checkout (`checkout/` ID 10) loaded 19 JS requests (`~393 KB`) plus `persian-woocommerce` (2 files / `88,369 B`), while WooCommerce emitted `<link rel="prefetch">` hints (~2.81 MB `wp-core` + ~839 KB `woocommerce`).
2. **Theme & Core Global Asset Overhead:**
   - WordPress emoji script/styles (`wp-emoji-release.min.js` + inline emoji styles) loaded on every frontend route.
   - `pousta-catalog` (`assets/css/catalog.css`, `~4.4 KB` transferred) loaded unconditionally on every page including homepage, product, editorial, cart and checkout.
   - Theme scripts (`pousta-drawers`, `pousta-home`, `pousta-quiz`, `pousta-routine`, `pousta-wishlist`, `pousta-account`, `pousta-product`, `pousta-consultation`) loaded synchronously without `strategy => 'defer'`, and primary font `assets/fonts/YekanBakh-Regular.woff` lacked a head preload hint.
   - Localhost WAMP root served `/favicon.ico` (`202,898 B` `Other` per non-loopback load) because no WordPress `site_icon` was configured (retained as site configuration, not altered in theme code).
3. **Homepage PHP & SQL Repetition:**
   - WP-CLI `SAVEQUERIES` profiling of `front-page.php` recorded `1053.29 ms` PHP execution time, `274` SQL queries, and `227.18 ms` SQL time, caused by repeated `pousta_settings_schema()` construction (~35 times per request inside `pousta_get_settings()`), per-card `wp_get_object_terms()` lookups, unprimed product variation/image caches, and duplicate `pousta_recommend_eligible()` calls during card rendering.
4. **P12-06 — Video Integrity Verification Cost:**
   - `inc/home.php` calls `pousta_video_attestation()` using `hash_file('sha256', ...)`. Even when video approval was unverified/absent, `pousta_accessible_video()` invoked hashing before short-circuiting.
5. **Blank Desktop Image Investigation (`1280-home-magazine.png`, `1280-article-related.png`):**
   - Pre-optimization Edge DOM inspection (`before.json` `blankImageDiagnosis`) established that all four `#magazine` posts (`IDs 62, 61, 60, 59`) had valid attachments (`p07c01-8`..`p07c01-5`); before and immediately after `scrollIntoViewIfNeeded()`, `p07c01-8` (`loading="lazy"`) reported `complete: false, naturalWidth: 0`, then resolved to `complete: true, naturalWidth: 592` (`592, 368, 368, 368` total) once image loading completed. On `?p=62`, `.editorial-grid` (`p07c01-4-768x513.jpg`) loaded with `complete: true, naturalWidth: 768`.
   - **Root cause:** Premature screenshot capture in P12-B3 before native `loading="lazy"` images finished fetching/decoding after scroll — not invalid attachment metadata, CSS sizing, or broken lazy loading. Lazy loading was preserved globally.

## 3. Changes Applied (Exact Files)

- `functions.php`: Disabled WordPress core emoji script/styles (`print_emoji_detection_script`, `print_emoji_styles`); removed global `pousta-catalog` enqueue; added `pousta_head_assets()` on `wp_head` priority 2 to preload local `assets/fonts/YekanBakh-Regular.woff`; applied `strategy => 'defer'` and `in_footer => true` to `pousta-drawers`.
- `inc/catalog.php`: Added `pousta_catalog_assets()` to enqueue `assets/css/catalog.css` only when `pousta_is_catalog_view()`; added `pousta_catalog_prime()` on `woocommerce_before_shop_loop` priority 1 (`update_object_term_cache( $ids, 'product' )`).
- `inc/admin/settings.php`: Replaced `pousta_settings_schema()` call inside `pousta_get_settings()` with a static allowlist array of valid group keys.
- `inc/home.php` & `front-page.php`: Added `strategy => 'defer'` (`in_footer => true`) to `pousta-home` and `pousta-quiz`; skipped `pousta_video_attestation()` inside `pousta_accessible_video()` when `empty( $media['video_verified'] ) || '' === $attestation` while retaining full `hash_file('sha256', ...)` and fail-closed revocation whenever verified/attested; added `pousta_home_prime_products()` and `$verified` flag in `pousta_home_cards()` passed from `front-page.php` to eliminate per-card term/variation/image queries and duplicate eligibility checks.
- `inc/routine.php`, `inc/wishlist.php`, `inc/account.php`, `inc/product.php`, `inc/storefront.php`: Added `strategy => 'defer'` and `in_footer => true` to theme scripts while preserving dependencies and global availability of shared drawers/controls.
- `inc/editorial.php` & `single-post.php`: Added `$image_attrs` argument to `pousta_editorial_card()` and applied `loading="lazy"` to below-fold related-article cards in `single-post.php`.
- `tests/p12c-measure.js` & `tests/p12c-regressions.js`: Added reproducible cold-load baseline/verification harness and focused functional regression script.

## 4. Comparable Before/After Measurements (3-Sample Medians)

| Route | Viewport | Requests | Transferred Bytes | Encoded Bytes | JS Reqs / Bytes | CSS Reqs / Bytes | TTFB (ms) | LCP (ms) | CLS |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `home` | 390 | 47 -> 46 | 1,129,237 -> 1,124,494 | 1,112,440 -> 1,108,018 | 14 (201,140) -> 13 (178,603) | 11 (174,689) -> 10 (170,271) | 839.7 -> 662 | 1008 -> 812 | 0.0211 -> 0.0158 |
| `home` | 1280 | 47 -> 45 | 1,246,093 -> 1,215,389 | 1,229,295 -> 1,199,231 | 14 (201,139) -> 13 (178,604) | 11 (174,690) -> 10 (170,271) | 641.9 -> 498.8 | 788 -> 640 | 0.0125 -> 0.0112 |
| `shop` | 390 | 36 -> 35 | 790,885 -> 764,691 | 777,605 -> 751,734 | 12 (195,406) -> 11 (172,870) | 9 (153,381) -> 9 (153,381) | 437.9 -> 317.8 | 588 -> 444 | 0.0017 -> 0.0002 |
| `shop` | 1280 | 36 -> 35 | 833,994 -> 807,799 | 820,707 -> 794,836 | 12 (195,406) -> 11 (172,870) | 9 (153,381) -> 9 (153,381) | 453.6 -> 324.1 | 592 -> 444 | 0.0014 -> 0.0002 |
| `product` | 390 | 37 -> 35 | 814,588 -> 783,859 | 800,803 -> 770,714 | 18 (264,869) -> 17 (242,333) | 11 (161,007) -> 10 (156,589) | 458.5 -> 345.4 | 620 -> 476 | 0.0045 -> 0.0021 |
| `product` | 1280 | 37 -> 35 | 814,589 -> 783,859 | 800,803 -> 770,714 | 18 (264,870) -> 17 (242,333) | 11 (161,007) -> 10 (156,589) | 430.2 -> 346.7 | 584 -> 460 | 0.0038 -> 0.0017 |
| `magazine` | 390 | 38 -> 36 | 892,085 -> 861,380 | 878,163 -> 848,099 | 14 (201,139) -> 13 (178,603) | 12 (179,622) -> 11 (175,204) | 354.8 -> 265.2 | 524 -> 376 | 0.0247 -> 0.0262 |
| `magazine` | 1280 | 38 -> 36 | 968,925 -> 938,220 | 955,003 -> 924,939 | 14 (201,140) -> 13 (178,603) | 12 (179,622) -> 11 (175,204) | 272.8 -> 264.7 | 396 -> 372 | 0.0013 -> 0.0005 |
| `article` | 390 | 30 -> 28 | 749,085 -> 718,340 | 737,512 -> 707,407 | 12 (195,406) -> 11 (172,870) | 10 (158,314) -> 9 (153,896) | 250.3 -> 253.6 | 600 -> 620 | 0.0193 -> 0.0003 |
| `article` | 1280 | 30 -> 28 | 767,982 -> 726,137 | 756,409 -> 715,204 | 12 (195,406) -> 11 (172,870) | 10 (158,314) -> 9 (153,896) | 244.5 -> 248.6 | 584 -> 612 | 0.0055 -> 0.0003 |
| `cartEmpty` | 390 | 89 -> 87 | 4,528,345 -> 4,497,580 | 4,497,660 -> 4,467,534 | 67 (3,543,324) -> 66 (3,520,790) | 14 (317,739) -> 13 (313,320) | 299.4 -> 425.3 | 756 -> 1004 | 0.0819 -> 0.0818 |
| `cartEmpty` | 1280 | 89 -> 87 | 4,528,345 -> 4,497,579 | 4,497,660 -> 4,467,534 | 67 (3,543,324) -> 66 (3,520,789) | 14 (317,739) -> 13 (313,320) | 308.8 -> 368.5 | 812 -> 864 | 0.0897 -> 0.0889 |
| `cartPopulated` | 390 | 90 -> 88 | 4,549,996 -> 4,519,230 | 4,518,911 -> 4,488,785 | 67 (3,543,326) -> 66 (3,520,790) | 14 (317,738) -> 13 (313,320) | 325.6 -> 368 | 884 -> 948 | 0.0691 -> 0.069 |
| `cartPopulated` | 1280 | 90 -> 88 | 4,549,996 -> 4,519,230 | 4,518,911 -> 4,488,785 | 67 (3,543,326) -> 66 (3,520,790) | 14 (317,738) -> 13 (313,320) | 344.3 -> 332.2 | 920 -> 912 | 0.0211 -> 0.0203 |
| `checkoutGuest` | 390 | 88 -> 86 | 4,242,955 -> 4,212,220 | 4,212,412 -> 4,182,317 | 19 (393,301) -> 18 (370,764) | 12 (179,376) -> 11 (174,958) | 302.2 -> 343.6 | 424 -> 468 | 0.0011 -> 0.0006 |
| `checkoutGuest` | 1280 | 88 -> 86 | 4,242,955 -> 4,212,220 | 4,212,412 -> 4,182,317 | 19 (393,300) -> 18 (370,764) | 12 (179,376) -> 11 (174,958) | 341.5 -> 311 | 456 -> 404 | 0.0018 -> 0.0006 |
| `checkoutAuthLoopback` | 390 | 95 -> 93 | 4,065,725 -> 4,035,143 | 300,493 -> 292,610 | 19 (392,657) -> 18 (370,121) | 12 (178,301) -> 11 (174,036) | 350.9 -> 380.8 | 524 -> 576 | 0.0027 -> 0.0108 |
| `checkoutAuthLoopback` | 1280 | 95 -> 93 | 4,065,725 -> 4,035,143 | 300,493 -> 292,610 | 19 (392,658) -> 18 (370,121) | 12 (178,300) -> 11 (174,036) | 321.5 -> 359.2 | 516 -> 496 | 0.1641 -> 0.1471 |

### Additional Notes on Measurements

- **WP-CLI homepage PHP/SQL profiling (`SAVEQUERIES`):** PHP execution fell from `1053.29 ms` to `684.21 ms` (`-369.08 ms`); SQL queries dropped from `274` to `252` and SQL query time dropped from `227.18 ms` to `83.80 ms` (`-143.38 ms`).
- **Measured benefit vs unchanged/noisy metrics:** Removing core emoji and scoping `catalog.css` deterministically removed 1 JS request (`~22.5 KB`) on every route and 1 CSS request (`~4.4 KB`) on every non-catalog route (`-2` requests / `~26.9-30.7 KB` transferred per route; `-1` JS request on shop). Homepage and shop TTFB/LCP improved notably (`home @390` TTFB `839.7 -> 662 ms`, LCP `1008 -> 812 ms`; `shop @390` TTFB `437.9 -> 317.8 ms`, LCP `588 -> 444 ms`). No latency improvement was established on `cartEmpty`, `cartPopulated`, `checkoutGuest`, or `checkoutAuthLoopback`, where native WooCommerce dependencies dominate and unthrottled local WAMP TTFB fluctuates.
- **External origins and errors:** All 9 routes at both viewports had `externalOrigins: []`. All 8 live WAMP routes had `errorsCount: 0`. `checkoutAuthLoopback` recorded `errorsCount: 9` (3/sample across 3 samples) and `0` subresource `encodedBytes` in both baseline and after runs due to the cross-port PHP built-in loopback test server (`p09-http-router.php` lacks WAMP's `/favicon.ico` and `Timing-Allow-Origin`).
- **Fonts:** Only two local `YekanBakh` `.woff` weights (`Regular` and `Bold`, `79,856 B` total transferred) were requested; no unused weights or remote font requests exist.

## 5. Outcomes on Specific Investigations

- **P12-05 (WooCommerce asset overhead):** Retained all WooCommerce Cart Block (`66` scripts / `~3.52 MB`) and Classic Checkout (`18` scripts + Store API / WC prefetch hints) dependencies, Store API integrations, variation scripts and payment/shipping integrations without custom cart/checkout replacements or dependency-breaking dequeues. Only demonstrably unused theme/core assets (`catalog.css` off catalog routes and WP emoji) were removed.
- **P12-06 (Video integrity cost):** Measured `pousta_video_attestation()` on local `12.36 MB` video `ID 24` with a disposable attested WebVTT attachment: median `55.21 ms` across 5 samples (`55.03`, `55.04`, `55.21`, `57.99`, `61.09 ms`). Verified unverified state skips hashing completely (rendering empty output), attested state renders `<video controls preload="metadata">` + `<track kind="captions">` (no pre-interaction video download), and tampered WebVTT triggers `pousta_video_revoked` and stays hidden fail-closed. Retained full SHA-256 verification whenever approved/attested rather than weakening integrity with `mtime` or stale caches.
- **Blank-image diagnosis:** Verified fixed by waiting for lazy-load completion; verified captures `1280-home-magazine-verified.png` and `1280-article-related-verified.png` are included in `C:\Users\mmhhs\.codex\pousta-p12c-review-final.zip`.

## 6. Focused Functional Regression Results (`tests/p12c-regressions.js` + WP-CLI)

- Homepage hero, local YekanBakh fonts, and below-fold lazy media (`#magazine`, `#our-story`, `#customer-gallery`) loaded after scrolling.
- Quiz (`#pousta-quiz`) 3-stage flow and transfer into `#pousta-routine` submission rendered `روتین صبح`.
- Shop taxonomy concern filter applied and returned native product cards.
- Simple & variable product gallery images loaded; simple and variable add-to-cart, guest wishlist toggle/drawer removal, and mini-cart item display passed.
- Populated native WooCommerce Cart Block quantity increment and disposable coupon application passed via Store API.
- Guest OTP checkout gate and `401` on unauthenticated Store API checkout verified.
- Magazine (`?pousta_journal=1`) and article (`?p=62`) related media loaded cleanly after scroll.
- Guarded simulated-OTP loopback authenticated account dashboard (`.pousta-account-hero`, `.pousta-account-tiles`) and checkout missing-shipping notice (`روش ارسال`) verified with no order, SMS, email, or payment created; disposable users, coupons and guest cart session cleaned up.
- WP-CLI video attestation verification (unverified hidden, attested render, tamper revocation) passed and restored original theme options without leaving disposable attachments.

## 7. Production Configuration Dependencies (for P13)

- Enable persistent PHP OPcache and object caching (`Redis`/`APCu`) on production hosting.
- Serve static assets with HTTP/2 or HTTP/3, Brotli/gzip compression, and long-lived immutable `Cache-Control` headers while keeping HTML/REST no-cache guarantees (`my-account`, `cart`, `checkout`, OTP, private wishlist, consultation records/receipts, customer REST responses).
- Configure WordPress `site_icon` so browsers do not fetch a `202 KB` fallback `/favicon.ico`, and optimize/compress owner-supplied product and editorial media as final assets are approved.
- Note WooCommerce Blocks Cart footprint (`~3.52 MB` uncached transfer / `66` JS files, cached after first visit in production) and classic `[woocommerce_checkout]` vs Cart Block prefetch behavior as a measured WooCommerce baseline limitation.
