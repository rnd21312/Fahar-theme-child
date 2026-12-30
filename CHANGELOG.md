# Changelog

All notable changes to Fahar Theme Child are documented here.

## Unreleased - 2026-12-07

- Portfolio search answers three curated keyword groups in a fixed order: video production, advertising teaser, and industrial film searches (broad match -- shared words in any order reach the same group) lead with the chosen projects in the given sequence, in both the Explore feed and live suggestions, even when a title never uses the searched words. Suggestion lists now hold 10 results. The one-word search «ویدیو» leads with the same video-production projects.
- Homepage hero is rebuilt as a four-scene editorial stage around «از ایده تا اثرگذاری»: graphic design, brand identity, packaging, and product launch, each pairing a lead project with a straight, upright column of three further projects from the same discipline beside the artwork — never on top of it — so every service shows four real portfolio pieces at once, with its own Persian line and project link. It is one shortcode (`[fahar_hero]`, rendered by `inc/hero.php` with `assets/css/hero.css` and `assets/js/hero.js`): autoplay with a pause control, scene tabs ۰۱–۰۴, a progress line, subtle pointer parallax, touch swipes, keyboard arrows, and a pause whenever the hero leaves the viewport or the tab is hidden. The compact 6:5 image stage stays shorter than the viewport, and motion stops under reduced motion with a no-JS fallback that stacks the scenes.
- The services bento rows are: گرافیک و هویت بصری + بسته بندی + لیبل, then the two teaser cards, and a mirrored last row (web single, photography wide) with a new packaging cover image; its first card links to the لوگو category, and the cards carry no numbers.
- Header search results now render in two columns of ten horizontal rows (20 suggestions), with wrapping shortcut buttons under the results for تیزر تبلیغاتی, تیزر صنعتی, عکاسی تبلیغاتی و صنعتی, طراحی بسته بندی, طراحی لیبل, and طراحی سایت. The header search button itself is now light gold.
- Portfolio mega-menu previews in the header are square (1:1): the picture follows the card width and the six cards size the panel, instead of stretching to fill it. The panel hugs the cards' height (still capped at the viewport) so the bottom row stays fully visible with no empty space beneath it.
- The header Portfolio button is now a neutral glass pill in the same family as the search and menu actions beside it, instead of the gold-tinted pill with gold text.
- Portfolio category feeds are three columns wide on tablets (48rem to 90rem, landscape included) instead of auto-filling to two or snapping to the four-column desktop rhythm; phones keep two and wide screens keep their rhythm. The loading skeleton matches.
- Portfolio search now treats the spaced and zero-width-joiner spellings as the same query ("بسته بندی" / "بسته‌بندی"), in both the Explore feed and the live header suggestions, so results no longer depend on which form was typed or how a title was written. While searching, results rank by match -- a normalized phrase in the title first, then all-words and any-word title matches, then excerpt and content -- unless the visitor picked an explicit sort, which still wins.

## 1.24.3 - 2026-10-11

- Watch page: on wide screens the similar-films list spans both grid rows and is taller than them, so the spare height was spread into a gap under the video. It now goes to the details row. On phones the title is one line with an ellipsis; a tap opens it.

## 1.24.2 - 2026-10-11

- Watch page: fixed a player whose buttons did nothing. The server prints the film's `src`, so the browser starts loading it before `watch.js` runs; when that load failed (always for a page opened through the shell, whose copy of the page has no media pipeline; sometimes on a plain load, where the failure event is missed), the player looked ready but could never play, and the script skipped reloading because the file it wanted was the file already set. The player now loads the film again itself whenever it has produced no metadata.
- The player stays above the bottom tab bar, a hidden control no longer catches the tap meant to bring the controls back, a phone turned sideways lets the picture fill the screen, and the volume slider is gone from touch screens as intended.

## 1.24.1 - 2026-10-11

- Watch page: fixed on fahar.ir, where the Elementor kit restyled it. The kit's rules for bare links, buttons, labels and headings (gold 1.1em links, 16px 30px button padding and dark text, near-black labels, its own heading sizes) beat the page's single-class selectors, so list titles turned gold and every control was oversized. All watch styles now sit under `body .fahar-main.fahar-watch` and links, buttons, headings, labels and inputs are reset there first (`assets/css/watch.css`). Titles are pure white.
- Every button is now an icon without a label: back, share, download, the up-next play/cancel, copy link, the share targets and the description fold. Names stay as `aria-label` and tooltip. The settings menu and the download qualities keep their text, as they are choices. The "order a similar project" call to action keeps its label.

## 1.24.0 - 2026-10-11

