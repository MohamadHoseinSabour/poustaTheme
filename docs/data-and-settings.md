# P01 proposed settings dictionary — draft

P12-B1 hero slides retain their existing image, heading, body, primary CTA and URL. Optional `eyebrow`, `accent` (an exact substring of the heading), `photo_label`, `secondary_cta` and `secondary_url` can be set per slide; empty fields render no invented text or link. Secondary URLs use the existing bounded native sanitization. Existing slide values are not modified automatically.

## P03 native catalog starter (in progress)

Native WC `product_brand` is reused. The private development site initially had no global attributes and only its default category. Explicit setup uses WC attribute APIs and WP term APIs, never product assignment or deletion. Created attributes may require a subsequent request before their taxonomies can accept terms. A same-name/different-slug term, differing label, incompatible attribute type or API error is surfaced; existing values are not overwritten. Empty or missing terms mean unknown, not a claim of suitability.

| Attribute slug | Persian label | Meaning and initial terms | Cardinality and use |
|---|---|---|---|
| size | حجم و وزن (existing local label «اندازه» preserved) | Explicit product volume/weight with units | one or more; native variations and filtering where appropriate |
| skin-type | نوع پوست | normal, dry, oily, combination, suitable-all | multiple where explicitly supported; filter |
| skin-concern | نیاز پوست | Shopping preferences; hydration, oil-control, barrier-care; not diagnostic claims | multiple; filter |
| active-ingredient | ماده مؤثر | Product-supported ingredients only; initially no terms | multiple; filter |
| routine-step | مرحله روتین | cleanser, moisturizer, sunscreen | multiple when supported; filter |
| time-of-use | زمان استفاده | am, pm, both | one or more only when supported; future routine/filter |
| origin | کشور مبدأ | Actual origin only; initially no terms | usually one; filter |

Starter product-type category slugs: `sunscreen` ضدآفتاب, `cleansers` شوینده صورت, `serums` سرم و محصولات مراقبتی, `moisturizers` آبرسان و مرطوب‌کننده, `toners` تونر, `eye-care` مراقبت دور چشم, `masks` ماسک صورت, `lip-body` مراقبت لب و بدن. These are separate from attribute filters. Attribute taxonomy names have WooCommerce's `pa_` prefix; stored term slugs are stable English identifiers. No products, prices or claims are seeded.

Private WAMP integration on 2026-12-11 used the same reconciliation function called by the administrator action: three WP-CLI requests, first creating seven attributes and eight categories, second creating deferred terms, third confirming no reported changes. Attribute IDs 1–7 and new category IDs 16–23 remained stable across all three; default category 15 was retained. Theme `ipsum` was restored. Setup remains intentionally on the local site. This is not yet a test of the administrator action, conflicts, individual term IDs or variations.

The settings schema is version 1 in `inc/admin/settings.php`: each group is a separate Settings API option, and the accessor `pousta_get_settings()` enforces disabled unapproved chat and filters non-public product selections. Future schema changes require a reviewed non-destructive migration; never wipe saved options. Use native `custom_logo` and `site_icon` as the sole logo/icon authority. Empty defaults mean optional output hidden. Controls and verification still require independent review; actual field names are defined by the schema, while the following table summarizes their purpose.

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

## Persistent private development demo

On local `http://localhost/wp5`, explicitly invoked `tests/pousta-demo-provision.php` produced 24 tagged products (4 variable, 6 discounted, 2 out of stock, all 8 categories), 6 fictional brands, 6 tagged posts across 4 tagged categories, 3 photographs and 2 educational videos, plus 3 hero slides, 4 banners, 3 clearly fictional team profiles and 8 FAQs. No demo reviews, real orders or real identities were created. Products and copy explicitly say they are samples; photographs are conceptual, not actual product packshots. A second invocation returned the same IDs. All media are local uploads; `.private/demo-media/` is ignored and is not part of Git. Active theme at the start and end of this work was `poustaTheme`.

Media attribution is stored in each attachment; any future frontend displaying CC BY/CC BY-SA photos must visibly provide author, source, license link and modification status. Existing demo video posts already display their credits. Sources:

