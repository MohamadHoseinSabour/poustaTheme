# P01 reference map — preliminary

P12-B2: private `pousta-p12b2-review-final.zip` maps `_7` category rail and product grid to native shop and filters; `_6` gallery to actual simple/variable product; `_5` cart row to native cart, mini-cart and separate checkout; `_8` quiz/routine/drawers to actual accessible flows. External reference images were blocked. Native checkout/OTP, taxonomy filters, persistent wishlist and real WC prices are deliberate adaptations; approved photography/copy remain owner dependencies. B3/D and all production gates remain open.

P12-B1 correction 01: **implemented** — demo hero controls, heading actions, differentiated local category fallback icons, recent-product split feature, real-term and price-based discovery previews, seasonal banner, lead magazine article and service links. **Intentionally adapted** — selectors reload a bounded native preview and retain catalog links; existing WC shopping stays native. **Content-dependent** — genuine photography, team portraits, approved promotional copy, contact information and verified badges remain conditional on owner-provided data; remote reference images were blocked. **Unresolved/review** — photography and exact spacing require independent comparison; fixed navigation can cover a portion of a long mobile section capture. Gift, loyalty, newsletter and tracking remain excluded. The private correction ZIP contains 390/1280 evidence.

P12-B1: `_8` hero layout now follows the 4/3.2 mobile and 4/3 desktop image, split content, optional configured labels/CTA and real slide controls; reference-aligned promo, split story/institute, taxonomy discovery and compact quiz entry use existing data and components. Side-by-side 390/1280 captures and before views are in the private B1 package. Original remote reference images were not fetched; optional hero copy, category photographs and genuine product imagery remain owner dependencies. See the P12 audit B1 disposition for material differences and preserved exclusions.

P12-A working audit maps `_1` to about/contact, `_2` article, `_3` magazine, `_4` account, `_5` cart/checkout, `_6` product, `_7` shop and `_8` homepage. Public 390/1280 Edge captures and preliminary evidence are recorded in `docs/reports/phase-12-a-audit.md`; authenticated views and complete visual comparison remain open. Prototype claims are not verified production content.

P12-A continuation: `_1`, `_2` and `_6` comparisons expose reused illustrative demo media across different contexts; `_3` shows a tall mobile filter group and oversized desktop featured image; `_5` has been compared with a populated native cart, guest OTP entry and masked, OTP-verified local customer checkout. `_4` was compared with masked customer dashboard, empty orders, addresses, profile and wishlist. The native split cart/checkout and excluded mock features remain intentional decisions, not missing-reference findings. See the audit's P12-04 and P12-08–12, including exact evidence and limits.

P10-D: `_1` mission, values and quality-process sections render only configured owner content; contact/consultation preserve the existing layout. `_2` article related products use explicitly saved native WooCommerce search selection; `_3` category/tag switches retain the other active taxonomy and search. The supplied prototype is a visual guide, not evidence of credentials, response times or product claims. Independent visual review remains required.

P10-C: the `_1` consultation fields now lead to a real guest form and private administrator workflow. Explicit consent, server validation, rate limits and private record handling replace the reference's mock submit. The existing local typography and olive styling are reused; independent visual assessment remains open.

## P10-B: about and contact

Reference `_1/code.html` provides an institute hero, authenticity steps and contact form. P10-B uses the existing story/institute/team/contact/gallery/FAQ settings in a native page, with a local demo label, responsive split sections and the shared shell. Prototype guarantees, invented expertise and mock form/success are excluded. The consultation entry remains informational until P10-C. Missing or unverified video captions and media-specific alternative keep the video hidden; synthetic fixture HTML checks do not verify the actual video's accessibility. Taste layout checks reported alignment/spill findings; independent visual review remains open.

## P08: split native cart and checkout