- Video-only projects (one video, no photos, no gallery) now open on a **watch page** instead of a case study, laid out like YouTube's: the film in the theme's own player, a back button at the top, the title, share and download, a description that folds, and similar films beneath it (beside it on wide screens). Phones pin the player to the top edge while the page scrolls under it. Projects with photos, or with more than one video, keep the case study (`inc/portfolio-watch.php`, `template-parts/portfolio/watch.php`, `watch-item.php`).
- The player is ours even for Aparat. Aparat's own frame cannot be restyled, so the film files are read from Aparat's public video endpoint on the server (cached 40 minutes, since the links are signed and expire) and played in a native `<video>`. If the files cannot be read, or a link has expired and a fresh one fails, the provider's frame takes over.
- Player (`assets/js/watch.js`, `assets/css/watch.css`): scrubbing with a time preview, buffered bar, volume, speed (0.25–2×), quality (auto by screen size and connection, or 144p–1080p), picture in picture, fullscreen (landscape-locked on phones), double-tap to skip 10 seconds on touch screens, tap to show or hide controls, media-session controls on the lock screen, and YouTube's keyboard shortcuts (space/K, J/L, arrows, M, F, I, 0–9, < >, Shift+N/P). Volume, speed, quality and autoplay are remembered.
- Autoplay, as in YouTube: when a film ends, a five-second countdown starts the next one (cancel or play now); the switch lives in the player and above the list. Next is the top similar film not yet watched; previous walks back through what was watched in this visit. A film opened from a click starts playing at once.
- Share: native share sheet on phones; on desktop a dialog with copy-link, Telegram, WhatsApp, X, email, and "start at" the current second. `?t=` links open at that second. Download: pick a quality and the file is saved.
- Similar films are the same category first, then the rest; only video-only projects are listed. The list is cached for six hours and running times are stored once per film (`_fahar_watch_duration`).
- New: `GET /wp-json/fahar/v1/watch-sources/<id>` (the player asks it for fresh links).

## 1.23.1 - 2026-10-11

- Fix: the comment-form captcha snippet (Code Snippets plugin) printed "imagettftext(): Could not find/open font" warnings into articles; that one warning is now filtered out (`inc/compatibility.php`). The snippet's font path still needs fixing for the captcha to show a code.

## 1.23.0 - 2026-10-01

- Articles are written again from scratch. The page no longer takes any style or layout from Elementor: its content is reduced to plain markup before printing (`inc/article-content.php`: headings, text, lists, images, tables, embeds and buttons; empty, icon, posts-grid and contents-box widgets are dropped), and the theme styles it (`assets/css/blog-single.css`).
  - Desktop: a real reading grid. Contents on the start side, a 48rem text column, and from 90rem a side column with share and the newest articles; below that the columns fold away step by step. Nothing on the page can be wider than the screen, so phones no longer scroll sideways.
  - New head: crumbs, a large balanced title, the author and facts (date, update, reading time, comments) in one row, categories. A reading line along the top edge.
  - Previous / next article cards after the author box.
- Bottom navigation: on an article a glass eye button opens at the end of the bar. Its struck-through eye turns the whole page dark; the strike draws out and the eye opens. The choice is kept and applied before first paint (`assets/js/mobile-nav.js`, `inc/blog.php`).
- Removed the eye-comfort panel (tone, size, spacing) added in 1.22.0.

## 1.22.0 - 2026-10-01

- Articles: the theme now owns the look of Elementor content inside an article; Elementor only supplies the content and widgets. Colours, fonts, weights, sizes, container fills, buttons, lists, posts grids and pasted "suggested article" boxes all take the page tone; the builder's rows stack in the reading column and blocks become paper cards (`assets/css/blog-single.css`).
- Articles: fixed the kit painting the page black under dark-ink text (the body background now follows the tone).
- Articles: new **eye comfort** panel under the byline: page colour (paper, warm, night), text size (90–142%) and line spacing. The choice is kept in the browser and applied before first paint on every page (`inc/blog.php`, `assets/js/blog-single.js`).

## 1.21.1 - 2026-10-01

- Fix: after the first page change the content area stayed empty (black) until a refresh. The shell skipped every other node while moving the new page in (`assets/js/app-shell.js`).

## 1.21.0 - 2026-09-30

- Pages change inside a fixed shell. The header and the bottom tab bar stay on the page: a same-site link fetches the next page and replaces only the content and footer (`#fahar-view`), which fade out and in. The header no longer reloads or flashes, the tab bar's lens slides to the new tab, and the header marks the new current page. Pages are fetched ahead when a link is hovered or a tap starts, so most open at once. The new page's stylesheets load before it shows, its scripts run, and Elementor widgets start as on a normal load. Back and forward restore the scroll position. Anything unusual falls back to a normal page load; a link can opt out with `data-fahar-reload` (`assets/js/app-shell.js`).
  - The header is rendered on every page for this, and hidden on a case study by a body class (`fahar-header-yields`) instead of being left out.
  - The browser's speculation rules are gone: the shell fetches pages itself.
- Header: the menu is one close group in the true centre of the bar, instead of items spread across it. The bar is 60–72px tall on wide screens (was up to 84px), with type and controls sized to match.
- Explore and the blog feed: the switch between their bar and the site header hangs at the right (the start, in RTL) on wide screens.
- Articles have their own page, read like a book, in a new **paper** tone: warm cream paper, near-black ink and a deeper gold. The header, the tab bar, the footer and the liquid glass turn light with it, fading slowly from the dark site on the way in (and back on the way out). The page has crumbs, categories, the title with author, date and reading time, a framed cover, a contents list built from the headings (beside the text on wide screens, folded above it on phones, marking the section being read), tags, share buttons, the author, three related articles and comments. Elementor content inside the article is restyled for paper: headings, text, lists, quotes, tables, images, buttons (gold glass pills), post grids, accordions, tabs, counters, progress bars, testimonials and galleries.
- Workspace: `AGENTS.md`/`CLAUDE.md` for AI agents, `tools/check.sh`, `tools/build-theme.ps1`, and a WordPress Playground setup (`tools/playground/`, launch config **playground**) with seed content.

## 1.20.0 - 2026-09-30

