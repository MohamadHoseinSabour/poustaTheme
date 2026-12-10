# P01 proposed settings dictionary — draft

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