Reference `_5/code.html` combines product rows, coupon, customer fields, shipping/payment and order summary. P08 retains cart rows, quantities, coupon and WC totals on the native Cart Block page; the classic WC checkout has native address, shipping, payment, order review, notices and separate confirmation endpoints. The mock gift fee, hardcoded gateway/shipping prices and fabricated success message are excluded. No owner page content or page ID was replaced. The visual reference was inspected at source level; earlier private screenshots remain available. Confirmed live external provider compatibility and final visual approval remain release gates.

Status: IN PROGRESS. Static extraction only; dispositions, data sources, copy, interactions, visual verification and other pages remain to be completed. Original inputs stay private.

Read-only Playwright/Edge smoke on all nine local files at 390×900 and 1280×900 intercepted and aborted HTTP(S). All 18 DOM loads succeeded; `documentElement.scrollWidth > innerWidth` was false in each. The homepage had 39 DOM `section` elements at both widths. Remote asset requests were blocked (0–24 per load); missing imagery affects rendering. This automated DOM smoke is not visual comparison, interaction validation or proof of reference fidelity.

Subsequently, the top viewport of `_8` was inspected at both widths using local ignored `.private/p01-home-390.png` and `.private/p01-home-1280.png`. At 390 the hero stacks image above copy with a fixed bottom navigation; at 1280 the header/navigation spreads horizontally and the hero is two columns. Intercepted remote image requests left broken images, so imagery fidelity cannot be judged. These two viewport captures do not cover the full pages or other screens.

| Order | Source | ID | Class |
|---:|---|---|---|
| 1 | _8/code.html:1999 | `hero` | `` |
| 2 | _8/code.html:2055 | `trust-bar` | `` |
| 3 | _8/code.html:2065 | `categories` | `store-section` |
| 4 | _8/code.html:2108 | `flash-deals` | `store-section` |
| 5 | _8/code.html:2247 | `promotional-banners` | `store-section` |
| 6 | _8/code.html:2267 | `best-sellers` | `store-section` |
| 7 | _8/code.html:2401 | `popular-brands` | `store-section` |
| 8 | _8/code.html:2444 | `new-arrivals` | `store-section` |
| 9 | _8/code.html:2546 | `shop-by-concern` | `store-section chapter-break` |
| 10 | _8/code.html:2566 | `shop-by-skin` | `store-section` |
| 11 | _8/code.html:2585 | `shop-by-budget` | `store-section` |
| 12 | _8/code.html:2602 | `consultation-hub` | `store-section` |
| 13 | _8/code.html:2616 | `our-story` | `store-section chapter-break` |
| 14 | _8/code.html:2634 | `meet-the-team` | `store-section` |
| 15 | _8/code.html:2666 | `institute` | `store-section` |
| 16 | _8/code.html:2683 | `expert-picks` | `store-section` |
| 17 | _8/code.html:2776 | `seasonal-collection` | `store-section chapter-break` |
| 18 | _8/code.html:2870 | `skin-quiz` | `store-section` |
| 19 | _8/code.html:2881 | `routine-builder` | `store-section` |
| 20 | _8/code.html:2915 | `bundles` | `store-section` |
| 21 | _8/code.html:2970 | `shop-by-ingredient` | `store-section` |
| 22 | _8/code.html:3003 | `featured-brand` | `store-section` |
| 23 | _8/code.html:3101 | `trending-restocked` | `store-section` |
| 24 | _8/code.html:3196 | `gift-collection` | `store-section` |
| 25 | _8/code.html:3210 | `customer-reviews` | `store-section chapter-break` |
| 26 | _8/code.html:3226 | `before-after` | `store-section` |
| 27 | _8/code.html:3251 | `customer-gallery` | `store-section` |
| 28 | _8/code.html:3267 | `behind-scenes` | `store-section` |
| 29 | _8/code.html:3278 | `authenticity` | `store-section` |
| 30 | _8/code.html:3299 | `magazine` | `store-section chapter-break` |
| 31 | _8/code.html:3344 | `education-videos` | `store-section` |
| 32 | _8/code.html:3383 | `ingredient-guide` | `store-section` |
| 33 | _8/code.html:3396 | `social-community` | `store-section` |
| 34 | _8/code.html:3409 | `loyalty-club` | `store-section` |
| 35 | _8/code.html:3420 | `shopping-delivery` | `store-section chapter-break` |
| 36 | _8/code.html:3433 | `support-tracking` | `store-section` |
| 37 | _8/code.html:3446 | `faq` | `store-section` |
| 38 | _8/code.html:3498 | `recently-viewed` | `store-section` |
| 39 | _8/code.html:3589 | `newsletter` | `store-section` |