- Liquid glass, researched and rebuilt: modelled on Apple's WWDC25 «Meet Liquid Glass» and the HIG, and on the current web write-ups (EMIT Solution, Outpace Studios, Ekino, LogRocket).
  - Refraction comes from optics. Each glass size gets a map drawn from a convex squircle dome, with every pixel's view ray refracted by Snell's law at n = 1.5 (real glass). The bend is zero across the flat centre and concentrates at the rim, so the centre stays clear and the rim compresses what is behind it.
  - The specular rim is drawn inside the filter from the same geometry. It is bright where the bevel faces the light (top start), with a fainter answering gleam on the far edge, softened and screened over the refraction. Where it renders, the CSS rim steps back to half strength.
  - Small glass gets a faint chromatic fringe: three refractions at slightly different strengths (red bends a touch more than blue), recombined. This is cheap on Chromium's GPU and skipped on large glass.
  - Glass is thicker as it grows, as Apple describes: small controls are mostly rim, big panels keep a narrow bevel, and thick glass (menus, sheets, dialogs) casts deeper shadows.
  - Maps are drawn at the screen's pixel ratio, so the rim no longer steps on high-density screens.
  - Shadows come in three layers (contact, key, ambient). The rim keeps a hairline along the sides so the shape never dissolves. A dark inner edge at the bottom gives the glass its thickness.
  - Clear glass carries its own dimming layer, as Apple's does, so glyphs hold over bright media.
  - Cards inside panels follow the panel's curve (its radius less its padding). Long lists in panels dissolve at their lower edge instead of being cut.
  - This applies to all glass in the theme, since it is one component.
- The header grows with the screen, from a small laptop to a very large monitor. On wide screens the bar is up to 84px tall, and its type, controls, logo and padding scale smoothly. The menu takes the free middle of the 1400px bar and spreads its items evenly, so there are no wide empty stretches. Mega panels widen on big monitors too.
- The Explore/blog bar and the site header take turns in one shared box.
  - On wide screens both have the same width, top and height, and the switch hangs just outside the end of whichever is showing.
  - Its arrow says where things go: on the bar it points left, since the header slides in from the right; on the header it points right, the way the header leaves. The bar slides out to the left.
  - On phones the switch sits beside the search field, to its right, and in the site header it takes the search button's place.

## 1.19.0 - 2026-09-30

- The header bar is 1400px wide at most.
- Landing-page mega panels are picture cards: each page's featured image over its title (the menu item's page, loaded when the panel first opens and shimmering until then; a gold glyph when a page has none). The service's main landing page leads, set apart by its gold tint. Four cards across.
- Mega panels fit short laptop screens. A panel never runs past the bottom of the screen: the landing grid scrolls inside its panel, and its pictures slim down under 760px of height and give way under 620px. The portfolio panel has a fixed height that fits the screen, its category list scrolls, and its six project cards share the rest, with pictures taking whatever height is left.
- The portfolio pill's label is centred on its glyphs rather than the font's line box, so it no longer sits low.
- Search also finds pages: services and landing pages come first, under «خدمات و صفحات», from a new `fahar/v1/page-suggestions` endpoint, labelled with their parent service.
- On Explore and the blog feed, the view's own bar has a back button at the start of its search field that swaps the site header in over it. The site header then has its own back button, which swaps the bar back. The Explore bar and site header now take turns. On a case study the header still steps aside for the back and share buttons.
- Search field: the × appears only once there is text, and it only clears the field; the sheet closes with Esc or a tap outside, or on a full-screen phone with a back arrow that takes the magnifier's place. The field never shows a border: its `:invalid` state (from the old two-letter minimum) is reset too, and the minimum itself is gone, since the script already waits for two letters.
- On phones, scrolling the results takes the results island edge to edge and down to the bottom of the screen, with an animation. Before, a rule of equal weight later in the file kept it at 60% of the height.
- Drawer: no border. The glass rim is a positioned layer, so in a scrolling sheet it scrolled up into the middle. Glass that scrolls its own content now uses the new `fahar-lg--scroll` variant (drawer, search results), which keeps no rim or glow layer.
- The header and tab bar no longer jump between pages. The header is sent in its at-the-top state, so the first paint matches what its script then sets, and the tab bar's lens, current tab and label weight are drawn by the server. Before, both redrew themselves after load on every page.

## 1.18.0 - 2026-09-30

- The header gives way to a view's own header. On Explore and the blog feed, the sticky search-and-categories bar takes its place; on a case study, the back and share buttons do. There the site header, its menus and its assets are not loaded at all (filter: `fahar_theme_header_yields_to_view`).
- Mega-menu items work. The header wrapper lets clicks through to the page (`pointer-events: none`), and the panels inherited that, so they could be seen but not used. An open panel, and the bridge under the bar, now take the pointer.
- After the header tucks away while reading down, it comes back on its own 0.9s after the visitor stops scrolling, without their having to scroll up.
- Search is two liquid-glass islands: the field in a slim pill on top, and its results in a second island under it that follows a beat later. On phones, scrolling the results still opens the pair out to the whole screen.
- The contact island calls for attention all the time: its handset rings every five seconds, a warm light breathes inside it, and a gold ring ripples out past its edge. It stops only for reduced motion.

## 1.17.0 - 2026-09-30

- Phones and wide screens have their own header logo. Appearance → Customize → «هدر سایت» has a phone logo (default: the studio emblem, as on the original mobile header, 42px tall) beside the desktop one (default: the light wordmark SVG). A `<picture>` swaps them by width, so each device downloads only its own; both are preloaded for their widths, and the drawer uses the phone logo.
- Search: scrolling the results on a phone puts the keyboard away.
- Mega menus:
  - They open after a 200ms rest, so passing over the bar does not flash them. Moving between items still switches panels at once.
  - While one is open, the page behind dims and blurs so the menu has all the attention. A click on the blurred page closes it.
