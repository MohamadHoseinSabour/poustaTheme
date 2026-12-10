# P01 architecture — draft, not implementation authorization

## Decisions and boundaries

| Decision | Status / reason | Owner phase / review |
|---|---|---|
| Classic theme, native PHP templates, modular CSS and vanilla JS, all project logic in theme | APPROVED by contract; inactive theme makes behavior unavailable while data persists | P02–P11 |
| `pousta` text domain/prefix; `Pousta` namespace where useful | APPROVED; English identifiers | P02 |
| Prefer WP/WC hooks, standard lifecycle and APIs; WC CRUD for orders | APPROVED; preserve extensions and HPOS | P02/P08/P12 |
| Classic WC shortcode checkout and hooks | PROPOSED; closer to supplied classic reference, but installed gateway/extension compatibility must be tested before selection | P08 reviewer |
| Consultation private CPT/meta vs dedicated table | PROPOSED private CPT for minimal scope; validate bounded search and append-only history before acceptance, choose table if measurements require it | P10 reviewer |
| Checkout email policy and gateway requirements | DEFERRED; do not fabricate deliverable emails | P08/P09 owner |
| Font public redistribution, media rights and exact supported version matrix | DEFERRED; no binaries in public Git | P02/P13 owner |

## Minimal structure and flow

P02 creates the actual activatable classic theme: `style.css`, `functions.php` bootstrap, `index.php`, then template hierarchy files as owning phases require. `inc/` holds prefixed modules when needed; `template-parts/` holds reusable components; `assets/css`, `assets/js`, local `assets/fonts` and `languages` support presentation. Avoid folders/services until used. One shared product card, price presentation, bounded recommendation/query logic, token set and accessible overlay behavior. Enqueue conditionally with versions, local assets only. Keep `wp_head`, `wp_footer`, `wp_body_open`, translations and native admin login/recovery. WC-inactive fallback must avoid fatal errors and show an admin notice.

| Route/state | Native boundary / proposed presentation | Phase |
|---|---|---|
| home | `front-page.php`; settings, WC and WP data | P07 |
| shop, taxonomy and search | WP hierarchy/WC archive hooks and bounded query; filters in URL | P05 |
| product | WC single product hooks; minimum versioned override only when justified | P06 |
| cart, checkout, thank-you, order-pay/retry | separate native WC pages and endpoints; retain notices, hooks and extensions | P08/P09 |
| account/orders/address/downloads | WC account endpoints, admin login remains native; customer OTP and wishlist | P09 |
| blog/archive/article/about/contact | WP posts, taxonomy, comments and page templates | P10 |
| search empty, 404, loading/errors, policy pages | native routes and consistent shared presentation | owning feature/P10 |

Installed observations: WordPress 7.2, WooCommerce 10.5.2, PHP CLI and reported web PHP 8.2.29; broader support is NOT VERIFIED. Local `product_brand` taxonomy exists; global WC attributes list was empty in read-only WP-CLI inspection. Do not claim terms exist or create duplicate brands. Template source versions observed in P00: cart 10.1.0, checkout 9.4.0. Recheck installed files before any override.

## Provisional product dictionary (P03)

Use native WC name, descriptions, price/sale dates, stock, SKU, image/gallery, categories, type/variations, reviews and existing brand taxonomy. Proposed global attributes: `pa_size` (volume/weight, terms with explicit units; variation where applicable), `pa_skin-type`, `pa_skin-concern`, `pa_active-ingredient`, `pa_routine-step`, `pa_time-of-use` (AM/PM/both), `pa_origin`; term IDs/slugs, not translated labels, drive behavior. Multiple concerns/ingredients and applicable skin types can be multi-valued; size and routine step normally single per variation/product; validate P03 against actual catalog. Missing terms mean unknown, not suitability. No separate directions/warnings/ingredients/expiry/free-from/expert fields or mandatory manual related links. No taxonomy is created in P01.

Products remain WC data; posts/comments/authors/menus/media remain WP data; cart, customer, tax, coupon, shipping, payment and orders remain native WC/extension data. Local currency option IRR is observed, not a conversion rule. Use bounded query sizes, prepared/native query APIs, URL allowlists and stable pagination; public derived caches require invalidation on product changes, never cache private sessions or OTP. Synthetic fixtures only in later authorized testing; do not seed now.
