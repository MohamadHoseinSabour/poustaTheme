# P00 reference inventory

The supplied input root is the owner's private source outside the web root; request its location from the owner on another machine. Originals are not tracked or copied into the project. SHA-256 below permits matching the source files. No separate desktop homepage reference or standalone tracking screen was supplied. Cart and checkout must ultimately be separate WooCommerce pages, despite their combined reference.

| Relative file | Actual title / role | SHA-256 |
|---|---|---|
| _1/code.html | About, institute and contact | D2FBF24863E662117318A030BB90E8C2FB576E07E1525EB06019D46368FEE348 |
| _2/code.html | Single article | 21F06630003BF02243C701076BDA046C563DA6D2DE48A61CB8D345DE55FB38D4 |
| _3/code.html | Blog archive | 913D2628C0B277D48457004918C45F43951328AB07B8D70BDFB937BFF15717CA |
| _4/code.html | Account | A15E23BF62DD346E585FBCBA06F10E98535A83E6D769BB7EA614BE5A07515A05 |
| _5/code.html | Cart and checkout | 46A5A6E132FA7E1AA8FCE19C69016AECD2AD5171525FEC843B58249D0BCECCF7 |
| _6/code.html | Product detail | C737D3B1FB3D67876FF52192A7708FF8DA9F9D04DD99FF509315CBD2DEABCD9C |
| _7/code.html | Shop | 82A255C9664782DC0A0591A1B5109F735B2C55AA230C92EB876966277537B1B6 |
| _8/code.html | Mobile-first homepage | 3612801D1B731CE3AB2022FAE905F8A0C1BA4B17BA03C4423B45E267F5EDE175 |
| ui_ux/code.html | UI/UX guide | AAA9FDD46B6949AFF58BEF8225ADF7113E0BA7551F6BB461861EA2D683CE321C |

The supplied eight WOFF files are Thin, Light, Regular, SemiBold, Bold, ExtraBold, Black and ExtraBlack. Permission to use was owner-confirmed; public Git redistribution remains unconfirmed. Keep them outside Git until separately resolved. No standalone logo/wordmark was found in the supplied root. No WOFF2 was supplied.

A literal URL-domain scan of the nine HTML files found `lh3.googleusercontent.com` references in _1–_8 (1, 3, 5, 2, 2, 6, 24, 116 respectively); these are prototype references, not authorization to hotlink. Inline SVG counts were 17, 19, 22, 19, 17, 19, 18, 123 and 0 respectively; _8 contains two literal `localStorage` occurrences. This is a high-level scan, not a full dependency or browser network audit. Check links, CSS URLs, embedded data, scripts and component duplication in P01 before page work. External navigation and resource requests must be classified separately; no runtime network conclusions follow from this scan.

Brand is Pousta / پوستا. Deleted features remain excluded as specified in the project contract. Asset rights besides owner-confirmed font use are not established.

## Supplied font SHA-256

| WOFF | SHA-256 |
|---|---|
| Black | F73BDFF3C6B188ED5FD7F8A02FB093B929A22447975224045F5C5BAED7C3B687 |
| Bold | 4D10C204E0D475F96A6D366B71750367189A1AC89B9AFE0DD0AEFC6382E9E7EC |
| ExtraBlack | 65CD867D0CDCEFDA3D966202BC883A33C8DF554DE5A1557F0E5610A0105972AD |
| ExtraBold | 80CDF32A4171158C83451005CD4417BA1C4C54AEECDA048541066561FB286B5F |
| Light | E112D9FECE4876221C77A0AAF4775BD9885BC5D9B441756CDE1D8B89A3139E2A |
| Regular | CD45D3136DE265FDC422081C895A2046DA1BB9BBD75ADFBB55C60B3EC72D4D0B |
| SemiBold | 6AAEBD2E0471C18A59466FC245617C228C6EE61230587E92EA0C077E88754E4E |
| Thin | E97334F149255A90360F0EEC4EE606A5FEC95FACB4BC247CEA7EFD71D7C5DC72 |

Each of the nine HTML inputs contains eight embedded WOFF data URLs; these make the prototype files themselves potentially redistributable font containers and reinforce the rule not to commit raw references. Each of _1–_8 also contains two local font preload links, while ui_ux has none. A literal attribute scan found external `src`/`srcset` counts of 1, 3, 1, 2, 2, 6, 0, 77, 0 respectively; external href and CSS url literals were zero in this scan. Some remote URLs occur in scripts or other markup, so the URL-domain counts above are larger and no full network inventory is implied. The _8 reference was opened successfully in headless Edge with HTTP(S) requests blocked. Detailed per-section analysis remains in P01.

A Python HTML parser read all nine files. In literal `src`, `srcset` and `href` attributes, it classified 92 external resource attributes (all `lh3.googleusercontent.com`) and zero external navigation anchors; script-generated URLs still require a later browser audit. Each of _1–_8 has a header, footer and two script tags; `ui_ux` has a header and no scripts. Repeated `svg-icon`, `icon-btn`, and bottom-navigation classes suggest shared prototype components; _8 also repeats `product-card` 59 times and contains two `localStorage` references. Counts are inventory cues rather than an authored-code duplicate baseline. Literal regex SVG counts above include markup text in scripts, so they can differ from parser tag counts.

Static script inventory found `renderBlog` in _3, `activateAccTab` in _4, `recalc` in _5, `renderShop` in _7, and functions for mock cart, wishlist, recent items, search and routine interactions in _8. These demonstrate prototype behavior, not an approved data source or production implementation. The inputs contain four inline style blocks in each of _1–_7, three in _8 and two in ui_ux; section-level CSS and interaction mapping remain P01 work.