- Landing-page panels are redesigned as one grid of cards. The service's main landing page leads the grid, set apart only by a gold tint; there is no longer a separate intro column with an icon, title and «مشاهده همه».
- Hover and press effects inside the mega menus:
  - Landing cards lift, grow a gold bar along their start edge and reveal an arrow; they press in when tapped.
  - Portfolio project cards lift with a shadow and press in.
  - Categories press in.
- The glass component gains two reusable variants: `fahar-lg--textured` (a fine grain over the tint) and `fahar-lg--spotlight` (a soft gold light that follows the pointer; `data-fahar-spotlight-host` lets glass that ignores the pointer follow its host). The header capsule and every mega panel use both, so they no longer look flat.

## 1.16.0 - 2026-09-30

- The header logo shows. The site's logo SVG has only a viewBox and no width or height, so with `auto` on both axes it had no size. It now has a fixed 32px height, and its width follows its own ratio.
- At the very top of a page the header's glass box stays hidden, even while the portfolio or a service mega menu is open.
- Mega menus stay open longer. Leaving the item now closes it after 450ms instead of 220ms. An invisible bridge spans the gap under the bar, and the whole panels area keeps an open panel open while the pointer crosses it.
- The portfolio pill has no down chevron; hovering it opens the panel. The toggle stays for keyboards and appears only while focused.
- Search opens out to the whole screen on phones only; on wider screens the card simply scrolls its results. The field never gets a focus border, including the Elementor kit's, and the results have a slim custom scrollbar.

## 1.15.0 - 2026-09-30

- Header logo fix: the default logo is an SVG, and WordPress does not count SVGs as images, so the header showed the site name instead. Any `image/*` attachment is now accepted and printed directly, falling back to the site's custom logo.
- Phones: the menu button sits at the start of the bar (right), the logo in the centre and search at the end (left).
- Drawer:
  - Only the services remain, followed by eight portfolio categories as picture cards. Each card's name sits on a small glass label over its cover, and the covers load when the drawer opens.
  - The Portfolio/Articles and Contact/About buttons are gone.
  - The close button is a glass disc at the start (right), and the logo sits at the end (left).
- Search:
  - The field is slimmer: a 40px hairline pill.
  - It closes with a bare ×.
  - Results are liquid-glass cards (two across, three on wider sheets), each with a cover, and skeleton cards appear while loading.
  - Scrolling the results opens the sheet out to the whole screen with an animation.
- The contact island's handset faces the start of the line. A soft light pulses out from it until the visitor opens it once that visit.
- The contact popup is minimal: a small caption, a bare ×, and two rows (the number or a call, and WhatsApp) with tinted icons and a hairline between them. It is 320px wide.

## 1.14.0 - 2026-09-30

- The portfolio mega menu follows the studio's original header, now in liquid glass.
  - It is a 900px panel. Up to 16 portfolio categories run down the start side, each with a gold dot and an arrow.
  - Resting on a category (or focusing it) shows its six newest projects beside it: the category title, a «مشاهده نمونه‌کارهای بیشتر» link, and a 3-column grid of square cards whose pictures shimmer until loaded.
  - Pictures load only when their category is first shown.
  - It opens from the gold glass «نمونه‌کارها» pill, which now shows on wide screens only.
- The phone drawer is laid out like the studio's original side menu, in liquid glass. From top to bottom:
  - Logo and close.
  - «نمونه‌کارها» and «مقالات» buttons; the first scrolls the drawer to the categories.
  - «خدمات استودیو فهار»: each service has a gold glass header with its pages listed under it and gold dashes.
  - «نمونه‌کارهای فهار»: the categories in two columns.
  - «تماس با ما» and «درباره ما». These links, and «مقالات», appear only when those pages exist.
- The header bar on phones no longer has a portfolio button; Portfolio is reached from the drawer.

## 1.13.0 - 2026-09-30

- The header is dynamic. At the very top of a page it has no box: the logo (a little larger), menu and buttons sit directly on the page. Once the page scrolls, a glass capsule fades and settles in behind them. The capsule also appears while a mega panel is open, and articles get a reading-progress line along its lower edge.
- Portfolio has its own glass button beside search. On phones it is an icon that opens Explore. On wide screens it is a labelled pill whose chevron (or hover) opens the category-tiles panel, and its grid icon turns as it opens. It is no longer an item in the menu row.
- The phone menu button has three lines; the middle one folds away as the other two cross into an ×. It opens a full-width, full-height glass drawer that slides in from the button's side, with its rows following one after another. The drawer holds the menu as an accordion, a separate «نمونه‌کارها» button with a scrollable row of category chips, and call and WhatsApp buttons.
- The search sheet closes with an × icon button instead of «انصراف».
- Animated icons:
  - The header's icons draw themselves in on the first visit, and a panel's icon draws as the panel opens.
  - The search lens swells on hover and the portfolio grid turns.
  - The close × draws in when a sheet opens, and link arrows nudge forward on hover.
  - In the tab bar, an icon pops as the lens lands on it, and the contact island's phone rings once per visit and again when pressed.
  - All of this is off with reduced motion.

## 1.12.0 - 2026-09-30

