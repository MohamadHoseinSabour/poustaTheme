# Changelog

All notable changes to the Pousta theme are documented here.

## [1.0.0] - 2026-12-27

### Added
- Native MeliPayamak transactional/pattern SMS integration (`inc/sms-melipayamak.php`, `inc/sms-events.php`, `inc/admin/sms-screen.php`):
  - Supports both Console Shared REST API (`console.melipayamak.com/api/send/shared/{token}`) and Classic `BaseServiceNumber` (`rest.payamak-panel.com/api/SendSMS/BaseServiceNumber`).
  - Wired to OTP login/registration (`pousta_otp_deliver()`), all core WooCommerce order status changes (HPOS-safe CRUD + duplicate suppression), customer notes, admin order/consultation alerts, and logged-in abandoned-cart reminders (15-min WP-Cron).
  - Ready-to-register Persian pattern texts with sequential `{0}`, `{1}`, `{2}` placeholders and copy buttons inside `تنظیمات پوستا > پیامک (ملی‌پیامک)`.
  - Safe fallback display name (default: `دوست گرامی`) for phone-only/OTP users without a stored name; masked delivery logs (no OTP codes or full phone numbers).
- Lightweight native SEO module (`inc/seo.php`): canonical tags, meta descriptions, local Open Graph / Twitter metadata, `Organization`/`WebSite`/`BreadcrumbList` JSON-LD, `noindex, follow` on filtered/search/private views, clean sitemap exclusions, and automatic yield to Yoast/Rank Math/AIOSEO/SEOPress.
- Clean English routes: `/journal/` and `/journal/page/{n}/` rewrite rules with `301` redirect from `/?pousta_journal=1`; `/about/` template wrapper with `301` redirect from `/pousta-about/`.
- Release checklist (`docs/release-checklist.md`) for Duplicator migration and live Lighthouse MCP optimization.
- P13 unit test suite (`tests/p13-melipayamak.php`).

### Changed
- Stabilized and polished storefront UI changes (hierarchical category drawer, mobile bottom-nav notched surface, accordion mobile footer, routine modal layout, refined product cards, best-sellers fallback with curated picks, client-only recently viewed shelf).
- Removed synthetic duplicate DOM clones (`$fill_to = 8`) from homepage product shelves for lighter DOM and cleaner SEO/Lighthouse performance.
- Added `decoding="async"` alongside `loading="eager"` and `fetchpriority="high"` on the hero LCP image.
- Updated local WordPress site URLs, permalinks (`/%postname%/`), page/category/demo slugs to standard English, added concise Persian SEO descriptions to all active `product_cat` and blog `category` terms, removed leftover P10 test records, drafted default WP boilerplate items, and deactivated `persian-woocommerce-sms` to prevent duplicate SMS delivery.

## [0.1.0] - 2026-12-26
- Completed Phases P00–P12 local MVP foundation, catalog, product, homepage, cart/checkout, OTP account/wishlist, editorial/consultation, quiz/routine, and quality audit.