- stux, [Cream in round container](https://commons.wikimedia.org/wiki/File:Cream_in_round_container.jpg), [CC0](https://creativecommons.org/publicdomain/zero/1.0/).
- Shixart1985, [serum photograph](https://commons.wikimedia.org/wiki/File:Woman_applying_serum_on_her_face_closeup.jpg) and [cream photograph](https://commons.wikimedia.org/wiki/File:Woman_applying_cream_on_her_arm_in_a_bathroom.jpg), [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/); resized by Wikimedia thumbnail service.
- Ewoud fotografie, [sunscreen video](https://commons.wikimedia.org/wiki/File:(Full-spectrum-_Ultraviolet)_-_Applying_sunscreen_-_Kolari_Vision_UV_bandpass.webm), [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/), unchanged.
- Ilya at Simpleshow Foundation, [sunburn video](https://commons.wikimedia.org/wiki/File:Simpleshow-foundation_Why_does_sunburn_hurt_.webm), [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/), unchanged; English-language demo material.

Run provisioning only on authorized localhost after supplying the documented files under ignored `.private/demo-media/`: `$env:POUSTA_DEMO_ALLOW='local-development'; wp --path=<local-root> --user=<administrator> eval-file tests/pousta-demo-provision.php`. It skips existing tagged records and never replaces existing option groups. For removal preview, run `tests/pousta-demo-remove.php` with the same environment variable; actual removal additionally requires `POUSTA_DEMO_REMOVE=1`. It deletes only tagged demo posts/products and unchanged demo-owned settings, and empty tagged terms. It deliberately preserves media for manual dependency review, because owner content may reference it; inspect tagged attachment IDs in the preview and remove only confirmed-unused demo attachments through WordPress. The removal path has been previewed, not executed against the persistent data.

P04 adds two clearly conceptual licensed photos by Shixart1985, both [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/) and resized by Wikimedia: [facial mask](https://commons.wikimedia.org/wiki/File:Cucumber_slices_placed_beside_a_green_facial_mask_and_a_skincare_applicator_on_a_light_pink_background.jpg) and [skincare jar](https://commons.wikimedia.org/wiki/File:Person_holding_an_open_jar_of_natural_skincare_product_in_a_cozy_setting_during_daylight.jpg). `tests/p04-demo-enrich.php` is an explicit local-only operation; it imports each once, changes only tagged sample products still referencing the expected original demo image, and leaves owner-modified images untouched. Local media IDs 81 and 82 were added; six tagged sample images were changed and a repeat changed none. The same script improved the titles and short descriptions of those six samples only when both original values matched; its repeat renamed none. The photographs are illustrative, not exact packshots. Attachment attribution appears in reusable cards and is reachable in the footer on native WC views showing tagged demo product/cart images. Do not remove persistent demo data as test cleanup.


## P05 demo catalog enrichment

Only explicit localhost WP-CLI execution with `POUSTA_DEMO_ALLOW=local-development` runs `tests/p05-demo-classify.php` and `tests/p05-demo-media.php`. Classification added hypothetical examples to previously empty skin type, concern, active ingredient, routine step and time attributes of twelve uniquely tagged demo products; existing attributes, variation definitions and all untagged products are preserved. New ingredient/routine/time terms have demo slugs, labels and term metadata; the skin type and concern terms are existing approved terms, resolved by slug. These are demonstration shopping classifications, not claims about real formulations or clinical efficacy. The second run changed zero products. Size remains the existing variable attribute and unknown origin is not invented.

Four conceptual, resized photographs by Shixart1985, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/), were imported into the local Media Library and applied only to twelve tagged products still pointing at their expected prior demo image. They are not photographs of the represented items: [cream application](https://commons.wikimedia.org/wiki/File:Person_applies_cream_for_skin_from_a_jar_closeup.jpg), [cream jar](https://commons.wikimedia.org/wiki/File:People_open_a_jar_of_cream_and_apply_skincare_indoors_during_the_day.jpg), [cosmetic bag](https://commons.wikimedia.org/wiki/File:Clear_cosmetic_bag_organized_with_various_beauty_products_and_tools_on_a_soft_pink_background.jpg), and [skincare objects](https://commons.wikimedia.org/wiki/File:Skin_care_products_displayed_on_a_light_pink_background_with_a_spoonful_of_powder_near_jars.jpg). Attribution and modification status are stored on attachments and presented in the page-level footer credit list for the actual current product images. The originals and thumbnails stay outside Git. Re-running each step changed zero products; persistent data are not test fixtures.


## P06 coherent demo product detail

Explicit local-only `tests/p06-demo-correct.php` checks unique `_pousta_demo_key`, expected category and exact P05-generated term values before replacing routine attributes: products 1–3 use canonical `sunscreen`/`am`, 4–6 `cleanser`/`both`, 10–12 `moisturizer`/`both`, and 7–9 have the obsolete cyclic routine/time attributes removed as unknown. Only exact P05-generated values for product 5 concern and product 10 skin were corrected to create one fictional dry/hydration sample across basic steps. Existing variation attributes and other administrator changes remain untouched. The `_pousta_p06_routine_reviewed` marker prevents the older P05 demo script from reintroducing obsolete tags. Obsolete tagged terms remain unused and were not deleted.

Products 25 and 42 received small galleries and truthful sample descriptions only if their previous image/gallery/text matched expected demo values; variations 26/27 received existing licensed image IDs only when their own image was empty. No new downloads or binaries; existing CC BY 2.0 attachments and attribution are described above. These are conceptual photographs, not actual product packaging. Re-running P06 and P05 scripts changed zero; persistent demo records remain.


## P07 homepage demo enrichment

`tests/p07-demo-enrich.php` requires explicit localhost WP-CLI and `POUSTA_DEMO_ALLOW=local-development`. It changes hero, promotion and seasonal settings only if the complete group matches its existing `_pousta_demo_settings` ownership hash and advances the registry hash after changes. Existing saved false/empty values in any non-demo or changed group are preserved; the sections group was created only because the option did not exist and is registered for the existing safe demo removal workflow. Three hero slides and four promotions use different already licensed local CC BY 2.0 attachments; there are no new media downloads. Six tagged demo articles received a short excerpt and existing licensed conceptual thumbnail only when original content/empty excerpt and prior image matched. Three tagged toner products received distinct illustrative titles, descriptions and existing conceptual images only when their known demo values matched. IDs and persistent records remain. Repeating the script changed no settings, articles or products.

Existing captions/credits remain attachment metadata; the home footer gathers the images and local video actually used. Before/after media are shown only when both attachment consent-verification metadata values are `1` and a caption is configured; demo data do not meet this condition. Local educational video is preloaded `none` with a visible title and license/source; a timed caption track was not supplied and is a remaining content/accessibility limitation.

## P07 correction: homepage content and licensed demo

The native `homepage` group adds bounded `benefits` (up to four text entries), `shopping`, `consultation`, `support` and `video_text` (a complete, verified text alternative). Existing groups are not migrated or overwritten. The four newly exposed toggles for previously unconditional sections default on when absent; explicit saved false is honored. Video stays hidden until a verified text alternative is supplied; merely entering a title is insufficient.

Correction 02 adds optional `homepage.story_image` and `homepage.institute_image`. The explicit `tests/p07c02-demo.php` reuses two existing licensed conceptual attachments only when that complete group still matches its demo-ownership hash and each field is empty; it does not overwrite administrator content. The demo images are illustrative, not the actual institute. Repeat returned no changes. The video is now unconditionally omitted pending the P10 and release verification gate; a nonempty field does not prove accessibility.

Explicit `tests/p07c01-demo.php` is restricted to localhost and `POUSTA_DEMO_ALLOW=local-development`. It creates one tagged simple purchasable demonstration set, imports eight local images recorded in `tests/p07c01-media.json` (all Shixart1985, CC BY 2.0; Wikimedia resized thumbnails), and changes demo-owned settings only while the ownership hash matches. Some sources were already present as separate uploads. Six article and eight product thumbnails change only from the exact previous demo thumbnails; re-run changed no data. The fictional institute, service copy and images make no actual business guarantees or clinical claims. Media binaries remain ignored; attachment credits include author, source and license. Demo persists and is removable through the existing tagged cleanup workflow, after media dependency review.