- A new site header, built from scratch as a floating liquid-glass capsule. It replaces the Elementor header, and Appearance → Customize → «هدر سایت» can switch back to it. The same section sets the header logo (a light logo for the dark glass) and the «نمونه‌کارها» panel.
  - Wide screens show the menu in the bar. Each item with children has a chevron that opens its mega panel; with a mouse, resting on the item opens it too. A panel is thick glass that drops and settles with a spring, then its links follow one after another. It shows the item's icon, description and a «مشاهده همه» link beside the child links.
  - The «نمونه‌کارها» panel shows portfolio categories as tiles with their covers. The covers shimmer as skeletons until loaded. The panel's category list is cached and refreshes when portfolio items or the Customizer are saved.
  - Items come from the «Fahar Primary Navigation» menu location, or the site's existing «top-nav» menu until one is assigned. A `fahar-icon-<key>` class picks a panel icon; otherwise it is inferred from the title.
  - Phones keep the logo, search and a two-line menu button that crosses into an ×. The button opens a glass sheet that grows out of it; its items are an accordion that opens smoothly, and portfolio categories appear as chips.
  - Search opens a Spotlight-style glass sheet. It suggests portfolio items and articles while typing, with skeleton rows while loading, and the arrow keys move through the results. Enter searches Explore.
  - The header plays an entrance animation once per visit. It tucks away while scrolling down and returns on the way up; on the Explore and blog feeds it stays top-only as before. Esc, a click outside or leaving focus closes a panel; everything is keyboard-reachable, and reduced motion keeps it still.
- Loading feedback on every page:
  - A thin accent progress line runs along the top while a page loads and from the moment a link is followed.
  - Images in Elementor content shimmer as skeletons until they arrive.
  - Pages cross-fade between navigations (view transitions) while the header bar and the tab bar stay in place.
  - The header logo is preloaded. The Elementor header's full-screen preloader, jQuery search and extra menu scripts no longer load.
- The contact island moves to the right of the tab bar.

## 1.11.0 - 2026-09-30

- Liquid glass is rewritten from scratch as one reusable component, modelled on iOS 26: `fahar-lg` in `assets/css/liquid-glass.css` with `assets/js/liquid-glass.js`. It works on any button, bar, card, panel, header or dialog. The layers are a light blur with saturation and a brightness lift, then real edge refraction: on Chromium each glass size gets its own displacement map, so what is behind bends across the rounded rim as through a lens. On top sit a smoky tint, a hairline specular rim that is brightest top-start and fainter bottom-end, and light that blooms from the touch point. Links and buttons brighten on hover and swell with a spring bounce while pressed. The variants are `--clear` (over media), `--thick` (dialogs, dropdowns), `--flat`, `--static` and `--no-refract` (glass repeated many times, such as card badges). Every `--fahar-lg-*` token can be tuned per element. It falls back to solid glass without backdrop-filter or with reduced transparency, and adds contrast when more is requested.
- The old glass is gone: the `fahar-glass` class, its turbulence refraction filter in `inc/performance.php`, and the `--fahar-glass-*` tokens. Every glass control now uses `fahar-lg`. Non-glass surfaces use the new `--fahar-fill-1/2/3`, `--fahar-highlight` and `--fahar-lowlight` tokens. The search dropdown uses thick glass, and the video badge on cards uses clear glass without refraction. The search field and category strip inside the Explore and blog chrome were never glass themselves, so they no longer carry the class.
- The bottom navigation follows the iOS 26 tab bar. The tabs sit in one glass capsule, and a lens marks the current tab. When another tab is tapped, the lens glides to it: it swells past the bar and clears on the way, then settles with a slight overshoot. The motion uses only translate, scale and opacity, so it runs on the GPU. When a tap loads the next page quickly, that page finishes the slide. Tabs are equal width, and the current tab's label is bold. The capsule's tint is denser so labels stay readable over bright photos. With reduced motion the lens moves instantly; without JavaScript the current tab keeps its own tint.
- Contact is a separate glass island beside the tab bar, at the end of the line (left in RTL). It opens a centred thick-glass contact card that grows out of the island. On a phone the card offers a call row (tel:) and WhatsApp (wa.me). On a computer, which cannot dial, it shows the number with a copy button, plus WhatsApp. The card is a native modal `<dialog>`: it traps focus, closes with Esc, × or a tap outside, and locks page scroll. It is at most 360px wide, with 16px gutters on phones.
- Appearance → Customize → «نوار ناوبری پایین» adds a switch for the contact island, its accessible title, the phone number (default 09123128430) and an optional separate WhatsApp number. Persian digits are accepted.

## 1.10.1 - 2026-09-30

- Internal refactor with no behaviour change: the attachment normalizers moved to `inc/helpers.php`, portfolio URL/video/destination resolution to `inc/portfolio-destination.php`, and discovery ordering with its cache invalidation to `inc/portfolio-discovery.php`, shrinking `inc/portfolio.php` from 1,444 to about 850 lines.
- The glass filter, scripted flag and speculation rules moved from `inc/assets.php` to `inc/performance.php`; the newline in their `echo` is now an explicit `"
"`.
- `screenshot.png` resized to 1200x675 (about 0.8 MB). `tools/build-theme.ps1` restored; README release example corrected.
- Added `AGENTS.md` and `CLAUDE.md` (agent instructions), `tools/check-ui-system.py` (RTL, token and naming rules for CSS), `tools/validate.py` (one-command gate), `.editorconfig` and `.gitignore`. None of these ship in the theme ZIP.

## 1.10.0 - 2026-09-23