## Initial disposition and copy proposals

The table above is source order; the following keyed groups apply to it without changing order. P07 owns homepage composition except quiz/routine (P11) and content/consultation (P10). `MODIFY` means replace mock behavior/data and preserve approved structure; `REMOVE` means no runtime UI or hooks. Proposed copy is a hypothesis, not measured conversion. Exact editable keys and limits remain T05.

| IDs | Decision, intent and provisional Persian action | Source / settings and empty behavior |
|---|---|---|
| hero, promotional-banners | MODIFY: orient discovery; «محصولات را ببینید» | curated local media/link; hero/banners settings; hide unconfigured slide/slot |
| trust-bar, authenticity | MODIFY: explain verified assurances; «درباره اصالت کالا» | approved factual content/settings; hide unverifiable claims |
| categories, popular-brands, new-arrivals | MODIFY: product finding; «مشاهده دسته‌بندی‌ها»، «همه برندها»، «تازه‌رسیده‌ها» | actual WC taxonomies/products; hide empty lists |
| flash-deals | MODIFY: current offers; «مشاهده پیشنهادها» | actual WC sale dates/prices; hide when none; no mock countdown |
| best-sellers, expert-picks, seasonal-collection, featured-brand | MODIFY: curated discovery; «منتخب پوستا»، «مشاهده مجموعه» | WC products and curated settings; hide invalid/empty selections; no invented popularity |
| shop-by-concern, shop-by-skin, shop-by-budget, shop-by-ingredient | MODIFY: intent-based discovery; «بر اساس نیاز پوست» | global attribute terms and WC price; omit absent terms; budget thresholds proposed not facts |
| consultation-hub, our-story, meet-the-team, institute | MODIFY: human support and identity; «درخواست مشاوره»، «درباره پوستا» | approved settings/media and private consultation contract; hide absent optional profiles |
| skin-quiz, routine-builder | MODIFY: non-diagnostic discovery; «شروع آزمون»، «بررسی روتین» | P11 rule service and real WC data; explain missing slots |
| bundles | MODIFY: purchase real sets; «مشاهده مجموعه‌ها» | purchasable WC products only; hide if absent |
| trending-restocked | MODIFY: retain useful catalogue shelf; remove view-based and restock-history tabs | WC query; hide empty shelf; no invented popularity |
| gift-collection, loyalty-club, recently-viewed, newsletter | REMOVE: paid gift packaging, points, browsing history and newsletter are excluded | no settings/data/hooks |
| customer-reviews, before-after, customer-gallery, behind-scenes | MODIFY: genuine reviews and authorized media; «دیدگاه خریداران» | WC reviews or approved local media/settings; hide empty; never claim results |
| magazine, education-videos, ingredient-guide | MODIFY: education; «مطالب آموزشی» | WP posts/local approved media; omit empty; no inferred compatibility claims |
| social-community, shopping-delivery, support-tracking, faq | MODIFY: official contact/support; «راه‌های پشتیبانی» | verified contact/settings and WC order status; remove standalone tracking, hide absent optional details |

## Other reference screens — initial static inventory

