# P01 proposed settings dictionary — draft

## P03 native catalog starter (in progress)

Native WC `product_brand` is reused. The private development site initially had no global attributes and only its default category. Explicit setup uses WC attribute APIs and WP term APIs, never product assignment or deletion. Created attributes may require a subsequent request before their taxonomies can accept terms. A same-name/different-slug term, differing label, incompatible attribute type or API error is surfaced; existing values are not overwritten. Empty or missing terms mean unknown, not a claim of suitability.

| Attribute slug | Persian label | Meaning and initial terms | Cardinality and use |
|---|---|---|---|
| size | اندازه | Explicit product volume/weight with units; no invented terms | one or more; native variations and filtering where appropriate |
| skin-type | نوع پوست | normal, dry, oily, combination, suitable-all | multiple where explicitly supported; filter |
| skin-concern | نیاز پوست | Shopping preferences; no diagnostic claims or preseeded terms | multiple; filter |
| active-ingredient | ماده مؤثر | Product-supported ingredients only; initially no terms | multiple; filter |
| routine-step | مرحله روتین | cleanser, moisturizer, sunscreen | multiple when supported; filter |
| time-of-use | زمان استفاده | am, pm, both | one or more only when supported; future routine/filter |
| origin | کشور مبدأ | Actual origin only; initially no terms | usually one; filter |

Starter product-type category slugs: `sunscreen` ضدآفتاب, `cleansers` شوینده صورت, `serums` سرم و محصولات مراقبتی, `moisturizers` آبرسان و مرطوب‌کننده, `toners` تونر, `eye-care` مراقبت دور چشم, `masks` ماسک صورت, `lip-body` مراقبت لب و بدن. These are separate from attribute filters. Attribute taxonomy names have WooCommerce's `pa_` prefix; stored term slugs are stable English identifiers. No products, prices or claims are seeded.

Private WAMP integration on 2026-12-11 used the same reconciliation function called by the administrator action: three WP-CLI requests, first creating seven attributes and eight categories, second creating deferred terms, third confirming no reported changes. Attribute IDs 1–7 and new category IDs 16–23 remained stable across all three; default category 15 was retained. Theme `ipsum` was restored. Setup remains intentionally on the local site. This is not yet a test of the administrator action, conflicts, individual term IDs or variations.

All keys below are proposed for review, not existing options. Use native `custom_logo` and `site_icon` as the sole logo/icon authority. Grouped versioned options use capability `manage_options`, Settings API/nonce and non-autoloaded storage for potentially large content. Empty default means optional output hidden; unknown product/media/term IDs are discarded or shown as unset in admin, never substituted with fake content. Repeaters have proposed caps to be confirmed against real content. All output is escaped in context; URLs allow only intended safe schemes and internal destinations where required.

| Proposed group.key | Type / maximum / default | Validation and consumer |
|---|---|---|
| identity.logotype_id | attachment ID / 1 / 0 | existing image, approved alt; header/footer |
| identity.tagline | plain text / 120 chars / empty | sanitize text; header/about |
| announcement.enabled,text,url | bool, text 180, URL / false, empty | safe link; announcement bar |
| hero.slides | ordered repeater ≤ 6 / [] | desktop/mobile image IDs, alt ≤ 160, title ≤ 120, body ≤ 240, CTA ≤ 50, URL, enabled; omit incomplete slides |
| promotion.slots | slot map ≤ 8 / [] | image ID, alt, title ≤ 120, CTA ≤ 50, safe URL, enabled; homepage |
| merchandising.featured,expert | WC product ID lists ≤ 24 each / [] | existing visible products, deduplicate; shelves |
| seasonal.content,products | text/media fields + WC IDs ≤ 24 / empty | safe link, existing attachments/products; seasonal section |
| merchandising.featured_brand | brand term ID / 0 | verify native product_brand term; brand section |
| media.before_after,gallery | attachment pair/list ≤ 24 / [] | existing authorized images, alt/caption ≤ 200, no unsupported result claims |
| media.video,poster | local video and image IDs / 0 | check MIME, approved media, dimensions/captions; education section |
| contact.details | text fields / empty | phone, working hours, address, validated social links; support/about/consultation |
| footer.content,badges | text ≤ 500 and image/link list ≤ 12 / empty | safe links, approved local media; no arbitrary executable markup |
| about.intro,team | sanitized text and repeater ≤ 20 / empty | names/roles/bios, existing image IDs and alt; about/home |
| faq.items | question/answer repeater ≤ 30 / [] | plain text, proposed 200/1200 char limits; FAQ |
| sections.enabled | fixed allowlisted optional section booleans / false when unconfigured | no arbitrary order; essential nav/checkout unaffected |
| chat.enabled,mount | bool and allowlisted registered integration ID / false, empty | no arbitrary shortcode or HTML; disabled until a real plugin is explicitly approved |

Proposed limits are implementation review points, not owner-approved content constraints. Check URLs, references and MIME on save and render; increment schema version and migrate non-destructively. Do not add settings for excluded features, duplicate WC currency/payment/shipping settings or expose colors, fonts, layout, arbitrary code or drag-and-drop. Specific provider secrets stay outside public source and normal content fields. See `docs/architecture.md` for product attributes and `docs/feature-contracts.md` for private records.
