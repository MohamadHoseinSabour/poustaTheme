# P01 design system — evidence and provisional adaptation

Status: IN PROGRESS; visual comparison, complete selectors and contrast validation remain outstanding. Values below are source observations, not approval to alter the design.

| Source `_8/code.html` | Observed |
|---|---|
| `:root` lines 69–88 | background `#F8F5EE`, surface `#FFFFFF`, muted surface `#EFECE3`, pale olive `#E7EBD9`, olive `#55643C`, dark olive `#3B4729`, ink `#23261E`, muted `#6C7065`; border rgba(35,38,30,.06); soft shadow 0 6px 20px rgba(35,38,30,.045) |
| header line 352 | `#2A3520`; radius 26px |
| `:root` lines 89–108 | nav 0.6875rem; xs/sm .75rem; base/price .875rem; product .8125rem; h2 1.125rem; hero/editorial 1.25rem; logo 1.5rem; radii 10/14/18/22/9999px |
| `:root` lines 109–145 | gutter 10px, page padding 14px, section gap 22px, chapter gap 34px, max container 1280px; below 360 padding 12px; at 768 padding 24/gutter 16/gaps 40/56; at 1024 padding 32/gaps 48/64 |
| `:root` lines 117–120 | easing cubic-bezier(.2,0,0,1), 150ms/240ms; honor reduced motion |
| body line 169 | line-height 1.8; other local headings vary |
| `@font-face` lines 11–65 | WOFF weights 100, 300, 400, 600, 700, 800, 900, 950; font-display swap |

The contract's approximate mobile padding 18px and separation 44–60px differ materially from this extracted `:root` (14px and 22/34px); inspect computed layout and guide before normalization, do not silently substitute values. Sand `#EFE2D4` is a contract token whose exact use still needs source confirmation. Desktop is an adaptation, not an independently supplied homepage reference.

P02 foundation decision: both the guide `ui_ux/code.html:106` and actual `_8` CSS use 14px mobile padding. Playwright computed `_8` values at 390: 14px / section 22px / chapter 34px; at 1280: 32px / 48px / 64px. Use these source values in the foundation rather than approximate prior prose; this changes no approved page layout. Full section spacing and contrast remain with owning phases.

Use locally authorized Yekan Bakh files only; public Git redistribution is unresolved. WOFF is supplied; WOFF2 only if supplied or legitimately converted. Avoid unnecessary preload, use local fallback, local SVG and approved WP media attachment IDs/responsive images. No CDN, hotlinks or remote font fallback. External transactional exceptions require exact necessity and domains, with no blanket network filter. Plan cache-disabled network/offline checks and measured LCP/CLS at P02/P12; budgets are provisional until a baseline exists.

RTL logical properties and isolated numeric/Latin text; accessible labels, focus visibility, overlay escape/focus restore, keyboard operation, adequate touch targets and reduced motion are mandatory. Plan 360/390/430/768/1024/1280/1440 checks and intentional carousel overflow only. Contrast, exact z-index inventory, line heights and all states remain T03 work.

## P04 shared shell implementation

`assets/css/base.css` retains the reference 14/24/32px responsive padding and olive/sand palette; `assets/css/shell.css` adds the dark-olive rounded header, local SVG line icons, search, footer, five-position mobile navigation, reusable 4:5 product card and one native-dialog drawer family. The raised routine control and wishlist state explicitly say unavailable. Product price/stock come from WC; RTL links use real route APIs. Credit text is visible in the card and reachable in the footer for current native Woo product/cart images. Site title falls back when no native logo or logotype exists; no business claim or trust badge is fabricated. Footer is padded for mobile bottom navigation. No change to homepage composition is part of P04.

Reference header/card/footer and menu/catalog/cart drawers were rendered locally at 390px, and header/card/footer also at 1280px; third-party prototype imagery was blocked, so image fidelity was not assessed. Real WP Edge checks covered 360/390/1280, including focus wrap, Escape, backdrop, scroll locking and restoration. White text on `#2A3520` is high-contrast; other contrast and larger responsive matrices remain for the owning visual phases. Native dialog support is required; wishlist/skin routine are explicitly deferred, not simulated.


## P05 catalog

The reference sand panel groups the native archive heading and category chips; CSS retains the existing responsive container tokens. Real WC cards form two columns on phones, three at 768 and four at 1024. Price, stock and selection controls remain native-data based. Mobile and desktop use the shared accessible dialog for filters; a native disclosure/form supplies a no-JavaScript fallback. On native product archives, demo image attribution is consolidated into the footer details rather than repeated in each card; individual product cards elsewhere retain the credit.


## P06 single product

The local WC gallery is enclosed in a white rounded panel with 58px thumbnail targets, native slider and keyboard support; actual variation images/prices remain WC-controlled. The title and brand lead into a sand buy panel with visible native quantity label and olive cart action; tabs and real metadata remain WC-native. Product-only CSS uses a single mobile flow and two desktop columns, with safe scroll clearance for the bottom bar. Shelves use the shared card and contextual h3. Attribution of currently displayed gallery, variation and recommendation images is collected once in the footer. No separate framework or gallery library was added.


## P07 homepage

The reference `_8` was rendered locally at 390/1280 with remote prototype assets blocked. The page uses the P02 logical container/spacing tokens, P04 shell, a white responsive hero with real local imagery and manual controls, horizontal term/product rails, native cards, alternating olive/sand editorial panels and accessible FAQ disclosures. There is no automatic hero motion. Long screenshot crops and the original reference remain ignored private files. Existing saved section toggles suppress optional blocks; empty content is omitted. No independent visual sign-off is implied by this implementation.