| Source | Observed elements / proposed native behavior | Phase |
|---|---|---|
| `_1` #institute #authenticity #team | about, three assurance steps, name/mobile/optional question and submit: WP content/settings and private consultation record; validate consent and privacy; no fabricated claims | P10 |
| `_2` article and #sec-products #comments | heading/body, table of contents, related product cards, name/email/comment form: WP content/comments; derive TOC from actual headings, bounded real recommendations | P10 |
| `_3` archive | search, category buttons/counts, featured and recent posts/tags: WP query, taxonomy, pagination and genuine counts; empty/reset | P10 |
| `_4` #panel-dashboard/orders/downloads/addresses/profile/wishlist | native order/address/account endpoints and wishlist; remove customer password UI and custom routine PDFs while retaining legitimate WC downloads | P09 |
| `_5` cart/checkout | coupon, mock gift fee, delivery fields, hardcoded payment choices and summary: separate native WC cart/checkout, remove gift fee and fabricated gateways; retain extensions/notices | P08/P09 |
| `_6` product | gallery, variation/quantity, tabs, supplementary description and complementary cards: WC product/variation/review data; no extra product fields or guessed compatibility | P06 |
| `_7` shop | category chips, sorting and filter/product grid: real WC product query, approved attributes, links and pagination; no mock client dataset | P05 |
| `ui_ux` | palette, typography, radii, spacing and screen inventory; verify CSS values in design system | P01/P02 |

Shared components: header/footer/bottom nav and overlays P04, product card and icons P04, filters P05, product gallery/tabs P06, forms and notices through owning phase. Missing reference states include OTP, separate checkout, search/no results, 404, order confirmation, empty/error/loading, account endpoints and policy pages; there is no standalone tracking screen. Exact element-by-element mapping, proposed copy, data/setting keys and rendered inspection remain **IN PROGRESS**; no T02 completion is asserted.

Provisional category paths, subject to actual catalog and P03 review: `sunscreen` ضدآفتاب، `cleansers` شوینده، `serums` سرم، `moisturizers` آبرسان و مرطوب‌کننده، `toners` تونر، `eye-care` دور چشم، `masks` ماسک، `lip-body` لب و بدن. Skin type, concern, ingredient, price and routine are filters/curated paths, not duplicate categories; no taxonomy or inventory has been created.

## P04 shared elements (supersedes the historical preliminary status above)

Actual `_8` header/footer/card and menu/catalog/cart drawers were inspected in local Edge; shared header/footer/card/bottom-nav markup was also located in `_1`–`_7`, and the guide and `_7` were inspected. P04 maps the dark rounded header, centered identity, local search, reference order of mobile home/shop/routine/cart/account, compact card and dark footer to `header.php`, `footer.php`, `template-parts/storefront/navigation.php` and `template-parts/product/card.php`. Native routes and bounded category/brand term links replace prototype anchors/mock data. Unavailable wishlist and routine use honest dialogs. The catalog drawer exposes existing category/brand links; full product filtering/catalog belongs to P05. Cart uses WC mini-cart and its nonce-bearing native removal link with full reload. No full homepage or later feature was implemented. Original demo/reference photos were not imported from the prototype.


## P05 catalog adaptation

Private `_7/code.html` was opened in Edge at 390 and 1280 with remote prototype assets blocked, alongside source and shared guide inspection. The native catalog keeps the breadcrumb, sand heading panel, contextual category chips, real WC count/sort and two/four-column cards; an accessible filter dialog adds a missing real state. Prototype prices, promises and client-only data are not copied. Product image credits are consolidated in the footer on catalog screens. The prototype sample assets and screenshots remain private.


## P06 product reference

Private `_6` and shared `_7`/`_8` reference and guide were inspected, including `_6` rendered at 390 and 1280 with remote prototype assets blocked. Native WC 10.5.4 single-product and content templates (versions 1.6.4 and 3.6.0) remain unmodified: gallery, summary, variation, quantity, notices, tabs/reviews and metadata use their original hooks. A sand buying panel, brand, local native gallery controls, shared cards and bounded recommendation shelves adapt the reference; mock benefits, ratings, inventory and price are not copied. Native upsell/related callbacks are replaced by the automatic service; extension actions remain. The P05 catalog and real sample product screenshots remain local and ignored.


## P07 final source-order coverage