- A case study's back button returns to the Explore view the visitor came from, with its category, other category and search intact, instead of the unfiltered Explore. Case studies opened from one another's recommendations never replace that destination, so back still leads to the original listing. When that listing is the page right behind, back steps through history, so the feed returns to where it was scrolled. The view is remembered per tab; a visitor who landed directly on a case study goes to Explore.
- Carousel categories can have their own thumbnail. Each row in Appearance → Customize → «کروسل دسته‌بندی‌ها» has an image button that opens the media library, and a small × that clears it. Until one is chosen, the row shows the automatic image, dimmed: the newest project cover for portfolio categories and the newest featured image for blog categories, which is also what the carousel shows. A chosen thumbnail is used in the carousel and in search suggestions for that category.

## 1.9.1 - 2026-09-23

- The other-categories panel keeps its original glass surface and chip colours; only the layout, text style and scrollbar shape follow Figma. The pill list scrolls inside the panel, with its scrollbar on the panel's outer edge, and the pills still flow from the right.

## 1.9.0 - 2026-09-23

- The other-categories panel follows the Figma frame «other-category panle». It is a solid #373737 panel with 38px corners, 382px wide and 8px from the feed. Its pills are 44px tall and wrap two to a row, read as tags («#زعفران») in 16px regular text, and scroll with a 13px pill scrollbar on the panel's outer edge. The visible category heading is gone; it stays for screen readers.
- Every project that carries a playable video wears a small play badge in its card's top-right corner, whatever its declared portfolio type. That covers a video URL, an Aparat, YouTube or Vimeo embed in its content, and a self-hosted film.
- A project with a video opens its case study on that video, and its featured image becomes the video's poster rather than a separate first slide.

## 1.8.2 - 2026-09-23

- The search suggestions dropdown is nearly opaque (92%) and blurs what is behind it 2.5× harder, so project images no longer read through the results. The frost of the search and category bar moved onto a layer behind its content. This was needed because the bar's own backdrop filter kept the dropdown inside it from blurring the page at all.
- The search status line («در حال جستجو…», «نتیجه‌ای پیدا نشد») is no longer shown. It is kept only for screen readers.
- Images that fail to load show a placeholder instead of a broken image or an empty box. The placeholder is a quiet surface with a picture glyph, and it covers feed cards (kept at 3:4), case-study slides, category chip thumbnails and search-suggestion thumbnails. Cards without any image use the same glyph above their label.

## 1.8.1 - 2026-09-23

- The search and category bar is compact again. It is 66px tall instead of about 100, and the search field matches the height of the category pill.
- Category chips are centred vertically in their strip: list items no longer add a line box under each chip.
- Search reads fully right-to-left: the field starts at the right and the search icon sits at the left end.
- The empty band between the site header and the bar on Explore is gone.

## 1.8.0 - 2026-09-23

- Search and the category carousel now share one frosted pill instead of sitting as two separate islands, matching the Figma frame «head search and category». On wide screens it is a single row: categories at the start of the line (right) on a lighter pill of their own, and search at the end (left) as a dark field about 24.5rem wide. Everything is 72px tall with 44px chips. Phones keep the same box with search stacked above the categories.
- Admins can arrange the category carousels in Appearance → Customize → «کروسل دسته‌بندی‌ها». Drag rows to reorder them and tick a row to show or hide that category; arrow buttons do the same from the keyboard. There is one list for portfolio categories and one for blog categories. Categories created later join the end of the list, visible. Until a list is arranged, the carousel keeps showing the 24 most-used categories.

## 1.7.1 - 2026-09-20

- Case studies that lay their photography out inside a text widget, rather than an Image or Gallery widget, now fill the slider instead of showing only the cover. Images are matched by the attachment ID WordPress writes into the markup, so a content URL pointing at a second domain still resolves; pictures under 480px on the long edge stay out, since an inline badge is decoration rather than a slide.
- Self-hosted films (a `[video]` shortcode or a bare `<video>`) become slides too, and the slider plays them natively rather than reaching for a provider frame that does not exist. Aparat, YouTube and Vimeo keep their existing click-to-load facade.
- Whatever the slider takes over is removed from the body copy node by node, so a project photo or film is no longer shown twice while the prose around it stays intact.

## 1.7.0 - 2026-09-20

- The bottom navigation now names its tabs: a title sits under each icon instead of being read only by assistive technology.
- Tab titles and icons are editable in Appearance → Customize → «نوار ناوبری پایین», picking from a twenty-icon library (packaging, palette, camera, video, briefcase, phone, mail, pen, address and more). A fourth optional tab takes its own title, address and icon. A menu assigned to the bottom-navigation location inherits the matching tab's icon, or names one per item with a `fahar-icon-<key>` CSS class.
- Search now finds destinations, not only projects: a query matching a portfolio category or one of its other categories offers that filtered view above the case studies, with its own thumbnail. Half-spaces are matched either way, so «طراحی بسته بندی» finds «طراحی بسته‌بندی».
- Inside a category on wide screens the other-categories panel is wider and the feed beside it keeps a steady four columns. Its «همه دسته‌ها» button is gone, because the category carousel above the feed already offers every category; phones keep theirs.

## 1.6.0 - 2026-09-20

- The search and category bar no longer hides itself on phones: it floats clear of the screen edge and the notch and stays in view while the feed scrolls under it.
- Choosing a category now offers that category's **other categories** (the provider's `astra-portfolio-other-categories`) as pills, and only the ones actually used inside it: a sticky side panel at the start of the line on wide screens, and in place of the category carousel on phones. Both are led by a back button to the unfiltered Explore. The panel measures the floating call button and the tab bar and stops above them.
- Skeleton loading everywhere: cards and case study slides shimmer until their image arrives and then fade it in, the next feed page loads behind a grid of placeholder cards instead of a spinner, and tapping a card shows a case study skeleton while the page opens.
- Faster pages: the first row of cards loads eagerly with high priority and the rest lazily, supporting browsers prefetch a card's page on hover or at the start of a tap, off-screen blog cards skip layout and paint, category thumbnails load at thumbnail size instead of medium, and the stylesheets are down to two per page (`base.css` now carries the bottom navigation, the feed file carries the card) with the header-only `style.css` no longer requested.