The order number below is the 39-section owner inventory; source `data-section-id` is order + 2 because the original includes announcement/header before the hero. Every optional section requires its named toggle where one exists and hides when valid data are absent. Hero/promotions/curated shelf have their own enabled/content fields. Four explicitly removed entries never render. Actual local state is shown, not an assertion that empty entries are complete business content.

| Order / source ID | Section | Decision and real data / concise copy | Local state |
|---|---|---|---|
| 01 / 03 | `hero` | MODIFY: hero.slides; fallback shop; «دیدن محصولات» | rendered |
| 02 / 04 | `trust-bar` | MODIFY: up to four truthful homepage.benefits, toggle | rendered: four demo entries |
| 03 / 05 | `categories` | KEEP: product_cat terms, native thumbnails when configured, labeled circular fallback and real shop link | rendered; local terms without thumbnails use fallback |
| 04 / 06 | `flash-deals` | MODIFY: bounded recent WC products filtered by current sale; «پیشنهادهای دارای تخفیف» | rendered |
| 05 / 07 | `promotional-banners` | MODIFY: promotion.slots enabled image/link; «پیشنهادهای منتخب» | rendered |
| 06 / 08 | `best-sellers` | MODIFY: merchandising.featured, eligible products; «منتخب پوستا» | rendered |
| 07 / 09 | `popular-brands` | MODIFY: product_brand terms; «برندهای کاتالوگ» | rendered |
| 08 / 10 | `new-arrivals` | KEEP: bounded published WC chronology; «تازه‌ترین محصولات» | rendered |
| 09 / 11 | `shop-by-concern` | KEEP: pa_skin-concern and pousta_concern; «بر اساس نیاز پوست» | rendered |
| 10 / 12 | `shop-by-skin` | KEEP: pa_skin-type and pousta_skin; «بر اساس نوع پوست» | rendered |
| 11 / 13 | `shop-by-budget` | MODIFY: median display price from up to 24 eligible recent products and WC max_price; «خرید با توجه به بودجه» | rendered |
| 12 / 14 | `consultation-hub` | DEFER-FUNCTION: homepage.consultation and optional contact.phone; no P10 form | rendered demo introduction |
| 13 / 15 | `our-story` | KEEP: contact.about; «درباره پوستا» | rendered demo |
| 14 / 16 | `meet-the-team` | KEEP: contact.team; «آشنایی با مجموعه» | rendered fictional |
| 15 / 17 | `institute` | KEEP: contact.institute; «معرفی مجموعه» | rendered demo introduction |
| 16 / 18 | `expert-picks` | MODIFY: merchandising.expert; «پیشنهادهای منتخب مجموعه» | rendered |
| 17 / 19 | `seasonal-collection` | KEEP: merchandising seasonal fields; «مشاهده مجموعه» | rendered demo |
| 18 / 20 | `skin-quiz` | DEFER-FUNCTION: P11 honest unavailable text; «آزمون شناخت پوست» | rendered shell |
| 19 / 21 | `routine-builder` | DEFER-FUNCTION: P11 honest unavailable text; «چیدمان روتین مراقبت» | rendered shell |
| 20 / 22 | `bundles` | MODIFY: native purchasable products in bundles category only; «مجموعه محصولات» | rendered: one sample bundle |
| 21 / 23 | `shop-by-ingredient` | KEEP: pa_active-ingredient and pousta_ingredient; «مواد مؤثر» | rendered |
| 22 / 24 | `featured-brand` | KEEP: merchandising.featured_brand, actual term/products; «مشاهده محصولات برند» | rendered |
| 23 / 25 | `trending-restocked` | MODIFY: bounded WC shelf and shop link; «محصولات دیگر فروشگاه»; no history or claims | rendered |
| 24 / 26 | `gift-collection` | REMOVE: excluded gift packaging/fee | removed |
| 25 / 27 | `customer-reviews` | KEEP: approved native WC review comments on public products; «دیدگاه خریداران» | hidden: none |
| 26 / 28 | `before-after` | MODIFY: configured media pairs, captions and explicit verified consent attachment metadata; «تصاویر ثبت‌شده» | hidden: none |
| 27 / 29 | `customer-gallery` | KEEP: configured media.gallery and captions; «گالری تصاویر» | rendered: licensed conceptual demo photos |
| 28 / 30 | `behind-scenes` | MODIFY: configured local gallery with explicit behind-scenes caption; «پشت صحنه» | hidden: empty |
| 29 / 31 | `authenticity` | MODIFY: configured official footer badges/links only; «پیوندهای رسمی» | hidden: empty |
| 30 / 32 | `magazine` | KEEP: published WP posts and real single-post URLs; «از مجله پوستا» | rendered |
| 31 / 33 | `education-videos` | DEFER-FUNCTION: P10 and release gate must verify captions and full media-specific text alternative; arbitrary text does not enable video | hidden |
| 32 / 34 | `ingredient-guide` | MODIFY: existing WP article; «مطالعه درباره مراقبت پوست» | rendered |
| 33 / 35 | `social-community` | KEEP: configured contact.social links; «شبکه‌های اجتماعی» | hidden: empty |
| 34 / 36 | `loyalty-club` | REMOVE: excluded points/rewards | removed |
| 35 / 37 | `shopping-delivery` | MODIFY: truthful homepage.shopping text | rendered: explicitly fictional sample |
| 36 / 38 | `support-tracking` | MODIFY: homepage.support, contact.phone or actual WC account; no tracking form | rendered: sample and native account |
| 37 / 39 | `faq` | KEEP: faq.items native details; «پرسش‌های متداول» | rendered |
| 38 / 40 | `recently-viewed` | REMOVE: excluded browsing-history widget | removed |
| 39 / 41 | `newsletter` | REMOVE: excluded email collection | removed |

Before/after attachments require `_pousta_consent_verified` = `1` on both images, factual caption and the existing enabled setting; no consent is inferred from a demo image. Consultation remains P10, quiz/routine P11. The site uses posts on the front, so the former homepage-as-magazine link is omitted; actual post links work and no reading option is changed. Native sale and budget scans are bounded to 24 recent eligible products, so very large catalogs may need an indexed query in a later phase.
# P11-A quiz — reference mapping

`_8/code.html` quiz modal lines 3767–3793 informed the existing homepage section's two questions and third result stage. The supplied prototype conflated normal and combination skin; the authorized version separates them and includes an unknown option. The interface stays in the existing section rather than introducing a modal, so focus trapping is unnecessary. Native data and an honest unavailable routine boundary replace the prototype's mock transfer. Independent visual review remains open.

P11-B maps `_8/code.html` lines 2880–2912 to one shared routine drawer reachable from the homepage, quiz and mobile navigation. The prototype's hardcoded choices and total were replaced with actual WC products, exact variations and an explicitly estimated subtotal. Product slots, missing data, selected quantity and partial cart outcomes use native data; medical and unsupported mock claims were not carried forward. Independent visual review remains open.

P11-C preserves the same reference-led drawer and adds honest operation recovery and attribute-specific variation grouping. Private 390/1280 Edge captures include quiz stages, direct entry, AM/PM, incomplete slots, variations, subtotal, full/partial results, lost-response recovery and native cart. Taste layout still reports whole-page/hero findings; no visual approval is implied.
# P12-B3 reference disposition

The owner conveyed B2 acceptance at `47751c3`. `_4` account navigation is represented by the native WooCommerce endpoints in an accessible wrapping mobile grid and desktop sidebar; account information, orders and logout stay native. `_3` uses a compact expandable category control and featured story; actual category/tag/search and pagination remain native. `_2` keeps native content, authored anchors, selected products and comments, with bounded image and reading widths. `_1` uses configured content and a responsive consultation layout; `_8` consultation, team, brand, magazine and footer remain connected to real settings. These are working-platform adaptations, not claims that every prototype state is identical. Missing authorized portraits, photography and copy remain owner dependencies; remote reference images were blocked. Equivalent private captures and specific limitations are indexed in the P12-B3 ZIP. Final visual review remains independent.