## 1.5.0 - 2026-09-20

- Social-feed redesign: Pinterest-style masonry with Instagram behaviour. On phones and tablets the search and category bar is a frosted band that tucks away while scrolling down and returns on the first scroll up. Cards dim on hover and give slightly under a press.
- Liquid-glass controls (`fahar-glass`): a blurred, saturated backdrop, a light rim, a specular bloom and faint edge dispersion. Chromium also bends the backdrop through an SVG displacement filter. Used for the search bar, chip island, back/share, slider arrows, counter, play buttons, "show more" and the bottom navigation, now a floating glass pill on every screen size.
- Typography now uses the site's own Elementor kit font (Yekan Bakh) with Persian line heights. Card, case study and section headings outrank the Elementor kit rules that were resizing and recolouring them.
- Fixed RTL chevrons: previous/back point right and next points left (mirrored for LTR). The slider counter reads "۱ از ۱۲" with Persian digits throughout.
- Case study on phones reads like a post: edge-to-edge media with glass back/share buttons on it, dots under the picture, then the caption. On desktop it is a Pinterest closeup card whose media stays in view while the details scroll with the page; the inner scroll box is gone. Added a "سفارش پروژه مشابه" button linking to the contact page. Related projects are now a 12-item "بیشتر ببینید" masonry. A builder heading that repeats the title is removed.
- Category chips are Pinterest pills with a round thumbnail at full strength instead of a darkened photo tile.
- Builder media only comes from real Image, Gallery, Image Gallery, Image Carousel and Media Carousel widgets, so decorative images no longer become slides.
- The eight global stylesheets are merged into `assets/css/base.css` (one request instead of eight). Unused tokens were removed and undefined duration tokens replaced.
- `theme.json` palette uses real colours, so the editor swatches show. The GitHub updater only accepts packages served from GitHub.
- Assigned bottom-menu links get the navigation styling; card titles are `h2`.

## 1.4.4 - 2026-09-19

- Fixed blog infinite scroll never adding posts: blog cards now carry the ID the feed loader dedupes by. The no-JS "show more" link on the blog also pages correctly now.
- Fixed Explore failing to load page 2+ on portfolio category archives; the archive pages on its own URL.
- New, edited or deleted portfolio items now show up immediately: the discovery and category-image caches flush on change. Uncategorized items are no longer left out of the default feed.
- Discovery order stays consistent while paging behind a full-page cache: the seed travels in next-page URLs. The seed cookie is now HttpOnly and SameSite=Lax.
- The loading spinner shows, the "show more" button hides during automatic loading and after the end, and every `[hidden]` Fahar element really hides.
- The search and category bar no longer stays pinned on phones and tablets.
- "Featured project" now gives the card the tall tile.
- Case study: swiping to a late-loaded video updates the dots and counter; new dots have labels.
- Performance: cover attachments are loaded once per feed page, related projects use the meta cache, the first slide loads with high priority, and the header-hide scroll handler runs at most once per frame.
- Removed unused files: `assets/js/{app,navigation,search}.js`, `assets/css/footer.css`, `template-parts/footer/site-footer.php`, and dead sticky-offset code.

## 1.4.1 - 2026-09-06

- Fixed the slider hiding script-based video embeds. A container holding a provider `<script>` (e.g. Aparat) looks empty when the slider runs, because the player is injected a moment later — so the "hide emptied content" step was removing the very element the script writes into, and the video disappeared. Such containers are now never treated as empty, and a MutationObserver lifts the player into the slider once it appears, adding its slide and dot.

## 1.4.0 - 2026-09-06

- Single project pages are now app-like: a sticky top bar with a back button and a share button (Web Share API, falling back to copy-link), the project title, and a swipeable media slider.
- The slider always leads with the portfolio cover, then pulls in the project's own media. Because these projects keep their media inside their Elementor content rather than in fields, `case-study.js` lifts that media into the slider client-side and hides the emptied widgets — so the page still shows everything with JS disabled, just stacked.
- Plain `<iframe>` embeds inside the slider defer loading until their slide is reached. Provider script embeds (e.g. Aparat) are deliberately left untouched, since rewriting them tends to break the player.
- Explore keeps search and categories reachable at any scroll position: the search field and the filter chips now sit in one sticky bar, with top-level categories added to the chips. The sticky offset is measured from Elementor's header at runtime so the bar never slides underneath it.

## 1.3.2 - 2026-09-06

- Restored the case study template design, now rendering the project's real content inside it. The earlier version dropped media-only projects for two reasons: it tested "is the content empty?" with `wp_strip_all_tags()`, which returns an empty string for a post whose content is just an embed, and it passed content through `wp_kses_post()`, which strips `<script>` (the Aparat embed). Content is now output with `the_content()` — unsanitized and not emptiness-tested by stripping tags — so Elementor-built content and script embeds render intact.
- Replaced the `the_content` filter from 1.3.1 with the template again, so the case study layout is ours rather than Elementor's single template.

## 1.3.1 - 2026-09-06

- Fixed single portfolio pages losing their media. The `single-astra-portfolio.php` override was hijacking the whole single-portfolio route, so neither the Elementor Theme Builder single template nor the post's own Elementor content rendered — which is where project media lives (e.g. the Aparat video embed on persia-khodro-detailing-teaser). Removed that template entirely.
- Case study sections (info, challenge, strategy, gallery, related projects) are now appended through a `the_content` filter instead, so Elementor keeps rendering the page and these only appear when the fields actually hold data.
- Removed the case-study header part and its styles; Elementor already renders the cover and title.

## 1.3.0 - 2026-09-06

- Rebuilt Explore on Pinterest's explore-page structure, analyzed from reference screenshots:
  - Removed the filter sidebar entirely. Search is now a full-width pill at the top; filters moved to a horizontal chip row (sort, project type, service, industry, subcategories, tags) so all real taxonomy filtering is preserved without the sidebar.
  - Categories are now photo-backed rectangular tiles with the name overlaid (Pinterest's "ideas" shelf), replacing the circular avatar rail.
  - Cards are chromeless: a rounded image with the title beneath, darkening on hover. Removed the badge, description, client line, service chips, quick-view pill, and arrow — that metadata lives on the case study page.
  - Grid is now fixed-width auto-fill columns (150/180/236px by breakpoint) so column count follows the viewport like Pinterest, instead of hard-coded 4/5/6.
  - Replaced the stat hero with a section heading plus a one-line muted summary.
- Removed the now-dead hero, filter-panel, and category-rail template parts, and ~260 lines of sidebar/drawer/counter JavaScript.

## 1.2.7 - 2026-09-06

- Added a Pinterest-style "مشاهده پروژه" quick-view pill that reveals on the card image on hover (Pinterest's Save-button pattern), in Fahar's gold accent.
- Removed the Explore grid's content-width cap so it fills the full available width edge-to-edge at desktop widths, instead of being boxed into a narrower centered column — closer to Pinterest's minimal-chrome, full-bleed grid.

## 1.2.6 - 2026-09-06

- Added a Pinterest-style horizontal category rail (circular thumbnails, fast jump) above the Explore grid, in Fahar's own dark/gold system rather than Pinterest's white canvas. Complements the plain-list sidebar filter; doesn't replace it.
- Added a denser 5/6-column grid breakpoint at very wide viewports (≥90rem) for a tighter, more Pinterest-like pack at desktop scale.

## 1.2.5 - 2026-09-06

- Redesigned the portfolio experience from a project gallery into a case study library:
  - Added `portfolio_service`, `portfolio_industry`, and `portfolio_type` taxonomies on the existing `astra-portfolio` post type (not a new CPT — the live post type and its data stay intact).
  - Added a native case study meta box (no fields-plugin dependency): client name, year, challenge, strategy, a gallery picker, and a featured-project flag.
  - Added a full case study single template (`single-astra-portfolio.php`): cover, info panel, Challenge, Strategy, Creative Direction (post content), a final-results gallery, and related projects by shared industry/category. Every portfolio card now links here instead of out to an external site or raw media file.
  - Added a real-data Explore hero: page title, subtitle, and live project/industry/service counts (a "years of experience" stat is supported via a filter but omitted until set — not fabricated).
  - Extended the Explore sidebar with Service/Industry/Project-type filters alongside the existing category/tag filters, and gave featured projects a wider card in the grid.
  - Added CreativeWork/Organization/ImageObject JSON-LD structured data on case study pages.
  - Note: the brief asked to bump to 1.2.4, but that version already shipped in the prior change; this continues the real sequence at 1.2.5 instead of reusing a released version number.

## 1.2.4 - 2026-09-06

- Fixed the header search trigger reading as a flat black circle (its near-black badge had no visible edge against the equally dark header). It's an Elementor-authored header widget, not a template in this repo, so only its color surface is overridden here: an elevated dark surface with a subtle Desert Gold-tinted border, gold on hover — one of the few intentional accent moments, matching the search-action convention from the original brand reference.

## 1.2.3 - 2026-09-06

- Sidebar categories now render as a plain list (no thumbnails), with working expand/collapse for subcategories.
- Fixed the Explore results grid hugging the start edge instead of staying centered when the sidebar is open and the viewport is wide/zoomed out.
- Added search and category icon buttons to the collapsed (desktop) sidebar rail; clicking either expands the sidebar and focuses the corresponding control.
- Removed the gold hover color on portfolio card titles (lift/zoom/shadow already signal interactivity) and improved card meta text legibility (larger size, higher-contrast color), per the design system's guidance to reserve Desert Gold for occasional emphasis, not routine decoration.

## 1.2.2 - 2026-09-06

- Added real sort options to the Explore page (Latest, Oldest, A–Z by title), preserved across filters, search, and infinite-scroll pagination. "Popular"/"Trending" sorting is intentionally not included yet: no view/like data exists in the theme, and per docs/LIKES-ARCHITECTURE.md that data is owned by a not-yet-built companion plugin, not the theme.

## 1.2.1 - 2026-09-06

- Added hover motion to portfolio cards (lift, image zoom, elevated shadow, gold title accent) using existing Fahar tokens, with a `prefers-reduced-motion` fallback.

## 1.0.0 - 2026-08-08

- Renamed and normalized the Hello Elementor child-theme metadata for Fahar.
- Added a modular, guarded PHP bootstrap and integration boundaries.
- Added RTL-first design tokens, frontend CSS layers, and vanilla JavaScript scaffolds.
- Added accessible portfolio, navigation, header, and footer template boundaries.
- Added conservative `theme.json` editor defaults and project documentation.
