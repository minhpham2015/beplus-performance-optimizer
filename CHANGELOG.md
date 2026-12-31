# Changelog

All notable changes to this project are documented here (dev-facing —
see `readme.txt` for the user-facing WordPress.org changelog).
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [2.0.0] - not released

### Changed
- **New settings page.** A grouped menu replaces the tabs, with one page per topic: Cache Files became Page cache, JavaScript, CSS and Images; Advanced became Fonts, CDN and Exclusions; Resource Hints moved to Preloading and Browser Cache to Page cache. The Overview shows the five steps of a page view, what is stored and what needs attention. Rarely used settings are in collapsed sections, marked "In use" when set. Safe Testing and "Clear all cache" are in the header of every page. A bar appears when something is not saved yet (number of changes, Discard, warning on leaving). Works on phones and right to left. Option names, saved values and handlers are unchanged; links to the old tabs still open the right page. Styles of the page moved to `assets/css/admin-settings.css`.
- The "MCP (Pro)" tab is now the page "Beplus Pro", which compares this plugin and the add-on. It can be hidden, and shown again right after hiding. Information only.
- **Recommended Settings no longer asks for a plan or a level.** It shows one recommendation, detected from the site (shop, membership, large site, Elementor); the detection runs again on the server when it is applied. `BEPLUSPB_Recommendations` keeps its levels for add-ons. Delay JS that is already on is left on, with a warning (`keep_own_choices()`).
- Overview: the "All optimizations" switch is now "Optimize this site", in a line of its own that says what on and off mean; while it is off the score has a "Turn on" button. "What works" is folded while something is left to improve.
- **After an update from before 2.0.0 a notice asks to check the site** (Dashboard, Plugins, Updates, settings page), until an administrator confirms it. `bepluspb_seen_version` (not autoloaded) holds the confirmed version; settings without it come from an older version, new installations never see it. Test: `tests/test-update-notice.php`.
- **Notices of WordPress and other plugins take one line on the settings page** ("1 notice from WordPress or another plugin"), opened on demand; it says when one is an error. Own notices and "Settings saved" stay visible: class `bepluspb-notice`, for add-ons too.
- Settings descriptions are one or two short sentences; the details moved behind "Learn more" (`BEPLUSPB_Admin::more()`).
- **Texts and order of the settings.** One spelling (sentence case, "Clear" instead of "Purge") and one name per option on every screen. Single-option sections were merged: "More options" (Page cache), "Exclusions" and "Advanced" (JavaScript), "Exclusions" (CSS, Images). Remove unused CSS moved up to the main CSS switches, the release timing of Delay JS shows only in Advanced mode, Heartbeat is collapsed. Page cache "Preload" is now "Rebuild the cache automatically", "Exclude Pages from Cache" is "Exclude pages from cache and minify", and says what still runs there. No option key changed.
- **Preloading** went from five cards to two. **Images** hides the settings of the other lazy load method (values are kept) and gives Priority images their own card. **Cloudflare** starts with the API Token. **Exclusions** shows the rules for active plugins, the rest is collapsed.
- **Navigation mode** (Preloading): the three choices use the whole card and stand in one line, or below each other on a narrow screen; they no longer break into two and one.
- System status is shorter: PHP and WordPress side by side, extensions in a grid, folders, server, plugin and active plugins in collapsed sections that say how many rows need a look.
- **Object cache, "Install or remove":** space between the notice and the buttons; an older drop-in shows "Installed, needs an update" and an "Update drop-in" button, and the warning goes away once it is updated. Main buttons no longer turn blue when focused.

- **Admin bar menu, LCP Analyzer, Critical CSS Generator and the "cache cleared" message** redesigned. The old menu panel was collapsed by core's `#wpadminbar *` reset: ring, spacing and status dot were 0 px wide. The two tools share `assets/js/panel.js`; the LCP time is rated with Google's limits (2.5 s, 4 s), the generator shows its progress per screen size. The clear result (`purge_summary()`) is in words and leaves out what is switched off.
- **Admin bar menu, second pass.** The item is a bolt icon, "Beplus" and the state in a word (On, Testing, Off); the full name and state are in the menu and in screen reader text (`admin_bar_state()`). Order: state, "Clear all cache", what is stored, tools for the page, Settings (new node `bepluspb-settings`: on touch and with Enter the item only opens the menu). Page cache shows "Paused" during Safe testing, Cloudflare has a row when it is on, "View without optimizations" is left out when everything is off, and `?bepluspb_off=1` says so. Now also on phones, as an icon (core hides unknown items below 783 px; on a network it stays hidden where it would not fit). Form, buttons and rows use `all: unset` against theme CSS. The ids, nonces, actions and links are unchanged.

- **Overview: optimization score** (`BEPLUSPB_Health`). Percent, verdict and a list of what is left and what works. Only optimizations that fit the site count (the recommended plan); object cache, CDN and Cloudflare are "Extras" outside the score. A check opens the home page twice as a visitor and reads page cache hit, compression, browser cache and missing files of the plugin; it runs by itself after a settings change or once a day, only while the Overview is open. Stored in `bepluspb_health` (not autoloaded). Not a PageSpeed score.

- **Browser cache card: measured, not guessed.** It shows for CSS and JavaScript, images, fonts and compression whether the server really sends the headers, and for how long, on nginx, Apache and LiteSpeed. `BEPLUSPB_Health::check_files()` opens four WordPress files of this site (fixed list, no redirect, no cookie); the browser of the administrator looks too when the server cannot reach itself or a proxy is in front (`wp_ajax_bepluspb_browser_cache` accepts headers only, never an address). Runs when the card is on screen without a result, once a day, or with "Check again"; stored in `bepluspb_browser_cache` (not autoloaded) and used by the Overview score. Code in the new trait `trait-bepluspb-admin-browser-cache.php`.
- **New lines for nginx, tested with nginx 1.24.** The old block used regex `location`s: they won over the site's own ones and served files that the configuration blocks (403 became 200), dropped its `add_header` headers, broke `X-Accel-Redirect` and sent two `Cache-Control` headers. Now a `map` and `expires $bepluspb_expires`, no `location`; a `Cache-Control` the site sets itself stays. Shown as steps with Copy buttons, folded away once it works.

- **Settings page without JavaScript.** Menu entries are links, `:target` opens their page (attached add-on pages too), and the save bar and the phone menu are visible. Before, no page could be opened or saved. With JavaScript nothing changes, except that Ctrl/Cmd-click opens a page in a new tab.
- CDN: QUIC.cloud is no longer given as an example. It works through DNS and has no address to paste; the page now says to leave the CDN off for it and for Cloudflare.

### Added
- **YouTube preview image** (`lazy_html_youtube`, HTML lazy load, default off). A YouTube `<iframe>` shows the preview image and loads the player on click. The `<iframe>` stays and gets a `srcdoc` with the image and a link to the player, so there is no layout change and no script on the page. Every feature in `allow` names the player's origin (without one, a `srcdoc` frame gives it to the page and the video would not start). Left alone: playlists, live channels, `autoplay=1`, `enablejsapi=1`, `sandbox`, consent plugins' markers, the usual exclusions, pages with a CSP. Filters `bepluspb_lazy_html_skip_youtube`, `bepluspb_lazy_html_youtube_image`. Tests: `tests/test-lazy-html.php`, `docs/youtube-preview-browser-test.js`.
- **Delay JS: "Never delay these services and plugins"** (`js_delay_skip`, `BEPLUSPB_Delay_Rules::services()`/`site_plugins()`): 33 third-party services and the site's active plugins to tick, for every page. Delay only, not Defer or Minify. Services also match their inline snippet; plugins match by folder.
- Fix: Delay JS (Simple) with Minify JS on: a Delay-only keyword from the original address (`plugins/name/`) did not match the renamed file. Rules now look at the registered address too.
- **Settings search** in the header. `admin.js` builds it from the rows on the page (add-on pages included, field contents left out); choosing a result opens its page and collapsed section.
- **Filter `bepluspb_admin_tab_meta` for add-ons:** menu group, icon, badge and introduction of an added page, or `attach` to show it below a built-in one. Pages of add-ons that do not use it are listed under "Insight".
- Fix: any switch that saves by itself (All optimizations, Safe testing, Recommended settings) emptied `auto_exclude_off`: `BEPLUSPB_Compat::sanitize_skipped()` did not accept its own stored form. In 1.3.10 and earlier too.
- **Export & import page** (Site care). Export says what is and is not in the file; import takes a chosen or dropped file and lists the changed settings by page, with links, until they are saved or discarded. The result is compared with the saved values, so choosing the same file twice still says "not saved". A file that is too large has its own message. `#bepluspb-transfer` still leads there; the page id `transfer` is now taken for add-ons (`bepluspb_admin_tabs`). A link in a settings page to another page keeps the keyboard focus.
- Export and import of settings, and "Set this page back to the defaults" on every settings page. Both run in the browser and only fill in the form: no upload endpoint, saving uses `sanitize_options()`. Secrets and single-site values (Object cache, Cloudflare, CDN address, priority images, font preload) are neither exported nor imported.
- Layout review: exclusion rules are stacked on phones ("Skip" was cut off), even space between buttons, select arrows no longer touch the text, "Serve WebP/AVIF images" says that it needs the CDN, "Remove stylesheets" is under Advanced like "Remove scripts", no "Apply recommended" button when there is nothing to apply. Search also finds "backup", "restore" and "reset".
- Below 960 px the menu is a list behind a button that names the open page.
- System status: "Copy report" (plain text, made in the browser, nothing is sent).
- Critical CSS Generator: no longer says it replaces a saved entry when there is none.
- Filter `bepluspb_ccss_generator_config`: an add-on can offer a second place to save generated critical CSS to (for example this page only).
- Filter `bepluspb_show_recommendations`: an add-on that chooses the settings itself hides Recommended settings on the Overview.
- Safe Testing is saved at once (`wp_ajax_bepluspb_toggle_safe_mode`, nonce, then `manage_options`).

### Fixed
- **Object cache could bring back old settings (theme, active plugins, options).** Keys left in Redis/Memcached were read again after the drop-in had been removed and installed again, Object cache switched off and on, or the backend had been unreachable while the database changed. An empty file `wp-content/.bepluspb_oc_stale` now records this; the drop-in flushes the keys of this site before it reads anything while the file exists. New drop-in build: sites must press "Update drop-in" once. Test: `tests/test-object-cache-stale-backend.php`.
- **Critical CSS did not help on phones when a stylesheet has its own screen size** (`media="(max-width:767px)"`, for example Elementor's `base-mobile.css`): such a link stayed render-blocking. On a page with Critical CSS it is now loaded as `print` and gets its `media` back in `onload`. Only width, height and orientation queries (`SCREEN_SIZE_MEDIA`); `print`, `prefers-*` and pages without Critical CSS are unchanged.
- **The Critical CSS generator dropped the `media` of a whole stylesheet** (and of an `@import`), so rules for phones applied to every screen. They are now wrapped in `@media`. Generate again to get this in a saved entry.
- **Critical CSS made for another theme caused a flash of unstyled content.** An entry kept being printed after a theme switch, and a page with an entry defers every stylesheet, so the first paint had the rules of the old theme. Entries now record the parent and child theme (`theme`, `BEPLUSPB_Critical_CSS::theme_id()`); one that does not fit (`theme_state()`) is skipped by `css_for_request()` and the stylesheets load normally. Nothing is deleted: the entry works again when its theme is back. Older entries without a theme are skipped only when their `url()`s point into another theme's folder and never into the active one; the rest stay in use and `switch_theme` notes the previous theme on them. "Saved Critical CSS" says which entries are not used or have an unknown theme. The late (footer) stylesheets follow the decision made in `wp_head`.
- **Critical CSS Generator: "Skip to content" and off-canvas menus showed up in the first paint.** Elements positioned out of the window were not analysed, so the rule that hides them was missing. Elementor moves screen reader text away for logged-in users only (`common.min.css`), so every page generated on such a site jumped by a line.
- **Pages without styles and an always-empty page cache when a theme rewrites a stylesheet on every page view.** Minified files were named after the source's mtime. Ocean Extra (local Google Fonts) writes the same bytes on each view, so every view made a new name, deleted the file other pages still linked (404) and purged the page cache. Names now come from the content (`BEPLUSPB_Minify::source_hash()`), for "Inline all CSS" too, and "Remove unused CSS" no longer compares mtimes. A file being written at that moment is served as it is.
- **Remove unused CSS: 403 for its files when the web server and PHP run as different users.** `write_deduplicated_cache()` kept the 0600 mode of `tempnam()`; files are now 0644 and older ones are rebuilt under a new name.
- **HTML lazy load: "Skip the first images" now counts the priority image.** An image with `fetchpriority="high"` was left alone without using one of the N places, so N more images loaded at once and competed with it. Images skipped for another reason still use no place. Inline backgrounds (`lazy_html_bg`) kept their own first N eager wherever they were on the page; a background after the first lazy image is now lazy too. Test: `tests/test-lazy-html.php`.
- The notice about another lazy-load plugin also appears with the "WordPress Core" method, and only while lazy loading is on.
- **Lazy load ("WordPress Core" method) removed the lazy loading it should manage.** For images in post content WordPress 6.4+ passes `loading`, `fetchpriority` and `decoding` as `null` when the tag does not have them; `BEPLUSPB_Images::filter_attributes()` took `null` for the author's own value (`array_key_exists()`), so `loading="lazy"`, `fetchpriority="high"` and `decoding="async"` all disappeared and the page loaded more images than without the plugin. Now `isset()`. Test: `tests/test-lazy-load-v2.php`.
- **Lazy load ("WordPress Core" method): "Exclude by CSS class" and "Exclude by element ID" had no effect on images in post content.** Core does not pass their class and id to that filter; they are now read from the tag in `wp_img_tag_add_loading_attr` (`filter_content_loading()`), which Core only runs when the author set no `loading` attribute.
- Saving the settings on nginx, or with a locked `.htaccess`, switched "Enable browser caching" off and removed its rules, because the form had no such field. Only a form that offers the switch (marker `cache_headers_form`) can switch it off.
- "Clear all cache" pressed twice in a row showed an error without the reason. Closing an analyzer panel while it was working opened it again.
- System status no longer calls multisite unsupported (fixed in 1.3.9); the browser caching switch says that a network shares one `.htaccess`.
- A switch used in Recommended Settings was reverted by the next "Save" on the same screen.

## [1.3.10] - 2026-12-23

### Fixed
- **HTML minification, Remove Unused CSS and the CDN's full-page rewrite did nothing on classic themes with WordPress 6.9+, and only one of the three worked when several were on.** Each collected its own buffer at `shutdown` priority 0 only if it was the top one. Core's template enhancement buffer (6.9+, classic themes) is opened later and closed at priority 1, so it was always on top; with several features on, the outermost was tried first. They now work in the callback of their own buffer (`BEPLUSPB_Utils::transform_buffer()`), whoever closes it, and Remove Unused CSS builds its files at `shutdown` priority 2 (`build()`), after the page was sent. The "expected to close output buffer" debug lines are gone. Test: `tests/test-page-buffers.php`.
- **Delay JS (Advanced): the first click on an Elementor widget was lost** (an accordion had to be clicked twice) when the browser already had the site's files. The captured click was replayed as soon as the delayed scripts had run, before Elementor's own handler files, which it loads by itself, had attached their listeners. The replay now waits until no such script (same site or `/wp-content/`) has been pending for 150 ms, 1 s at most (about 2 s with the runtime's own limit). Second cause: while a dynamically added script was loading, the runtime waited for `requestIdleCallback` without a timeout, and Chromium does not call it on a page that is not repainted (a tap on a phone), so the click stayed held; it now has a 50 ms timeout. Tests: `docs/delay-js-browser-test.js` (part 4), `tests/test-delay-advanced-first-click.php`.
- **Settings page layout.** The Dashboard no longer runs off the side of phones and tablets (the Recommended Settings table becomes one block per setting on phones), and the fields of Cache Files, Cloudflare and Object Cache stay inside the screen. On phones the tabs are one scrolling row instead of six. A link to a tab opens at the top of the page. The "Setting" column is wide enough for its notes.

### Changed
- Tabs with many cards (Cache Files, Advanced) have a row of buttons that jump to each card, and Save Settings stays at the bottom of the screen. Tab labels have no emoji any more, like the tabs added by add-ons. Clearer tagline.

## [1.3.9] - 2026-12-22

### Fixed
- **Page Cache on multisite: every site has its own configuration and pages.** All sites wrote one `wp-content/.bepluspb_pc.php`, so the site saved last imposed its lifetime, hosts and exclusions on the network (the others silently stopped being cached) and switching Page Cache off on one site switched it off for all; clearing one site cleared all. Now: per-site config, page root and address pointers (`BEPLUSPB_Page_Cache_Engine::SITES_DIR`), shared `advanced-cache.php` removed only with the last site that uses it; purge, statistics, size limit and WP-CLI (`--url`) act on one site; plugin/theme/user changes clear the whole network; archived, deleted or moved sites are dropped at once; network deactivation and uninstall clean every site. The old shared file and pages are removed on the first sync and each site sets itself up on its next visit. Single-site installations are unchanged. Tests: `tests/test-page-cache-multisite.php`, and live on WordPress 7.2 (subdomain and subdirectory networks).
- **Object Cache on multisite (security).** The drop-in and its config serve every site, but any site's administrator could rewrite them: saving any setting on a site without Object Cache switched it off for the network, and a site administrator without network rights could point the whole network at another Redis/Memcached server (whose data, e.g. user roles, every site trusts), install or remove the drop-in. Now only a network administrator on the main site can (`BEPLUSPB_Object_Cache::is_managed_here()`); other sites show a note.
- **Object Cache drop-in: data of one site read as another's after `switch_to_blog()`.** The in-memory layer ignored the site, so options and posts of the previous site were returned, and could be saved to the wrong one.
- **Object Cache drop-in: PHP objects are no longer stored.** They came back as incomplete objects (Hard Rule #2): on multisite `get_site()->blogname` was `null` with PHP warnings; on any site such entries were useless. They now stay in the request's memory; plain values and arrays are cached as before. New drop-in build `bepluspb-1.3.9-20261222`: installed copies must be reinstalled from the Object Cache tab.
- **Object Cache drop-in: a deleted option was still returned until the end of the request when Redis/Memcached could not be reached.** A forced read skipped the in-memory copy although it was the only one, so `delete_option()` could not update `alloptions`. New drop-in build id.
- **Delay JS on the WooCommerce cart and checkout.** In Advanced mode the block versions (the default of new shops) stayed an empty skeleton until the first interaction: the WooCommerce rule covers `woocommerce/assets/js/`, not `assets/client/blocks/` and the React files behind it. Both modes now leave these two pages alone while the rule applies (`BEPLUSPB_Compat::page_needs_scripts_now()`).
- **Heartbeat "Reduce" had no effect in the editors and post lists:** WordPress sets a 10-second pulse from JavaScript there. The interval is now also sent as `minimalInterval`, the floor core respects.
- **Automatic Exclusions: Elementor's slider and animation stylesheets** (`elementor/assets/lib/`) were still deferred by Non-Render-Blocking CSS.
- "Purge ALL Cache" and `wp bepluspb purge` always counted 0 cached pages; a repeated `wp bepluspb preload` said the URLs were queued again.
- **Object Cache: "Back up & replace" another plugin's drop-in** could not find the bundled file since the admin class was split, and tested the default server instead of the saved one.
- **Object Cache purge button** was always unavailable: the config was read without removing its guard line.
- Settings of the current site were kept in memory after `switch_to_blog()`, so code running for another site read the wrong ones.

### Changed
- **"AI Optimizer" tab is now "MCP (Pro)"**: information only about the separate Pro add-on, dismissible per administrator (user meta `bepluspb_hide_pro_tab`, `admin_post_bepluspb_dismiss_pro_tab`, removed on uninstall). No locked features or Pro code in this plugin.

### Added
- **Extension points for add-ons:** filter `bepluspb_admin_tabs` (add tabs, or remove the MCP (Pro) notice; built-in tabs cannot be removed or replaced) and action `bepluspb_admin_tab_panel` (drawn outside the settings form, no Save bar). Test: `tests/test-admin-extension-points.php`.
- **WP-CLI: `wp bepluspb status | purge [--cloudflare] | preload`** (`includes/class-bepluspb-cli.php`, `BEPLUSPB_CLI`). Loaded only when `WP_CLI` is defined; every command calls an existing method (`BEPLUSPB_Page_Cache::get_status()/purge_all()`, `BEPLUSPB_Minify::clear_cache()`, `BEPLUSPB_Page_Cache_Preload::start()`, `BEPLUSPB_Cloudflare::purge_all()`), reads no request data and never touches the Object Cache. `purge` mirrors the "Purge ALL" button; Cloudflare is purged only with `--cloudflare`. Exit code is non-zero when a local purge fails. Test: `tests/test-cli.php`.
- **Page Cache: optional size limit** (`page_cache_max_mb`, default 0 = no limit, max 10240). The daily cleanup (`BEPLUSPB_Page_Cache_Engine::gc()`) removes the oldest pages until the cache is at 90% of the limit, only after a complete directory walk (never from a truncated one). Checked once a day, not on every store, so the folder can briefly exceed the limit. Tests: `tests/test-page-cache-engine.php`, `tests/test-page-cache-settings-ui.php`.

## [1.3.8] - 2026-12-15

### Added
- **Delay JS: exclusions by page type, Delay-only box with `re:` and a debug report.** New `BEPLUSPB_Delay_Rules` (`includes/class-bepluspb-delay-rules.php`): "Exclude from Delay JS only" (`js_delay_exclude`, does not touch Defer/Minify, `re:<pattern>` lines), presets per page type (`js_delay_rules`: product, shop/categories, home; product and shop rows only with WooCommerce) for jQuery (off), WooCommerce front end, gallery, variations, PPOM and XStore, and `js_delay_debug`. Presets match the script HANDLE (Simple: `$handle`, Advanced: the tag id) as well as the URL because Minify JS renames files to `bepluspb-cache/{handle}-{hash}.js`; the existing dependency machinery keeps libraries and `-js-extra|before|after|translations` blocks of a kept script. Regular expressions are validated on save and capped (200 chars, 20 lines), subjects are truncated and a pattern that cannot run never matches (fail-open). Debug: administrator + option + `?bepluspb-delay-debug=1` gets the optimised page and an HTML comment before `</body>` listing DELAYED/KEPT scripts with the rule. Reported on a live XStore/WooCommerce/PPOM site where Delay JS (Advanced) held back the gallery, option buttons and PPOM fields until the first interaction. Groups for plugins/themes that are not active are hidden (detection by theme, plugin path, constant or class); builder groups for Elementor, Divi/Extra, Flatsome, Avada/Fusion, WPBakery and Bricks use handle prefixes (`elementor-*`, `flatsome-*`...), which are not verified against each product's source. **Scripts seen on these pages:** an administrator's debug visit (`?bepluspb-delay-debug=1`) stores the handles, shortened URLs and delayed/kept state of that page's scripts in `bepluspb_delay_seen` (`update_option( ..., false )`, valid handles only, max 200 per page type, written only when changed, never for visitors); the JS tab lists them per page type with checkboxes (`js_delay_rules[type][files]`, exact handles) and a "Clear this list" tick. Removed on uninstall. Test: `tests/test-delay-rules.php`.

## [1.3.7] - 2026-12-09

> Single release. The fixes below were tested on a live Elementor/XStore site through interim builds numbered 1.3.7 to 1.3.18; none of those was published, so they are folded into this one entry.

### Added
- **Delay JS: "Delay even if the script opts out"** (`js_ignore_optout`, default empty). Google Tag Manager for WordPress and PixelYourSite print `data-cfasync="false"` / `data-pagespeed-no-defer`, which makes Delay JS leave their scripts alone (and no code placed after Beplus can remove them: Delay JS (Advanced) opens the innermost output buffer, so it reads the HTML first). A script whose tag or inline code contains one of the listed keywords (e.g. `gtm.start`, `dataLayer`, `pysOptions`) is delayed anyway, in both modes. The built-in never-delay list (consent banners, `no-js` togglers…) and "Exclude JS Files" still win. `BEPLUSPB_JS::ignores_opt_out()`; Advanced Pass 1 tags such inline scripts with `data-bepluspb-force-delay` because Pass 2 no longer sees their code.
- **Page Cache and Status tab name the plugin that owns `advanced-cache.php`.** `BEPLUSPB_Page_Cache::foreign_dropin_owner()` recognises WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache, Cache Enabler, Breeze, Hummingbird, SiteGround Speed Optimizer, Comet Cache, FlyingPress, NitroPack, Powered Cache, Swift Performance and Hyper Cache from the first 8 KB of the file; the Cache Files tab shows "Detected owner" and the Status tab raises a warning (it says so when the owner is not recognised). Nothing is ever written to or removed from the foreign file.
- **Critical CSS: "Load the rest after the page has loaded"** (`critical_css_after_load`, default off). On pages that print Critical CSS the deferred stylesheets are no longer fetched at once (they competed with the first image for bandwidth): their links get an unfetched `rel="bpb-late-css"` and `BEPLUSPB_CSS::loader()` turns them into stylesheets at the `load` event (browser idle), or at the first scroll/click/key press if that comes sooner; every link keeps a `<noscript>` copy. Skipped when a CSP blocks inline handlers or when nothing was deferred.
- **Automatic Exclusions: XStore** (`BEPLUSPB_Compat` rule `xstore`). Detected by the `xstore` theme (parent or child) or the `et-core-plugin/et-core-plugin.php` plugin; keeps `themes/xstore/` and `et-core-plugin/` scripts out of Defer, Delay JS (Simple) and Minify JS. Not verified against the XStore source: if something still breaks, the faulty script URL or inline snippet is needed to extend the rule.

### Changed
- **CSS tab: dependent options are dimmed and explained.** "Skip Elementor CSS" (needs Inline All CSS), "Load the rest after the page has loaded" (needs Use Critical CSS), the Unused CSS safelist and URL excludes (need Remove Unused CSS) show a short hint and fade while their parent option is off; the "Critical CSS is not printed" warning appears live when Inline All CSS and Critical CSS are both ticked. The inputs are not disabled (a disabled field is not submitted, so saving would reset the stored value). `data-bpb-requires` / `data-bpb-conflict` in `assets/js/admin.js`.
- **CSS tab wording and warnings.** Non-Render-Blocking CSS, Inline All CSS, Skip Elementor CSS, Exclude CSS Files, Minify Inline CSS and the Critical CSS card now say how they interact (Critical CSS is not printed while Inline All CSS is on, with a visible warning when both are ticked; Elementor's stylesheets are deferred on pages with Critical CSS; Exclude CSS Files always wins). No behaviour change.
- **Critical CSS defers Elementor's stylesheets too.** On a page with a Critical CSS entry the Automatic Exclusions rules marked `replay` (Elementor's `elementor/assets/css/`, `elementor-pro/assets/css/`, `/uploads/elementor/`) no longer keep its CSS blocking (`bepluspb_exclude_list( $opts, 'css', 'critical_css' )`); without an entry nothing changes. The administrator's own Exclude CSS box still wins.
- **Delay JS (Advanced) delays Elementor and XStore scripts.** Automatic Exclusions rules marked `replay` (Elementor, XStore) are not applied to Advanced delay: that mode replays every script in its original order, so there is no dependency to protect, and keeping them out defeated it on those sites and caused partial-exclusion errors. Simple delay, Defer and Minify still keep them out; WooCommerce, payment/CAPTCHA scripts, the built-in list and the administrator's own box apply to Advanced as before. `bepluspb_exclude_list()` and `BEPLUSPB_Compat::exclusions()/automatic()` take an optional `$context` (`'delay_advanced'`). Tests: `tests/test-compat-excludes.php`, `tests/test-delay-js-advanced-excluded-deps.php`.
- **Critical CSS size limit raised from 150 KB to 250 KB** (`BEPLUSPB_Critical_CSS::MAX_BYTES`): a real Elementor home page produced 155-195 KB for the first screen. Worst case for the (non-autoloaded) option row is 40 entries x 250 KB.
- CLAUDE.md documents the Delay JS exclusion rules, the ASCII-only Critical CSS storage and the Settings API trap behind the Cloudflare zone bug.

### Fixed
- **Delay JS (Simple): libraries of a script that is not delayed were delayed.** Elementor's `frontend.min.js` (excluded by the `elementor/assets/js/` rule) ran at once while `backbone-marionette`, `smartmenus` (under `elementor*/assets/lib/`) and `jquery-ui-core` were swapped for placeholders: `Marionette is not defined`, `smartmenus is not a function`, `unsupported pseudo: focusable`. `BEPLUSPB_JS::delay_scripts()` now also leaves alone every recursive dependency of an enqueued script excluded by rule (`dependencies_of_undelayed_scripts()`); the Elementor rule covers `elementor/assets/lib/` and `elementor-pro/assets/lib/`. The cache is rebuilt only when scripts are registered/enqueued (its signature must not include `to_do`/`done`, which change per printed script). Test: `tests/test-delay-js-excluded-deps.php`.
- **Delay JS (Advanced): the data and libraries of an undelayed script were delayed.** `elementorFrontendConfig`, `React`, `wp is not defined`, empty `etheme_product_grid`: the inline `<handle>-js-before|extra|after|translations` blocks and the WordPress libraries (`wp-i18n`, `react`...) of a script that ran at once were rewritten to `javascript/blocked`. `rewrite_scripts()` now leaves alone every tag whose WordPress id belongs to such a script or its libraries (`undelayed_scripts_info()`, `id_is_undelayed()`). The Simple-mode never-delay handles (jQuery...) are not applied to Advanced, which replays jQuery with everything else.
- **Critical CSS: "over the size limit" and a false "Saved".** On a heavy page the Generator now leaves out embedded files (`data:` URIs of 1 KB or more) and their `@font-face`, then all `@font-face`/`@keyframes`, when the result exceeds the limit, and says so. `BEPLUSPB_Critical_CSS::save()` ignored the return value of `update_option()` and the stored CSS contained non-ASCII characters (icon-font glyphs): the option is serialized with byte lengths, a database that alters a character changes the length, `unserialize()` fails and `get_option()` returned `false` (row present, `longtext`, no error, 64 MB packet size), so the table stayed at "Nothing saved yet". `sanitize_css()` now turns every non-ASCII character into a CSS escape (`database_safe()`, invalid UTF-8 dropped) and `save()` reads the option back (after clearing its object-cache entries) and returns an error when the entry is missing or different. Tests: `tests/test-critical-css.php`, `tests/test-critical-css-admin.php`.
- **Cloudflare: every button reported "Request failed" although the request succeeded.** The success branch of `cfAjax()` called `onSuccess`, a name that is neither a parameter nor defined anywhere: a `ReferenceError` inside `.then()` was caught by the final `.catch()`. `cfAjax()` also never returned its promise, so the Test Connection button's `.then()` (matched zone display, enabling the other buttons) threw. A non-JSON answer (HTTP 403/500, WAF block, expired nonce `-1`, timeout page) now shows `HTTP <status>: <first 160 characters>` with a hint. Test: `tests/test-cloudflare-ajax-js.php`.
- **Cloudflare: Test Connection did not store the zone.** The Settings API runs `sanitize_options()` (the registered `sanitize_callback`) on every `update_option( BEPLUSPB_OPTIONS_KEY )`, including the AJAX handler's, and `sanitize_options()` deliberately keeps the zone already in the database: the token was saved, the new zone id/name were overwritten by the old empty values, so `purge_all()` answered "No Cloudflare zone configured". The handler now hands the zone to `sanitize_options()` through a private one-shot property (`$cf_zone_override`) for its own save only; the settings form still can never set a zone. Test: `tests/test-cloudflare-zone-persist.php`.
- **Cloudflare: "Check Status" for Development Mode showed only a dash.** The status answer carried an empty message; it now says whether Development Mode is ON or OFF.
- **Status tab: Elementor flagged as a conflicting caching/minification plugin.** The warning listed every flagged plugin, including page builders marked `info`; it now counts `warn` entries only (page builders still show in the plugin table). Test: `tests/test-status-conflict-warning.php`.

## [1.3.6] - 2026-11-30

### Fixed
- **Object Cache drop-in no longer hangs the site when Redis/Memcached is unreachable.** The drop-in connected with no timeout, so a down or filtered host cost up to 60 s (`default_socket_timeout`) on every request. It now uses a 1 s connect timeout and a 2 s read timeout. New drop-in build `bepluspb-1.3.6-20261130b`; sites keep the old file until the admin reinstalls it from the Object Cache tab.
- **`users` and `site-transient` can no longer be persisted.** They hold PHP objects that cannot survive `unserialize( allowed_classes => false )`. The drop-in and the config writer now always keep them non-persistent, even when an older saved option or the Non-Persistent Groups box says otherwise (this brought back the "incomplete object" fatal of 2026-09-16).
- **Dashboard switches no longer reset default-on options.** The Cache master switch, quick-enable buttons, the Recommended Settings switches and Apply/Restore saved the raw options row, which `sanitize_options()` then re-read with every missing checkbox as "off". They now go through `bepluspb_save_options_row()`, which merges the defaults first. Test: `tests/test-options-row-save.php`.
- **Uninstall is complete and safe.** It no longer calls `WP_Filesystem()` (a fatal on hosts that need FTP credentials, which aborted the rest of the cleanup), removes the Remove Unused CSS token files (`ucss-tokens-*.txt`) and lock/temp files that were left behind in `uploads/bepluspb-cache/`, and on a multisite network cleans every site instead of only the current one.
- **Browser caching:** images and fonts are `immutable` only when the URL carries a version query string (a file replaced under the same name is revalidated on reload); `Header setIfEmpty` is wrapped in an Apache >= 2.4.7 guard so older Apache versions do not answer 500. Existing sites get the new rules when Browser Caching is saved again.
- **Drop-in replacement** reports the real backup error instead of "Target changed before activation", and its backup retention no longer uses `glob()` on the `wp-content` path.
- **Object Cache drop-in:** `wp_cache_init()` reuses the instance the file creates at load instead of opening a second backend connection, and `wp_cache_replace()` can replace a cached `false`.

## [1.3.5] - 2026-11-19

> Version bump and user-facing text only: the features below are the former `[Unreleased]` entries.

### Changed
- **The settings page's own CSS/JS are versioned by file modification time** (`bepluspb_asset_version()`: plugin version + `filemtime`), not by the bare plugin version. Every build of 1.3.5 used `?ver=1.3.5`, so a browser, CDN or cache plugin kept serving an older `admin.js` after the files were replaced (the new Recommended Settings switches then looked usable but did nothing). Applies to `admin.js`, `admin.css` and `adminbar.js`.
- The Recommended Settings switches are rendered disabled and enabled by `admin.js` once its handler is attached, with a visible hint to hard-reload, so a stale or missing script can never leave a switch that looks usable but saves nothing.

### Added
- **Recommended Settings: a switch per option, saved by AJAX** (Dashboard; `wp_ajax_bepluspb_toggle_recommended` → `handle_ajax_toggle_recommended()`; `BEPLUSPB_Recommendations::toggleable()` / `toggle_notes()`). Each of the 15 on/off options the plan manages (Lazy Load, Minify CSS/JS Files, Defer, Delay JS, Non-Render-Blocking CSS, Remove Unused CSS, Inline All CSS, Minify Inline CSS, Minify HTML, Remove Emoji/oEmbed, Browser Caching, Predictive Navigation, WooCommerce assets) can be switched Active/Inactive one at a time without leaving the page. The switches sit inside "Exact changes before save": each row of the plan (for the chosen site type and level) has its own switch, so only the options the plan wants changed are listed (the Predictive Navigation mode is applied with "Apply Recommended"); the Current column updates and the row turns green once it matches the plan; the risky ones carry a warning. Nonce first, then `manage_options`; only the keys of `toggleable()` are accepted (never credentials, text fields, the master switch or the Predictive mode); the RAW saved row is modified (no defaults merged in) and only that one key changes; Browser Caching adds/removes the `.htaccess` rules by hand and refuses to turn on when `.htaccess` is not writable; the switch reverts if the request fails. Settings changes still purge the Page Cache through the option hooks. Test: `tests/test-recommended-toggles.php`.
- **Heartbeat Control** (Cleanup tab; `BEPLUSPB_Heartbeat`; options `heartbeat_dashboard`, `heartbeat_editor`, `heartbeat_frontend`, `heartbeat_interval`; all default "WordPress default"). Per location: *Reduce frequency* (raises the `interval` WordPress hands to `heartbeat.js` to 15-120 s, never lowers one that is already longer) or *Disable* (deregisters the `heartbeat` script, at `admin_enqueue_scripts` / `wp_enqueue_scripts` priority 1). Locations: Dashboard (every wp-admin page except the editing screens), Editor (`post.php`, `post-new.php`, `site-editor.php`, `widgets.php`, `customize.php`) and Front end. The editor can only be reduced, not disabled: block editors list `heartbeat` as a script dependency, so deregistering it would stop them from loading; the Customizer preview keeps the script too. Runs from `plugins_loaded`, independent of the master cache switch and of the administrator gate, because most of the traffic it saves comes from wp-admin. No database access, no outbound request. Test: `tests/test-heartbeat.php`.
- **Recommended Settings: levels Safe / Balanced / Strong** (Dashboard, next to the site profile; `BEPLUSPB_Recommendations::levels()`, `level_overlay()`, `plan_for( $profile, $wp_version, $builders, $level )`). *Balanced* is the profile plan exactly as before (default, nothing changes for existing users). *Safe* leaves out JS minify, Defer and HTML minify and keeps Predictive Navigation on its safe mode. *Strong* adds Non-Render-Blocking CSS and Delay JS (shops and membership sites never get Delay JS from a level). The level is applied before the page-builder overrides, so Elementor sites still keep render-blocking CSS and Delay JS off at every level, and Remove Unused CSS is never switched on by a level. The preview table shows the exact changes for the chosen level; the level is stored in the audit snapshot and "Restore Previous Settings" (single use, as before) undoes any level. Test: `tests/test-recommended-levels.php`.
- **Cloudflare: purge only the edited page's URLs** (Cloudflare tab, "Purge Edited Pages"; option `cloudflare_purge_on_edit`, default off; needs Enable Cloudflare Integration and the zone found by Test Connection). When a post is published, updated, unpublished or trashed, the plugin purges at Cloudflare just that post's address (`__trashed` suffix removed), the old address when the slug, parent or date changed, the home page, the posts page or post type archive, its category/tag/other public taxonomy archives (max 10 terms per taxonomy), the author archive and the main feed: `POST /zones/{id}/purge_cache` with `files`, in chunks of 30. One purge per request (queued, sent at `shutdown`, after `fastcgi_finish_request()` when available), 8 s timeout. More than 60 addresses (a bulk edit) purge the whole zone once instead, at most once a minute. Only runs for saves in wp-admin, over REST, from WP-Cron (scheduled posts) or WP-CLI, never on a visitor's page load; drafts, revisions, autosaves and non-public post types are ignored. The URL list comes from the post only (never from request data), is limited to this site's own scheme/host/port without credentials or fragments, and only travels to the Cloudflare API as text. The last result (time, count, success; no URLs, no token) is shown under the checkbox. Page 2+ of archives and date archives are not purged. Test: `tests/test-cloudflare-purge-urls.php`.
- **Automatic Exclusions** (Advanced tab, under Page Exclusions; `BEPLUSPB_Compat`; options `auto_exclude` (default on) and `auto_exclude_off`). A static list that ships with the plugin (no network, nothing stored): when a listed plugin or theme is active its files are kept out of Minify JS/CSS, Defer, Delay JS (both modes), Non-Render-Blocking / Critical CSS deferral and Inline CSS, and checkout-style pages out of the page cache, exactly as if the keywords were typed into "Exclude JS Files", "Exclude CSS Files" and "Exclude Pages from Cache". Rules: WooCommerce (its frontend JS/CSS; the cart, checkout and account pages under the site's own, possibly translated, addresses), Elementor / Elementor Pro, Divi / Extra / Divi Builder, Slider Revolution, Gravity Forms, and an always-on rule for payment and CAPTCHA scripts (Stripe, PayPal, reCAPTCHA, hCaptcha, Turnstile). The card lists every rule with "Found, applied / Found, not applied / Not found" and what it keeps out, and each rule has a Skip box. The saved Exclude boxes are never changed: front-end code reads the merged list through `bepluspb_exclude_list( $opts, $kind )` (administrator's entries first, then the automatic ones). Keywords are validated (4-200 characters, no quotes/angle brackets/control characters; page rules must be paths, so a shop page set as the front page cannot exclude every URL); developers can extend the list with the `bepluspb_compat_registry` filter (re-validated). Only ever turns optimisations off for the listed files. Test: `tests/test-compat-excludes.php` (also runs `defer_scripts()` / `delay_scripts()` against it); `tests/helpers/exclude-list.php` is the test double of the bootstrap helper for the older standalone tests.
- **Safe Testing** (Cache Files tab, top card; option `safe_mode_admins_only`, default off). While on, only logged-in administrators get the front-end optimisations (administrators normally see the untouched page, here it is the other way round) and everyone else sees the site as if the plugin did nothing. The Page Cache is paused (`BEPLUSPB_Page_Cache::is_enabled()` is false, so saving removes its config and drop-in and empties the stored pages) because a stored page would be served to visitors. Not covered, and said so on the card: `.htaccess` browser-cache rules, Object Cache, Cloudflare, Predictive Navigation, Heartbeat control. The admin bar shows "(Safe Testing)" while it is on, and the Page Cache card explains the pause.
- **`?bepluspb_off=1`: load one request without the front-end optimisations** (works for everyone, with the master switch on; like `?bepluspb-nodelay` it only turns things off and stores nothing). The response is sent with `nocache_headers()` and the page cache never serves or stores a URL with this parameter (it is not an ignorable tracking parameter). Admin bar (front end): "View without optimizations" / "Back to the optimized page". Test: `tests/test-safe-testing.php` runs the real `bepluspb_boot_frontend()` against stub modules.
- **Resource Hints** (Advanced tab, under Font Preload / Google Fonts; `BEPLUSPB_Resource_Hints`; options `resource_hints_preconnect` (max 4), `resource_hints_dns_prefetch` (max 10)). One third-party origin per line, `preconnect` with an optional `crossorigin` word for fonts/CORS. Output only (`<link>` at `wp_head` priority 1, front end, same gate as the other optimisers): the plugin never contacts these hosts. Every line is reduced to `scheme://host[:port]` and validated on save and again at output: http(s) only, no credentials, real DNS names (no IPs, no single-label hosts), the site's own origin is skipped, invalid lines are dropped with a notice. Test: `tests/test-resource-hints.php`.

## [1.3.4] - 2026-11-18

### Fixed
- **HTML lazy load: an `<img>` inside an attribute value broke the page.** `data-content='<img src="...">'`-style attributes (tooltips, popups, HTML in JSON) were converted like real images and the SVG placeholder's quotes ended the attribute early. Tags whose attribute values contain markup are now hidden from the engine together with scripts/styles/comments (tokens nested in them are restored first, since `strtr()` does not re-scan). Test: `tests/test-lazy-html.php`.
- **Delay JS (Advanced) rewrote scripts that are only text inside other markup.** Scripts inside `<noscript>`, `<template>` (blocked templates that are cloned later), `<textarea>` (changed what it shows), comments and attribute values were turned into `javascript/blocked`, and a conditional comment such as `<!--[if lt IE 9]><script ...>` before the first real script took the runtime with it, so nothing was released. Those blocks are now hidden while the page is rewritten (`BEPLUSPB_JS::protect_inert_markup()`); real `<script>`/`<style>` blocks are matched first, so a `"<!--"` inside a script does not start a "comment". Test: `tests/test-delay-js-builtin-excludes.php`.
- **Delay JS, Simple mode: scripts that run after the page has loaded missed their `DOMContentLoaded`/`load` listeners.** Contact Form 7 starts with `document.addEventListener("DOMContentLoaded", init)`: loaded late, that handler never fired, the form was not initialised and a submit reloaded the page (`delay.js` already held the submit, but replaying it was a plain reload). While the delayed scripts load, `delay.js` now holds back listeners for events that already happened (document `DOMContentLoaded`/`readystatechange`, window `DOMContentLoaded`/`load`/`pageshow`) and calls them once, in order, after every script has run and before a held form is submitted again; `addEventListener` is restored afterwards. Test: `docs/delay-js-browser-test.js` (it fails on the old `delay.js`).
- **"Exclude JS Files" now also keeps a script out of Minify JS**, as its description always said (it only affected Delay/Defer).

### Added
- **Priority Images: page types in the "where" field** (`single`, `single-post`, `single-page`, `single-<post type>`, `archive`, `blog`, `search`), next to `home`, `all` and paths. For pages of one type that share their LCP image (a banner in the template); `blog` is the posts page when it is not the front page, a path such as `/single/` is still a path. The LCP analyzer offers "Every page of this type (single-post)" as a scope on pages that have a type. `BEPLUSPB_Priority_Images::page_types()`/`primary_type()`; `scope_matches()` takes the types as an optional fourth argument.
- **HTML lazy load: no more page jump for images without `width`/`height`.** The placeholder now reserves the image's real proportions: taken from the `-300x200` suffix WordPress puts on generated sizes (no file access) or, for other files, from the file header (`getimagesize()`, at most 40 files per page). The URL is mapped to a file only inside the uploads folder (same host, `..`/NUL/backslash refused, `realpath()` + prefix check, image-extension allowlist, symlinks that leave the folder are not followed - Hard Rule #3). Nothing is added to the `<img>` itself: a theme without `height:auto` would stretch it. Filter `bepluspb_lazy_html_image_size`. Tests: `tests/test-lazy-html.php`.
- **HTML lazy load: `lazyloaded` class and events.** Once an image (or deferred background) is there it gets the class `lazyloaded` and fires bubbling `lazyloaded` (as lazysizes does) and `bepluspb-lazyloaded` events, so masonry/gallery scripts can re-measure. Test: `docs/lazy-html-browser-test.js`.
- **Notice when another plugin lazy loads images** (Lazy Load by WP Rocket, WP Rocket's own option, a3, BJ, Lazy Load, jQuery Image Lazy Load) next to the Lazy Load Method when "Rewrite the page HTML" is selected; filter `bepluspb_lazy_conflicting_plugins`. The description also says that scripts reading an image's `src` at start-up (some lightboxes) see the placeholder and that the class `skip-lazy` avoids it.
- **Delay JS: switch it off per request or per page.** `?bepluspb-nodelay` loads a page with Delay JS off (both modes) so the two versions can be compared; the `bepluspb_delay_js_enabled` filter does the same for chosen pages. The parameter only turns an optimisation off and such URLs are never page-cached (`query_is_ignorable()` is false for it). Test: `tests/test-delay-js-switch.php`.
- **Delay JS: release-delay presets** instead of a bare number: *Only after the first interaction* (0), *Soon after the page has loaded* (100 ms), *2 s*, *5 s*, *Custom*; the value is still stored in `js_delay_rdelay` (now capped at 10000 on save). The help text warns that analytics, tag managers, chat widgets and ads only start at the first interaction with `0`. The Status tab shows the setting in words.
- **HTML lazy load: inline background images** (`lazy_html_bg`, default off). An element with `style="background-image:url(...)"` gets `data-bpb-bg` and the loader applies the image near the viewport (same margin, slider-aware); a `<noscript>` style rule puts it back without JavaScript. Deliberately narrow: one plain `background-image:url()` of ordinary characters (the URL is later put back through the CSSOM and repeated in the no-JS rule, so quotes, parentheses, spaces and backslashes are refused), not the `background` shorthand, gradients, `!important` or CSS-file backgrounds; `skip-lazy`/`no-lazy`/`data-no-lazy`, the exclusion lists, the first N (shared `lazy_html_skip_first`) and the filter `bepluspb_lazy_html_skip_background` leave an element alone; nothing is changed when a CSP blocks the loader. The loader only carries the background code when the page has such an element. Tests: `tests/test-lazy-html.php`, `docs/lazy-html-browser-test.js`.
- **HTML lazy load: slightly smaller placeholder** (spaces instead of `%20` in the SVG data URI, 8 bytes per image; verified in Chromium). Measured on 38 converted images with 4-size `srcset`: +723 bytes each uncompressed, +43 bytes after gzip, most of it the `<noscript>` copy that keeps images visible without JavaScript. A shared 1x1 placeholder was rejected: with `height:auto` the browser would take the 1:1 ratio of the placeholder instead of the width/height attributes and the layout would jump, which is what the SVG `viewBox` prevents.
- **Delay JS, Advanced mode: Elementor entrance animations run on load.** Elementor starts them from its own script, which is delayed, so first-screen headings/buttons marked `.elementor-invisible` stayed hidden until the first interaction. `assets/js/delay-advanced.js` now reveals the ones inside the first screen on load (adds `animated <name>` for the current device mode, honours the animation delay, skips `trigger_source` widgets, removes the animation keys from `data-settings` so Elementor does not run it twice); elements further down are left to Elementor. Enabled automatically when Elementor is active (`ELEMENTOR_VERSION`); filter `bepluspb_delay_js_elementor_animations`. Port of WP Meteor's behaviour, with the animation name validated and the temporary `#elementor-device-mode` probe removed again. Test: `docs/delay-js-browser-test.js` (fails on the old runtime).
- **Attribution for the Advanced runtime** (derived from WP Meteor, GPLv3+): notice at the top of `delay-advanced.js` and a Credits paragraph in `readme.txt`. Compared with WP Meteor 3.4.10, our runtime already has the 1 s timeout for async scripts and extra fixes (module scripts, batched `document.write`, `pageshow` replay, null-safe jQuery `ready` mock), so it was not replaced wholesale; only the missing Elementor animation part was ported (Premium Addons mega-menu fix not ported).
- **Delay JS never delays what must run at once (both modes).** Built-in rules (`BEPLUSPB_JS::is_builtin_excluded()`, filter `bepluspb_delay_js_exclude`): consent/cookie banners (Complianz, Cookie Notice, CookieYes, Cookiebot, OneTrust, Iubenda, Borlabs, Usercentrics, Didomi…), Elementor's lazy-background script `lazyloadRunObserver` (its `.e-con:not(.e-lazyloaded){background-image:none!important}` rule hides container backgrounds until the script runs, i.e. until the first interaction when delayed), scripts that swap `no-js` for `js` (Divi, Avada, WooCommerce, WordPress themes), other lazy-load scripts (Rocket, lazysizes, Smush, Jetpack, Swift), New Relic. Matched against an inline script's content, a script URL, an id and (Simple mode) a handle. Scripts carrying the conventional opt-out attributes are left alone too: `data-no-optimize`, `data-no-defer`, `data-no-delay`, `data-cfasync="false"`, `data-pagespeed-no-defer`, `nowprocket`, `data-wpmeteor-nooptimize`. Tests: `tests/test-delay-js-builtin-excludes.php`, `docs/delay-js-browser-test.js`.
- **HTML lazy load: iframes** (`lazy_html_iframes`, default on): `loading="lazy"` on embeds, skipping iframes that already set `loading`, other lazy loaders' markers, `skip-lazy`/`no-lazy`, 0x0/1x1/hidden frames, `srcdoc`, blank/data frames, Gravity Forms/reCAPTCHA/GTM frames and the class/ID/filename exclusions. Works even when a CSP blocks the image loader (no JS involved).
- **HTML lazy load: sliders.** The loader observes the slider/carousel (Swiper, Slick, Owl, Flickity, Splide, Tiny Slider, Glide, Elementor image carousel) instead of its clipped slides, so all slides load when the slider is near the viewport (slides outside the clip never intersect on their own and stayed blank until they slid in). Test: `docs/lazy-html-browser-test.js` (fails without it).
- **HTML lazy load: configurable margin** (`lazy_html_threshold`, default 300 px, 0-2000), doubled on 2G/3G connections.

## [1.3.3] - 2026-11-18

### Fixed
- **Minify JS Files broke scripts that contain a regular expression ending in `\//`** (found with Contact Form 7 6.2.5: `n.replace(/^\//,"")` in its `index.js`; the console said "Uncaught SyntaxError: Invalid regular expression: missing /" and the form reloaded the page on submit). `BEPLUSPB_Utils::strip_js_comments()` claimed to handle RegExp literals but did not: it saw `//` inside the regex as a line comment and deleted the rest of the line, which in a one-line bundle meant the rest of the file (13,054 bytes became 1,283). Three changes: (1) regex literals are now recognised (by the preceding token: operator/opening punctuation/`return`-like keyword; doubtful cases such as `a++ /` count as division, copied verbatim and closed on the same line only) and copied untouched; (2) `BEPLUSPB_Minify::minify_js()` leaves bundler output (very long lines, i.e. already minified under a name without `.min`) alone; (3) the JS cache key is versioned (`j2`) so the broken copies already stored are regenerated. Also: the `/*! … */` licence comment no longer gets a doubled `!`. Not a Delay JS problem: the same file breaks without Delay JS. Measured on 245 real-world scripts (npm packages, WP Meteor, Contact Form 7): the old code left 10 of them with invalid syntax, the new code 0. Tests: `tests/test-minify-js.php`.

### Changed
- **Priority Images: the 4-line limit became a per-page limit.** The list can hold up to 100 lines (`MAX_ENTRIES`; "Could not save: The Priority Images list is full" at 4 lines was too tight once there is one line per page or page type), but one page preloads at most the first 4 lines that match it (`MAX_PER_PAGE`), because more preloads compete with the LCP image itself. One LCP analysis may add up to 8 rows (`MAX_INCOMING`). Tests: `tests/test-priority-images.php`, `tests/test-lcp-analyzer.php`.
- **Recommended Settings preview names options as the settings screens do** instead of printing raw keys (`minify_js_files`, `js_defer`, `js_delay`… now read "Minify JS Files", "Defer Non-Critical JS", "Delay JS Execution"; the master switch is "Cache Optimizations"; Predictive Navigation modes read Safe/Balanced/Fast). `BEPLUSPB_Recommendations::labels()`/`label()`/`value_label()`; a test fails when a managed or builder-overlay option has no label. The Status tab rows now use the same names too (they said "Master Cache Toggle", "JS Minification", "JS Defer", "JS Delay Mode" and the internal "JS Delay rdelay"). A scan of every translatable string and the admin scripts for option keys found nothing else. Test: `tests/test-recommendation-labels.php`.
- **Elementor's popup stylesheet is no longer render-blocking.** Elementor Pro prints `popup.min.css` (handle `e-popup`) after the popup markup at the end of the page, where the head buffer of Non-Render-Blocking CSS / Critical CSS cannot reach, so it stayed a blocking request in the Lighthouse chain. A `style_loader_tag` filter (`BEPLUSPB_CSS::defer_late_style()`) now gives stylesheets printed AFTER `wp_head` and listed in `bepluspb_late_css_defer_handles` (default `e-popup`) the same preload + swap + `<noscript>` treatment. Active when Non-Render-Blocking CSS is on, or Critical CSS is on and the page has an entry; never with Inline All CSS, a CSP blocking inline handlers (the head buffer's verdict is reused), or an excluded request; "Exclude CSS Files" still applies. Deliberately NOT all footer CSS: block/widget styles in the content could flash.

### Added
- **Lazy Load Method: "Rewrite the page HTML"** (`lazy_engine = html`, default stays `core`). The Core engine only adjusts what WordPress prints, so Elementor/theme images were never lazy-loaded and browsers fetch natively lazy images 1250-2500 px early. The new opt-in engine (`includes/class-bepluspb-lazy-html.php`, like "Lazy Load by WP Rocket", but written from scratch) works on the final HTML: every eligible `<img>` and `<picture>` gets an SVG placeholder with its width/height ratio, its URL moves to `data-bpb-src/-srcset/-sizes`, a `<noscript>` copy stays, and one small inline IntersectionObserver script (300 px margin) restores them. The first N eligible images (`lazy_html_skip_first`, default 2) and anything `loading="eager"`, `fetchpriority="high"`, `data-no-lazy`, `skip-lazy`/`no-lazy`, already handled by another lazy loader (`data-src`, `data-lazy-src`...) or matching the class/ID/filename exclusions are left alone. Never touched: `<script>`, `<style>`, `<noscript>`, `<template>`, `<textarea>`, comments and the `<head>`. Fails open: partial/non-HTML output is returned as is, a Content-Security-Policy blocking inline scripts degrades to native `loading="lazy"`, and the loader carries the usual `data-no-optimize`/`data-cfasync`/`data-wpmeteor-nooptimize` attributes. The buffer opens at `template_redirect` priority 2 (inside the CDN/HTML-minify buffers, outside Delay JS). Filter `bepluspb_lazy_html_skip_image`. Background images are intentionally not changed (Elementor lazy-loads its own). Tests: `tests/test-lazy-html.php`, `docs/lazy-html-browser-test.js`.

## [1.3.2] - 2026-11-17

### Fixed
- **Critical CSS Generator saved the toolbar's page offset.** WordPress prints `html { margin-top: 32px !important }` (46px on small screens) in an inline `<style id="admin-bar-inline-css">` (older versions: a `<style>` without an id); only the `admin-bar-css` file was skipped, so the rule landed in the saved CSS and visitors saw a 32px empty band above the page. Every stylesheet of the toolbar (file and inline, `dashicons`) is now skipped, a `html`/`* html` `margin-top` of 32/46px `!important` is dropped whichever stylesheet holds it, and `.wp-toolbar` selectors are excluded. Entries saved with an earlier version must be generated again.

## [1.3.1] - 2026-11-17

### Changed
- **Critical CSS Generator covers more screens.** It now analyses four sizes (phone 390x844, tablet 820x1180, desktop 1366x800, large 1920x1080) instead of two, and by default also covers the area just below the first screen (half a screen more, with a checkbox in the panel to turn it off). A visitor on a big monitor or a tablet, or one who scrolls a little, no longer meets elements whose CSS is still loading. The CSS grows slightly; the frames are measured one after the other.
- **Critical CSS no longer depends on "Non-Render-Blocking CSS".** With "Use Critical CSS" on, a page whose type has a saved entry (or a Default entry) prints it and defers every stylesheet, the theme's included, whether or not Non-Render-Blocking is on. Pages without an entry follow the Non-Render-Blocking switch exactly as before (off = untouched; on = the theme's CSS stays blocking). When only Critical CSS is on, the head buffer is opened only on pages that have an entry. The "needs Non-Render-Blocking" warnings (settings card, generator panel) are gone.

### Fixed
- **Critical CSS Generator: a failure now says why.** Every failure (a timeout, a page that threw, a frame that could not be read) used to show the same "did not answer in time". The measuring frame now reports in stages (script started, page loaded, analysis done or failed) and the panel names the cause: the page never finished loading (slow server/connection; with the browser's DevTools network throttling on, turn it off), the frame holds a page it cannot read (redirect to another origin, or `X-Frame-Options` / CSP `frame-ancestors` refusing frames), the page loaded but the generator did not run (blocked/delayed script, `window.name` reset), or the analysis threw inside the page (its message is shown). After a failure ONE extra GET of the same page address (same site and cookies, headers only, body dropped) reports a redirect or the frame-blocking headers, and a "Technical details" box (stage timings, readable/unreadable frame, browser, network type, that GET) can be copied and sent for support.
- **Critical CSS Generator on slow connections.** The two measuring frames are now loaded one after the other (this window plus two frames loading together made each three times slower), and the waiting limits grow with the page's own load time (3x, at least 20 s to start and 60 s for the analysis, up to 3 minutes) instead of a fixed 25 s.
- **Critical CSS Generator no longer depends on the script at the end of the page running inside the measuring frame.** On a real site (WPML + Elementor, a 3G-class connection) the frame's HTML parser stayed in `readyState loading` for a minute, so the plugin's footer script never started and every attempt failed. The measuring frame is same-origin, so this window now reads and analyses the frame's document itself (the analysis runs against any window; `win.CSSLayerBlockRule` etc. are used because `instanceof` does not work across windows) as soon as the page's stylesheets have all finished loading and the page has real content: early when the page is complete but its script stays silent (a plugin that delays scripts, `window.name` reset), and at the end of the waiting time when the page is stuck behind a resource at the end of the page. Never from an incomplete stylesheet set or an (almost) empty page. The result says it was analysed from this window. When it still cannot be analysed, the technical details name what the page is stuck on: the document's `readyState`, the last script the parser reached, the scripts and stylesheets that have not finished loading.
- Critical CSS Generator and LCP Analyzer panels no longer scramble punctuation and numbers on right-to-left sites: the panel texts are in the administrator's language (English, usually) while the page's base direction is RTL, so each text element now decides its own direction from its content (`unicode-bidi: plaintext`).
- **New fallback: "Analyse this window only (no frames)"** for sites where frames cannot work: it analyses the window as it is (its width decides mobile or desktop); press it again at the other width (resize, or the browser's device mode) and the results are merged.
- Google Fonts settings: the note shown when Self-host is not selected is no longer red (it is information, not an error), and the font-display choices have short labels with the explanation underneath (the long labels were cut off).

## [1.3.0] - 2026-11-17

### Added
- **Priority Images (LCP)** (`priority_images`, Media card; `BEPLUSPB_Priority_Images`). One line per image — `image URL | home, all or /page-path/ (end with * for a prefix) | mobile, desktop or all` — max 4. For every entry that applies to the current page it prints `<link rel="preload" as="image" type="…" fetchpriority="high">` at `wp_head` priority 1 (`media` query for mobile/desktop) and, for `<img>` tags core renders (WordPress 6.4+), replaces `loading="lazy"` with `fetchpriority="high"` — also when a theme wrote the lazy attribute itself, because the administrator listed the image on purpose. Matching is on the URL path (resized `-123x456`/`-scaled` copies, CDN-rewritten hosts and percent-encoded names all match). Output only: the plugin never fetches the URL (no SSRF surface); URLs must be http(s) or root-relative with an image extension, no credentials/fragments/quotes; invalid lines are dropped on save with a notice. Works for hardcoded images and CSS background heroes (preload only). Settings save purges the Page Cache like every other option. Test: `tests/test-priority-images.php`.
- **Google Fonts: "Self-host" mode** (`google_fonts_mode` = `selfhost`; Fonts tab; `BEPLUSPB_Google_Fonts_Local`, `BEPLUSPB_Admin_Ajax_Google_Fonts`). The stylesheets and font files the site's own pages use are downloaded once to `uploads/bepluspb-cache/fonts/` and the pages link those copies: no request to Google for visitors (privacy / GDPR), no extra origin, no preconnect. **This is the only code in the plugin that downloads content from a third-party server to store and serve it (Cloudflare's calls are admin-triggered API requests with a token, the Page Cache preload only requests the site's own pages), so it is deliberately narrow:** exactly two hosts (`fonts.googleapis.com` for the stylesheet, `fonts.gstatic.com` for the font files that stylesheet names), HTTPS only, `redirection => 0`, `reject_unsafe_urls`, no cookies, a generic browser User-Agent (Google serves woff2 + unicode-range subsets to it; nothing about the site is sent), limits on size (256 KB per stylesheet, 1 MB per font, 80 faces, 50 MB for the folder). No URL is ever typed in or sent by the browser: the AJAX handlers take no input, the stylesheet URLs come from the pages themselves and are validated (host, path `css|css2|icon`, query charset, `family=` required) before they are queued or fetched. The stylesheet is parsed **strictly** — only `@font-face` blocks with a fixed set of properties (+ `.class{…}` helper rules limited to typography, as icon fonts ship) — and the local stylesheet is **rebuilt** from the parsed values, never copied; anything unexpected fails the whole stylesheet and the page keeps the Google link. Font files must start with the woff2 signature (current URLs have no extension: `/l/font?kit=…&skey=…&v=v28`), names are hashes, writes are atomic and the local stylesheet is written last, so a half-finished download is never referenced. Nothing happens while a visitor waits: the front end only records the stylesheets it saw (non-autoloaded `bepluspb_gf_queue`, max 20, one database write per new stylesheet) and a WP-Cron event downloads them (time budget 20 s; failures retried 3 times, then every 6 h; the last error is kept and shown); "Download now" / "Delete local fonts" in the Fonts tab (nonce → capability; the status lists exactly which Google URLs were queued and why a download failed). A stylesheet not downloaded yet, or one that failed, simply stays on Google (fail open). `display=` is added before the lookup (same as Optimize mode); `unicode-range` is kept, so browsers only fetch the subsets a page's text needs (in the browser test 5 of 43 files). **With a CDN, local fonts stay on the site**: `/bepluspb-cache/fonts/` is excluded from the CDN rewrite (always, next to the administrator's own exclusions), because fonts named by CSS served from the CDN are fetched cross-origin and need CORS headers not every CDN sends (Google's servers did). Stored pages are dropped when fonts are localized or deleted (`bepluspb_google_fonts_localized`, `bepluspb_assets_cache_cleared`); the files are removed on uninstall, the cron event on deactivation. Tests: `tests/test-head-pipeline-integration.php` (Google Fonts + CSS module + Critical CSS + self-hosted fonts together, with the real buffers in priority order), `tests/test-google-fonts-local.php` (validation, parser, downloader with the HTTP layer stubbed and every request recorded, failures, queue, cleanup), `tests/test-google-fonts-selfhost.php` (the page), `tests/test-google-fonts-admin.php` (handlers); live against Google in `docs/google-fonts-live-test.php` and in real Chromium in `docs/google-fonts-browser-test.js` (both dev-only): 5 real stylesheets downloaded (Heebo + Inter, Roboto, Material Icons, Open Sans, Material Symbols), the page renders Hebrew/Latin/icon fonts with every request to another host blocked.
- **Critical CSS** (`critical_css_enabled` + entries in their own option `bepluspb_critical_css`; Settings → CSS card; `BEPLUSPB_Critical_CSS`, `BEPLUSPB_Admin_Ajax_Critical_Css`, `assets/js/critical-css-generator.js`). With Non-Render-Blocking CSS, pages whose page type has saved Critical CSS get it printed as `<style id="bepluspb-critical-css">` at the very start of the head buffer and **every** stylesheet is deferred — the theme's own included (without critical CSS the theme stylesheet stays blocking, see the Non-Render-Blocking CSS fix below). Entries are per page type, not per URL: `front`, `blog`, `single-{post type}`, `archive`, `search`, `other`, and `default` (fallback), each with an RTL set (`…:rtl`, the RTL stylesheet differs) — one entry serves every page of that type and every language. Not used when "Inline All CSS" is on, when nothing was actually deferred (e.g. a CSP blocks the inline `onload`), or when an enforced CSP (header or `<meta>`) would refuse an inline `<style>` (`style-src-elem` → `style-src` → `default-src`, nonce/hash make `'unsafe-inline'` void). Stored data is cleaned on save (`<` removed so nothing can close the `<style>`, `@import`/`@charset`/script-like constructs removed, minified, braces balanced, ≤150 KB, ≤40 entries) AND ignored when read back if it contains `<` (a hand-edited option is never printed). The option is non-autoloaded, survives "Clear cache", is deleted on uninstall, and any change purges the Page Cache (`update_option_`/`add_option_` hooks).
  - **Generator** (admin bar → "Generate Critical CSS (this page type)", administrators on the front end): the page is loaded in two off-screen same-origin frames (390×844 and 1366×800; layout needs no top-level window, unlike LCP), every stylesheet rule is tested against the elements on the first screen and the results are merged in source order. Handled: selectors with pseudo-elements and hover/focus/active states (tested without them), selector lists (pruned to the matching part), `@media` (only the blocks that apply at that size), `@supports` (evaluated), `@layer` blocks and order statements, `@container`, native CSS nesting (kept whole), `@import`ed sheets, inline `<style>`, `@font-face` / `@keyframes` only for the families/animations the kept rules use (also through custom-property font stacks), relative `url()` made root-relative (the CSS is printed in the page, not next to the sheet), the TOP of every hidden subtree on the first screen (the rule that hides a menu/desktop bar is needed or it would flash), admin-bar / `.logged-in` rules excluded, cross-origin sheets reported as skipped. The panel shows size per screen and total, warns when the switch/Non-Render-Blocking is off or Inline All CSS is on, and saves through AJAX `bepluspb_ccss_save` (nonce → capability → `sanitize_css()`); `bepluspb_ccss_delete` likewise. Administrators see the untouched page, so it is generated from the original stylesheets.
  - **Settings card**: switch, table of saved entries (size, source, age, delete) and a manual add/replace form (AJAX, independent of "Save Changes").
  - Tests: `tests/test-critical-css.php` (keys, lookup, sanitising incl. real generator output, limits, CSP), `tests/test-critical-css-injection.php` (the real head buffer), `tests/test-critical-css-admin.php` (handlers, nonce → capability order, enqueue gating, script safety), `tests/test-css-non-blocking.php`, `tests/test-page-cache-class.php`; the generator runs in real Chromium in `docs/critical-css-browser-test.js` (dev-only, Playwright), which also checks that a page with ONLY the generated CSS computes the same first-screen layout as the page with the full stylesheets, on a phone and a desktop viewport.
- **LCP Analyzer** (admin bar → "Analyze LCP (this page)", front end, administrators only; `assets/js/lcp-analyzer.js`, `BEPLUSPB_Admin_Ajax_Lcp`). Measures the Largest Contentful Paint element in the administrator's own browser with `PerformanceObserver` — for the current screen size, and for the other one (mobile ⇄ desktop) through a small same-origin pop-up window of the same page that closes itself (browsers only report LCP for top-level windows, so an iframe cannot be used; opened synchronously in the click so it is not blocked; if it is blocked or closed, that screen is reported as not measured and only the measured one can be saved). The panel (closed shadow root, text only — page data is never written as HTML) shows the element (image / CSS background / video poster / text), its URL, time, and what is wrong (lazy-loaded, no `fetchpriority`, found late through CSS, text LCP → "Priority Images won't help", slower than 2.5 s, already prioritized), and "Add to Priority Images" saves the image(s) for this page, the home page or the whole site: one line when both screens use the same image, otherwise one per screen. Saving **replaces the list's lines for that page scope**, keeps other pages, refuses a list over 4 lines. AJAX `bepluspb_lcp_apply`: nonce → capability → payload size/JSON checks → every field validated like a hand-typed line (no newline/`|` smuggling) → `update_option()` (settings sanitizer + Page Cache purge). Administrators normally see the page without the plugin's optimisations (`bepluspb_optimize_for_admins` filter): the panel says so; the LCP element is the same, times are slower. Tests: `tests/test-lcp-analyzer.php`; the script itself runs against real Chromium in `docs/lcp-analyzer-browser-test.js` (dev-only, Playwright).
- **Priority Images: `imagesrcset` / `imagesizes`.** The Analyzer stores the `srcset` / `sizes` of the LCP `<img>` as hints (`priority_images_hints`, keyed by a hash of the line, pruned when the line is removed or edited, validated again when printed: every candidate must pass the image-URL rules, descriptors `123w`/`2x`, max 12 candidates / 4096 chars) and the preload then carries `imagesrcset` + `imagesizes` next to the fallback `href`, so the browser preloads the same candidate as the `<img>` on any screen density instead of downloading a second copy. Not captured for `<picture>` (the chosen `<source>` is not in the img's own srcset): exact URL only.
- **Google Fonts: "Optimize" mode** (`google_fonts_mode` off/optimize, `google_fonts_display` swap/fallback/optional; Fonts tab; `BEPLUSPB_Google_Fonts`). Works on the buffered `<head>` (priority 0 .. 10000, bracketing the CSS module's buffer, same level-checked pattern): adds `display=` to `fonts.googleapis.com/css`, `/css2` URLs in `<link>` hrefs (HTML entity separator, mimicking `&#038;` when the tag uses it) and in `@import` rules inside `<style>` (plain `&`), and adds `preconnect` for `fonts.googleapis.com` and `fonts.gstatic.com` (`crossorigin`) unless the head already has them. A `display` the site already sets is kept; icon fonts (Material Icons/Symbols, Font Awesome) are left alone (a swap would flash ligature names); `<script>` content and comments are never edited. Nothing is downloaded or stored, no outbound request. Not covered: JS-loaded fonts (WebFont Loader), footer-printed links. Administrators see the untouched page like every other optimisation. Test: `tests/test-google-fonts.php`.
- **CDN: automatic `preconnect`** to the CDN host (through `wp_resource_hints`, de-duplicated by core) and, when the CDN file types include fonts, the `crossorigin` variant at `wp_head` priority 2. Skipped when the CDN host is the site host. Test: `tests/test-cdn-preconnect.php`.

### Fixed
- **Non-Render-Blocking CSS made themes flash unstyled** (FOUC). Only `style.css` of the theme was kept blocking, but most themes (Astra, Hello Elementor, GeneratePress, Kadence...) keep their layout CSS elsewhere (`assets/css/*.css`), so it was deferred while its inline `<style>` applied at once. Everything under the active theme and parent theme directories now stays blocking, by URL path and by registered handle (so it also holds after Minify / Remove Unused CSS moved the file). Plugin/builder stylesheets are still deferred. Tests: `tests/test-css-non-blocking.php`.

- **Page Cache stayed off on multilingual sites with one domain per language** (WPML "A different
  domain per language", incl. subdomains such as `en.example.com`; Polylang "one domain per
  language"): the settings screen kept saying "The site address changed since these settings were
  saved, so no page is being cached". `allowed_hosts()` read `home_url()` / `site_url()`, which
  those plugins filter by the language of the current request, so the stored host list differed
  from request to request, was rewritten for whichever language synced last (the 12 h repair
  throttle is per host set) and every other language was never cached. The list is now built from
  the stored `home` / `siteurl` options plus the plugin's language domains (WPML negotiation type 2,
  Polylang `force_lang` 3; leftovers from other URL formats are ignored), is identical on every
  request, and is validated strictly (alphanumeric labels, no `..`, optional port, max 50). New
  filter `bepluspb_page_cache_allowed_hosts` for other multi-domain setups. Test:
  `tests/test-page-cache-class.php` ("multilingual sites"). **After updating, press Save on the
  Page Cache settings once** (or visit any page) so the config is rebuilt with all domains.

### Changed
- `lazy_skip_first_n` is documented as legacy: it has no UI and has been unused since Lazy Load v2 (it only seeds the core threshold when that field is missing). Use Priority Images for the hero/LCP image.

## [1.2.2] - 2026-11-16

### Added
- **Recommended Settings: Elementor overrides.** When Elementor is active (exact `elementor/elementor.php`), its overrides are layered on top of whichever profile applies (an Elementor shop keeps the WooCommerce plan): Non-Render-Blocking CSS, Remove Unused CSS, Inline All CSS and Delay JS are recommended OFF, because Elementor loads and caches its own CSS/JS and a flash of unstyled layout is worse than a blocking stylesheet. The override only ever turns features off. `css_non_blocking` is now an allowlisted (snapshot/restore-able) setting; the detected builder and the reason are shown in the "Detected signals" box. The overrides are re-detected server-side when applying (never read from the request); preview and apply share `BEPLUSPB_Recommendations::plan_for()`. Multisite network-active plugins are now part of the detection signals. Test: `tests/test-recommended-settings-elementor.php`.
- **Inline All CSS: "Skip Elementor CSS"** (`css_inline_skip_elementor`, default ON, also for existing installs): Elementor's stylesheets (`/elementor/`, `/elementor-pro/` URLs — plugin assets and its uploads CSS — or the matching handle once Minify/Remove Unused CSS moved the file) stay as `<link>` because Elementor generates, caches and optimises its own CSS and inlining its large shared files repeats them in every page. Inline All only; Minify / Remove Unused CSS / Non-Blocking are unchanged. Filter: `bepluspb_elementor_css_fragments`. Test: `tests/test-css-inline-elementor.php`.

### Fixed
- **Inline All CSS** keeps the original `<link>`'s `id` on the inlined `<style>` (it was dropped, breaking scripts that look the stylesheet up by id, e.g. `elementor-frontend-css`).
- **Remove Unused CSS: far fewer broken pages.**
  - Built-in safelist (`BEPLUSPB_UCSS::default_safelist()`, filter `bepluspb_ucss_default_safelist`) keeps classes toggled or generated by JavaScript (menus, modals, sliders, lightboxes, cookie banners, WooCommerce notices, CF7 states).
  - The CSS parser is now string/comment/paren aware: `}` inside `content:"}"` or data URIs no longer desyncs it, statement at-rules (`@layer a,b;`, `@import`) no longer swallow the next rule, unknown block at-rules are kept verbatim, an emptied named `@layer` keeps its order declaration.
  - Selector matching: top-level comma splitting (`:is(.a,.b)`), balanced pseudo arguments, attribute selectors ignored, escaped classes (`.md\:flex`, `.w-1\/2`) matched, unquoted `class=`/`id=` and custom elements counted.
  - Relative `url()` and `@import` references are rewritten to absolute URLs (the used-only file lives in the cache directory). Old cache files regenerate automatically.
  - Cache files are only built from a complete HTTP 200 `text/html` page (`</html>` present): maintenance/503/error/truncated output can no longer poison a URL's stylesheet.
  - Malformed CSS (unclosed block or parenthesis) is served untouched instead of silently losing every rule after the break.
  - Tests: `tests/test-ucss-filter.php`.
- **Non-Render-Blocking CSS** (`BEPLUSPB_CSS::make_non_blocking()`):
  - the theme's (and parent theme's) main stylesheet is now recognised by registered handle, so it stays blocking even after Minify / Remove Unused CSS moved it to the cache directory (the old path match silently stopped working → FOUC/CLS);
  - links with a conditional `media` (print, `(max-width:…)`, `prefers-color-scheme`) and links that already carry an `onload` (media-swap/loadCSS patterns) are left alone — a preload never swaps them in, so they used to stay unapplied;
  - skipped entirely when an enforced Content-Security-Policy (header or `<meta>`) would block the inline `onload` handler, which previously left every stylesheet stuck at `rel=preload`;
  - tests: `tests/test-css-non-blocking.php`.
- **Remove Unused CSS now learns across visits.** The used-only stylesheet of a page URL is built from the UNION of every class/id/tag seen on it (`ucss-tokens-<tag>.txt`, header line + token list), so markup only some visits render (cookie banner, WooCommerce notices, popups) is covered after it was seen once, instead of being fixed by whoever visited first. The token-set version is part of the cache file name, so browsers/CDNs never keep a smaller copy. Bounded: max 8 rebuilds per URL (`bepluspb_ucss_max_rebuilds`, protects against pages printing random ids), max 20000 tokens. Previous generations are kept 24 h (pages already sent may link them); the stored page-cache copy of the URL is purged after a growth rebuild. Purging UCSS also resets what was learned.
- **Remove Unused CSS + Page Cache:** a page stored by the page cache on the visit that triggered a used-only build kept linking the full stylesheets until the next purge. The response of a request that rebuilds used-only files is no longer stored (`BEPLUSPB_UCSS::is_building()`); the next visit renders with the trimmed CSS and is stored. Also `touch()` a hard-linked cache file so it is not considered stale (and rebuilt on every request) when it shares an older inode.
- **Inline CSS** now uses the shared `BEPLUSPB_Minify::absolutize_css_urls()` (adds `@import "x.css"` support, no more `esc_url()` mangling of `&`); inline cache regenerates once.
- **Minify CSS: relative `url()` / `@import` references broke** (fonts, images, imported sheets 404) because the minified copy is served from the cache directory. They are now rewritten to absolute URLs before minifying (`BEPLUSPB_Minify::absolutize_css_urls()`, shared with Remove Unused CSS); existing CSS cache files regenerate automatically.

## [1.2.1] - 2026-11-13

### Fixed
- **Object Cache: the whole site (wp-admin included) died with "Fatal error: Cannot redeclare
  wp_cache_init()"** whenever `wp-content/object-cache.php` was installed while its config was
  disabled, missing or unusable: after unticking "Enable Object Cache" and saving, after moving a
  site without the hidden `.bepluspb_oc.php`, or after a failed uninstall. Cause: with the config
  off the drop-in required core's `wp-includes/cache.php` and returned, but PHP declares a file's
  top-level functions when it compiles it, so the drop-in's own `wp_cache_*()` functions already
  existed and core's declared them a second time. The drop-in (build `bepluspb-1.2.0-20261112`)
  now returns without declaring anything when disabled, so core loads its own cache and no longer
  believes an external object cache exists; the `wp_cache_*()` API is declared only inside a
  `function_exists( 'wp_cache_init' )` block. **Sites that already have the drop-in must press
  "Install Drop-in" once** (the Object Cache tab now says so for older builds).
- Saving settings with Object Cache disabled now removes an OUTDATED Beplus drop-in first (they
  die behind a disabled config) and refuses to write the disabled config if it cannot be removed.
  A foreign drop-in or a current-build drop-in is never touched.
- Uninstall no longer deletes `.bepluspb_oc.php` while a Beplus drop-in is still installed.
- Test: `tests/test-object-cache-dropin-disabled-load.php` boots the real drop-in in a separate
  PHP process the way `wp_start_object_cache()` does.

### Fixed
- Delay JS (Simple): a form submitted while the delayed scripts are still loading is held
  and replayed once they have run, instead of being sent as a plain page-reload POST
  before its AJAX handler exists. A second click while it is held no longer sends the
  form twice, and the replay uses the `HTMLFormElement` prototype methods so a field
  named `submit` (WordPress comment form) cannot break it on browsers without
  `requestSubmit()`. Held forms are released after 8 seconds even if a script stalls.
- Delay JS (Simple) and Defer: a script that carries a `wp_add_inline_script( …, 'after' )`
  block, and every script it depends on, is left alone. Previously Delay moved the file
  behind the inline code that needs it, and Defer could run a dependency after the
  script that uses it ("X is not defined"). Test: `tests/test-delay-js-inline-after-deps.php`.

### Changed
- Settings: the Defer JS and Delay JS options explain how they work together.

## [1.2.0] - 2026-11-06

### Added
- **Page Cache preload** (opt-in, default off; Cache Files tab → Page Cache → Preload).
  After the page cache is emptied (settings save, Purge ALL, theme/menu/widget changes…)
  WP-Cron rebuilds it in the background: the home page first, then up to 500 (filter
  `bepluspb_page_cache_preload_max_urls`, hard cap 2000) most recently modified public
  posts, pages and custom post types, 5 pages every 30 seconds. New class
  `BEPLUSPB_Page_Cache_Preload` (`includes/class-bepluspb-page-cache-preload.php`).
  Safety: the URL list comes from the site's own published content (no remote sitemap, no
  user input); only URLs on the site's own host/port over http(s) without a query string
  are requested, redirects are never followed, no cookies are sent (so only anonymous
  copies are stored), and URLs the cache would not store (excluded paths, cart/checkout,
  invalid paths) are skipped. Five failed requests in a row stop the run (for example when
  the server blocks requests to itself); the settings screen shows progress. A new purge
  restarts the run; turning preload or Page Cache off cancels it. Mobile copies kept
  separately are still created by real mobile visits. A finished run queues a refresh
  one cache lifespan later (never sooner than 10 minutes) so expired pages are rebuilt
  without waiting for visitors; a purge brings it forward. Rate limit: at most one run
  per 10 minutes however often the cache is emptied, so a plugin that keeps triggering
  purges cannot make the site crawl itself in a loop. A run that failed is not retried
  automatically. Test: `tests/test-page-cache-preload.php`.

### Changed
- Page Cache lifespan is now limited to 1–24 hours (was 1–72). WordPress nonces on
  anonymous pages stop being valid after 12–24 hours, so longer lifespans left forms on
  stored pages failing with "link expired". Saved values above 24 are clamped to 24 on the
  next settings save and in the generated configuration.

## [1.1.14] - 2026-10-28

### Removed
- The "Enable Cache for Logged-In Users" option (`cache_for_logged_in`) and its
  "User-Based Exclusions" card. It only controlled whether logged-in users received the
  minified CSS/JS files (never the Page Cache, which does not cache logged-in users),
  and its warning about "user-specific content" did not apply to static files.
  Behaviour is now fixed and matches the other optimisers: **administrators** get the
  original CSS/JS (Minify now starts behind the same administrator gate as defer/delay,
  HTML and CDN; the `bepluspb_optimize_for_admins` filter previews the optimised page),
  every **other logged-in user** (members, customers, editors) gets the minified files
  like a visitor. The stale value in an existing database is ignored and disappears on
  the next settings save. `BEPLUSPB_Minify::is_cache_disabled_for_page()` no longer looks
  at the login state and shares one memoised check with the asset filters (the duplicate
  `$page_cache_disabled` cache is gone).

### Changed
- Page Cache card: the separate "Status" row is gone. While the cache is off nothing is
  shown (no more "Off."; the cache directory is not even walked). While it is on, one status
  line (mode, page count, size) sits directly under the "Enable Page Cache" checkbox, and
  the notices (WP_CACHE line, foreign drop-in, compatibility check, skipped plugins, write
  errors, site-address and config warnings) appear below it only when they apply. A ticked
  Page Cache with the master Cache toggle off now says why nothing is cached.

### Added
- **Page Cache** (opt-in, Cache Files tab): anonymous visitors get a stored
  static HTML copy of public pages without loading the theme or querying the
  database. Served from a tiny `wp-content/advanced-cache.php` stub that loads
  `lib/class-bepluspb-page-cache-engine.php` (needs `define( 'WP_CACHE', true )`
  in wp-config.php, which the plugin never edits), or from the plugin file
  itself when the drop-in is unavailable or owned by another plugin. Stored under
  `wp-content/cache/bepluspb-pages/<host>/<path>/index[-s][-avif|-webp].html`.
  Config lives in the guarded `wp-content/.bepluspb_pc.php` (same
  `<?php exit; ?>` pattern as the Object Cache config). Fails open everywhere:
  a missing/throwing engine or unreadable config just renders the page normally.
- Page Cache bypasses logged-in users, WooCommerce cart/session, comment-author
  and password-post cookies (plus a user list), POST/AJAX/REST/cron, HTTP auth,
  non-allowlisted `Host` headers, any query string other than tracking
  parameters (`utm_*`, `fbclid`, `gclid`…), search/404/feeds/previews/embeds,
  `DONOTCACHEPAGE`, responses that set cookies or send `no-cache`/`private`,
  the built-in cart/checkout/my-account paths, `cache_exclude_pages` patterns
  and the per-post "disable cache" box. Mixed-case URLs are refused so one post
  cannot be stored under unbounded case permutations.
- Page Cache invalidation (CLAUDE.md hard rule #7), registered from
  `plugins_loaded`: editing a published post purges it plus the home page, posts
  page, archives, term, author and date pages (with pagination); publish /
  unpublish / trash / delete, menus, widgets, theme or Customizer changes,
  terms, plugin (de)activation and updates, site-wide options, and any save of
  these settings purge everything; approved comments and WooCommerce stock
  changes purge the affected product/post. A daily cron removes expired files.
  Filters: `bepluspb_page_cache_cacheable`, `bepluspb_page_cache_store`,
  `bepluspb_page_cache_purge_all_on_post_change`,
  `bepluspb_page_cache_post_urls`; actions: `bepluspb_page_cache_purge_all`,
  `bepluspb_page_cache_purge_url`.
- "Purge ALL Cache" now also empties the page cache (new `page_cache` layer in
  the result report).

### Page Cache: response headers, devices/languages, site-wide widgets
- A cached page now replays the headers PHP set when it was built (allowlist:
  `X-Frame-Options`, `Content-Security-Policy[-Report-Only]`,
  `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`,
  `Strict-Transport-Security`, `Cross-Origin-*-Policy`, `X-Robots-Tag`,
  `X-UA-Compatible`, `Content-Language`, `X-Pingback`, `Link`), stored in an
  `index*.hdr` sidecar. Set-Cookie, Location and Cache-Control are never
  recorded, and the sidecar is re-filtered when served so a tampered file
  cannot inject headers.
- New "Mobile Devices" setting, default **Automatic**: phones and desktops share
  one copy, and separate `index-d`/`index-m` copies are kept only for pages that
  asked WordPress whether the visitor is on mobile while they were built (observed
  through the `wp_is_mobile` filter, registered on `plugins_loaded` so theme
  setup code is seen too). Only those pages send `Vary: User-Agent`, so Varnish /
  nginx page caches in front of WordPress keep their hit rate for everything
  else. "Always keep a separate mobile copy" (Vary on every page; same device
  test as `wp_is_mobile()`, including `Sec-CH-UA-Mobile`), "Same cache for all
  devices" and "Do not cache mobile devices" remain available. Themes/plugins
  that detect phones with their own code are not observable: pick "Always".
- New "Language / Currency Cookies" setting: each value of a listed cookie gets
  its own copy instead of bypassing the cache. WPML, Polylang and WooCommerce
  Multilingual cookies are detected automatically (re-synced when plugins are
  (de)activated). Cookie values are restricted to `[A-Za-z0-9_.-]{1,32}` and
  hashed into the file name; anything else is not cached.
- New "When a Post Is Edited" setting (default: automatic). Editing a published
  post (or approving a comment) purges the post, home, posts page, archives,
  term/author/date pages, **plus every page that showed other posts or comments
  when it was built**: a secondary `WP_Query` for public post types or a
  comment query for another post (`pre_get_posts` / `pre_get_comments`) marks the
  page with an `index*.lst` file, whatever theme or plugin ran it (recent or
  related posts, shortcodes, block-theme `single` templates, Recent Comments).
  Everything is purged when Archives, Calendar, Tag Cloud, Categories, Latest
  Posts/Comments or a Query Loop with its own query (not an inherited one) sits
  in a classic or block widget or a block-theme template part. Raw-SQL "related
  posts" plugins are the one thing not seen. The widget scan is cached for 12
  hours and re-run when widgets, the theme or templates change. The
  `bepluspb_page_cache_purge_all_on_post_change` filter still has the last word.
- Content-Security-Policy nonces no longer repeat: a page whose CSP header or CSP
  meta tag carries `'nonce-…'` is stored with that nonce recorded, and every HIT
  swaps in a fresh random nonce in the body and in the header (no
  `Last-Modified`/304 for such pages, since the body changes on every response).

### Changed
- Admin bar "Purge ALL Cache" asks for confirmation (new `assets/js/adminbar.js`, loaded on the
  front end and on admin screens other than the settings page). This also fixes the admin bar
  Object Cache purge button, whose `data-confirm` was ignored outside the settings page.
- Admin bar "Purge ALL Cache" button is styled as a plain admin bar link (transparent, no border,
  `#wpadminbar`-scoped so theme/WordPress button defaults do not win).
- Admin bar "Purge ALL Cache" is now a one-click POST form (nonce + capability checked as before) and
  returns to the page it was clicked on instead of redirecting to the settings page. The result is
  shown as a short toast on the front end. The return URL must be same-site (`wp_validate_redirect()`),
  otherwise the settings page is used. The Object Cache purge button in the bar behaves the same way.

### Fixed
- Admin bar "Purge ALL Cache" link now opens the Dashboard panel that holds the purge
  button and scrolls to it. Before, `admin.js` restored the last-used tab from
  `sessionStorage` and the button stayed hidden when that was "Cache Files"/"Advanced".
- Page Cache: purges silently failed when the WordPress install path contained
  `[ ] * ? { }` (`glob()` treated them as patterns and matched nothing). All
  cache file listing now uses directory iterators, including the block-theme
  template-part scan.
- Page Cache: the observation hooks are no longer assumed. A live check on the
  running WordPress (one device check, one posts query, one comments query —
  re-run when settings are saved and after a WordPress update) decides whether
  "Automatic" device handling and the "pages that list other content" purge can
  be trusted; if a hook is silent the cache runs as "always keep a separate
  mobile copy" and clears everything on an edit, and the settings screen says so.
- Page Cache: if WordPress's own `wp_is_mobile()` answer for a page differs from
  how the cache classified the visitor (client hints vs User-Agent, older
  WordPress, a plugin overriding the filter), the page is not stored.
- Page Cache: percent-encoded spellings of one address (`/h%65llo/`,
  `/%68ello/`) shared nothing with `/hello/` and could create many copies of one
  page. Encoded letters, digits and `- . _ ~` are decoded to one canonical form
  (anything that decodes to upper case, a dot, a slash or NUL is not cached).
- Page Cache: more things that appear on every page now clear it — site icon and
  logo, avatar, image-size, comment, sticky-post and other core options, the
  WooCommerce price/tax/stock/review/catalog options, WP Maintenance Mode's
  settings, and profile changes by anyone who can write posts (bylines, author
  boxes); users deleted. A new "Extra Settings That Clear the Cache" field (and the
  `bepluspb_page_cache_sitewide_options` filter) takes option names or `prefix*`
  entries for theme frameworks, ACF options pages and page builders. Transients
  never clear it.
- Page Cache: the settings screen lists active plugins whose own logic does not
  run for a stored page (firewalls, maintenance, age gates, redirect and
  server-side view counters) with what to do.
- Page Cache: with `DISABLE_WP_CRON` and no system cron the daily cleanup never
  ran and expired files piled up. The request that stores a page now cleans up,
  at most once a day and with a work limit, when WP-Cron is disabled.
- Page Cache: language/currency cookie values are chosen by the visitor, so one URL
  could be filled with unlimited copies (500 distinct values made 500 files). A
  value now has to look like a language or currency code (`en`, `USD`, `pt_BR`,
  `zh-Hant-TW`; a trailing newline no longer slips through `$`), and a URL never
  holds more than 96 variants; existing variants can always be refreshed.
- Page Cache: renaming a published post/page, changing its slug, parent or menu
  order purges every page (menus, breadcrumbs, page lists, previous/next links
  and all child URLs show these on other pages); previously only the post and its
  archives were purged, so menus kept the old name until the TTL.
- Page Cache: saving or deleting non-public content that appears on pages now
  purges everything: Site Editor templates and template parts, global styles,
  navigation, reusable blocks, page-builder libraries, form/table post types —
  when done by someone who can edit posts (or WP-CLI). Logs, queues, orders, menu
  items, customizer changesets and form entries are ignored
  (`bepluspb_page_cache_ignored_post_types` filter to extend).
- Page Cache: the host allowlist in the config followed only a settings save. After
  a domain change made through `WP_HOME`/`WP_SITEURL`, WP-CLI search-replace or
  SQL (no hook fires) nothing was cached while the screen still said "Active".
  It is now compared with the site address on every front-end request (one
  in-memory comparison; the transient is read only when out of sync), repaired on
  the next request, re-synced when the `home`/`siteurl` options change, and
  reported on the settings screen.
- Page Cache: a replayed header now replaces one an earlier plugin already sent
  (fallback mode runs after other plugins load), instead of adding a second,
  conflicting `X-Frame-Options`/`Referrer-Policy` line; multi-valued `Link` and
  CSP lines are all kept.
- Page Cache: cookie names containing `.`, a space or `[` never matched,
  because PHP rewrites them to `_` in `$_COOKIE` (`my.cookie` arrives as
  `my_cookie`), so such entries in "Bypass Cookies"/"Language / Currency
  Cookies" silently did nothing. Names are now normalised the way PHP does.
- Page Cache: a request carrying tracking parameters (`?utm_x=…`) may still be
  served from the clean copy but is never stored, so a theme that echoes the
  current URL (`add_query_arg( null, null )`, `REQUEST_URI`) cannot get a
  crafted value cached for every visitor.
- Page Cache: block-editor/REST saves set terms and meta after `save_post`, and
  moving a post between categories left the old archive stale; renaming a slug
  left the old URL cached. Now handled via `wp_after_insert_post` and
  `set_object_terms`.
- Page Cache: served pages no longer send `Content-Length` (wrong under
  `zlib.output_compression`/gzip handlers), and a second purge in the same
  request no longer reports "0 deleted" (Purge ALL ran two in a row).
- `bepluspb_register_invalidation_hooks()` was defined but never hooked, so the
  Remove Unused CSS cache was not purged on `save_post`, `switch_theme`, etc.
  (the v1.0.6 fix never took effect). It is now registered on `plugins_loaded`.
- Clearing the CSS/JS/UCSS cache, or regenerating a minified file after its
  source changed, now fires `bepluspb_assets_cache_cleared` so stored pages that
  still link the deleted files are dropped instead of loading 404 assets.

### Performance
- Inline all CSS: per-stylesheet result (url() rewrite + minify) is cached in
  the cache dir (`bepluspb-inline-*.css`, keyed on path, URL, mtime and size;
  superseded generations are removed), instead of being rebuilt on every page.
- CDN WebP/AVIF swap: sibling-file lookups are memoized per request.

### Changed
- Admins: JS defer/delay now honours the same "administrators see the
  untouched page" gate as the CSS/HTML/CDN steps (it used to still run, so an
  admin's view matched neither visitors nor the raw site). Return true from the
  new `bepluspb_optimize_for_admins` filter to preview what visitors get.

### Fixed
- HTML minify, Remove Unused CSS and the CSS `wp_head` buffer now honour
  `BEPLUSPB_Utils::is_buffer_excluded_request()` (page-builder editors/previews,
  AMP, login, REST/JSON), which also now covers the Customizer preview.
- `.htaccess` rules: PHP/HTML use `Header setIfEmpty` so an app-set
  `Cache-Control` (e.g. `no-store`/`private`) is no longer replaced; CSS/JS get
  `immutable` + 1 year only when the URL has `?ver=`/`?v=`/`?version=` (30 days
  otherwise); feeds and `text/plain` (robots.txt) are no longer covered by the
  1-month `ExpiresDefault`. Existing sites pick this up when rules are re-saved.
- Cleanup: no longer removes core's `wp_filter_oembed_result` oEmbed
  sanitization; "Remove Block CSS" is skipped on block themes.
- Delay JS (advanced): `onload`/`onerror` interception no longer rewrites
  markup inside inline `<script>` strings/templates (it produced JS syntax
  errors); it now runs while inline bodies are still stashed.
- HTML, CSS, CDN and Delay JS output transforms fall back to the untouched
  HTML when a regex fails (PCRE backtrack/JIT limit on very large pages)
  instead of sending a blank page (`BEPLUSPB_Utils::guard_transform()`).
- Remove Unused CSS: the file-cap directory scan runs only when a cache file
  actually has to be (re)built, not on every page view; cached used-only CSS
  is no longer served to logged-in users (it is built from the anonymous view).
- Defer JS: skipped for handles with inline `after` code (would run before the
  deferred file), and only the real `<script ... src=>` is touched.
- Object Cache drop-in: `add()` is atomic on the backend (`SET NX` /
  Memcached `add`) so it can't overwrite a newer value from another process;
  `incr()`/`decr()` now work on the serialized values this drop-in stores
  (the old native INCRBY always failed on them), keep the Redis TTL and floor
  at 0; cached `false` values are cache hits; a failed Redis pipeline is
  discarded so a persistent connection isn't left in pipeline mode. Build id is
  now `bepluspb-1.1.13-20261014` (previous ids stay recognised).

### Performance
- Minify: cache key is now path + mtime + size, so a cache hit no longer
  reads and hashes every enqueued CSS/JS file on each request.
- Minify: logged-in visitors who aren't served cached assets return before any
  minification or disk write.

### Added
- Object Cache drop-in: native `wp_cache_get_multiple/set_multiple/
  add_multiple/delete_multiple`, `wp_cache_flush_group` (Redis),
  `wp_cache_flush_runtime` and `wp_cache_supports`. Redis reads use `MGET`,
  writes/deletes are pipelined, so cache-heavy pages need far fewer round
  trips. Drop-in build id is now `bepluspb-1.1.13-20261013`; the previous id
  stays in `KNOWN_DROPIN_BUILD_IDS` so existing installs are recognised and
  can be updated. `allowed_classes => false` applies to the new read path.

### Fixed
- HTML minify/comment stripping no longer runs on feeds, robots.txt, XML
  requests or sitemaps.
- Minify: the pre-minified skip now matches the file extension only, so a URL
  that merely contains `.min.js`/`.min.css` elsewhere is still minified.
- Minify: cache files are written via temp file + rename (no half-written
  file can be served and cached); superseded variants of the same handle are
  deleted when a source file changes.
- Remove Unused CSS: no longer generates cache files for 404, search, preview,
  logged-in or non-GET/HEAD requests (anonymous disk-fill / slowdown vector);
  total files capped via the `bepluspb_ucss_max_files` filter (default 2000).
- Clear Cache / UCSS purge now also remove dot-prefixed `.ucss-*` lock files
  and interrupted temp files.

## [1.1.13] - 2026-10-08

### Security
- Drop-in backup directory (`wp-content/bepluspb-backups/`): backups of a
  foreign `object-cache.php` can contain plaintext cache credentials and were
  reachable over HTTP. The directory is now web-denied (`.htaccess` deny-all +
  `index.php`, fail-closed — no backup is made if protection cannot be
  written) and backup file names use a 128-bit random token.
- Minify: `validate_local_path()` now re-checks the `.css`/`.js` extension on
  the *resolved* real path. A `.css`-named symlink pointing at `wp-config.php`
  passed the URL-level allowlist and was minified into the world-readable
  cache directory (Hard Rule #3).
- Object Cache config (`.bepluspb_oc.json`): `write_config()` now fails closed
  — it refuses to write a plaintext AUTH password unless the `.htaccess` deny
  rule is confirmed. The rule is appended under an exclusive lock (no
  read-modify-write race), the file is written `0600`, and a settings error
  tells the admin when protection or the write failed (Hard Rule #1).
- `handle_quick_enable()` verifies the nonce before the capability check
  (Hard Rule #5).

### Fixed
- Replacing/restoring an object-cache drop-in never worked on most hosts:
  syntax check and health probe ran `PHP_BINARY`, which is `php-fpm` under
  FPM and does not support `-l`/`-r`. A real PHP CLI binary is now located and
  verified; when none is usable (exec disabled, no CLI next to FPM) the admin
  gets an actionable message and nothing is changed.
- `wp_cache_flush()` ran Redis `FLUSHDB` / Memcached `flush`, wiping every
  other site or application sharing the backend (core calls it on theme
  switch, imports, etc.). Redis now `SCAN`+`UNLINK`s only this site's
  `WP_CACHE_KEY_SALT` namespace; Memcached bumps a flush-generation key.
  Sites sharing one backend should set distinct `WP_CACHE_KEY_SALT` values.
  The drop-in build id is bumped; previous ids are still recognized.
- `minify_css()` rewrote `.a :hover` to `.a:hover` (changing the selector's
  meaning) and altered whitespace/punctuation inside quoted strings
  (e.g. `content:"a ; b"`). Strings are now protected and whitespace before a
  colon is only removed inside declaration blocks.

### Improved
- Split the 4,119-line `BEPLUSPB_Admin` class into a ~550-line core plus ten
  concern-based traits under `includes/admin/` (tabs, admin bar, actions,
  meta box, Object Cache AJAX, Cloudflare AJAX). No behavior change: a
  line-level comparison shows nothing removed, and hook callbacks, visibility
  and `self::` semantics are identical.
- Tests/CI: added executable behavior tests for Minify/CDN
  (`tests/test-minify-cdn-behavior.php`), a regression test guarding the admin
  class split, and a CI job that runs a real WordPress + MySQL + Redis over
  HTTP (Minify output, CDN rewriting, Object Cache population and scoped
  flush). New CI guard keeps the backup directory web-denied.

## [1.1.12] - 2026-10-01

### Added
- Added guarded, checksum-verified backup-and-replace and rollback-capable
  restore for conflicting object-cache drop-ins, with administrator-only
  preflight, replace, and restore actions.

- Added POST-only Purge ALL Cache with structured disk and Cloudflare reporting.

- Added separately confirmed, fail-closed Object Cache purge controls; Object
  Cache remains excluded from Purge ALL.

- Added the `bepluspb_after_local_cache_purge` third-party page-cache hook.

- Added fail-closed Font Preload v2 validation, diagnostics, registry/filter,
  and conservative CDN handling.

- Added local-only, site-aware Recommended Settings v2 with exact preview,
  allowlisted atomic apply/disable, and audited one-time restore.

- Added Predictive Navigation v1 on WordPress 6.8+ through Core speculation
  rules, with safe/balanced/fast modes, commerce and sensitive-path exclusions,
  sanitized custom paths, and no telemetry, external call, or polyfill.

### Changed
- Merged Fonts, CDN, and Cache Exclusions into one Advanced tab without changing
  option names, sanitizers, defaults, or stored data. Legacy deep links remain
  client-side aliases; Cloudflare, Predictive Navigation, and Object Cache stay
  separate.

- Reorganized the Dashboard Cache Actions card into optimization, generated-cache,
  and object-cache groups with disk metrics, availability state, compact
  destructive actions, and responsive stacking.

- Moved the shared POST-only Object Cache purge control to the Dashboard and
  Admin Bar, removing the duplicate Object Cache tab action while retaining
  settings and health tools.

- Replaced regex image rewriting and its JavaScript fallback with WordPress
  Core-managed loading optimization, targeted exclusions, safe thresholds,
  request gates, and fail-open compatibility behavior.

- Redesigned Predictive Navigation settings with status/benefit guidance,
  accessible mode cards, exclusions, compatibility/privacy notes, responsive
  styling, and preserved settings/defaults/backend behavior.

### Fixed
- Displayed boolean values in the Recommended Settings preview as `Active`
  and `Inactive` instead of raw `1` and `0`, without changing stored values
  or apply/disable/restore behavior.

- Replaced the generic, unrestricted-substring drop-in ownership signature
  with one exact, machine-readable `BEPLUSPB_DROPIN_BUILD_ID` identity shared
  by the drop-in workflow, the object-cache manager, and the shipped
  `lib/object-cache.php`, with negative regression tests for foreign files
  containing the old generic phrase and for files with a wrong build id.

- Hardened the real-WordPress integration test's outside-symlink fixture so
  its path is tracked and removed by the script's EXIT trap even if a later
  assertion fails or the process is signaled, instead of only being cleaned
  up on the happy path.

- Added Redis purge-boundary coverage to the real-WordPress integration test:
  sentinel keys seeded in Redis db 0 and db 14 (representing another site/app
  and an unrelated adjacent namespace) are asserted byte-identical after the
  full backup/replace/restore transaction, proving no FLUSHALL/FLUSHDB or
  cross-namespace key deletion occurs.

- Corrected `docs/RELEASE.md`'s stated CI PHP range (was `7.4–8.3`) to match
  the actual `8.2–8.4` CI matrix and the plugin's PHP 8.2 minimum baseline.

- Hardened object-cache drop-in transactions with canonical path and symlink
  rejection, non-executable base64 backups, authenticated manifests, identity
  rechecks, retention protection, portable metadata restoration, transaction
  locking, isolated post-activation health probes, and automatic rollback.

- Made config writes precede drop-in installation and corrected the replacement
  workflow's settings-tab interactions.

- Hardened Font Preload v2 origin deduplication with effective ports and
  render-time filtered-entry revalidation; corrected the corresponding admin copy.

- Corrected Lazy Load v2 compatibility: Core loading-optimization filters are
  used only on WordPress 6.4+, while WordPress 5.5–6.3 keeps native behavior.

- Added offline WordPress 6.3/6.4 source-contract fixtures and all-test CI discovery.

- **Buffer-mismatch diagnostic `error_log()` fired unconditionally on
  production, contradicting its own "intentional WP_DEBUG_LOG diagnostic"
  comment.** Both `BEPLUSPB_UCSS::buffer_end()` and
  `BEPLUSPB_JS::advanced_buffer_end()` (added in 1.0.10 alongside the
  buffer-nesting LIFO fix) guarded the diagnostic with only
  `function_exists( 'error_log' )` — PHP's built-in `error_log()` always
  exists, so that check never actually gated anything: the diagnostic
  would write to the PHP error log on every site where the rare
  buffer-mismatch condition occurred, regardless of `WP_DEBUG`/
  `WP_DEBUG_LOG` settings. Found during the 2026-09-25 daily plugin
  maintenance check. Fixed by additionally requiring
  `defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG`, matching the existing
  gating pattern already used elsewhere in the plugin (see
  `BEPLUSPB_Minify`'s debug logging). Added a standalone regression test
  (`tests/test-buffer-mismatch-debug-log-gate.php`) asserting both call
  sites check `WP_DEBUG_LOG` and do not rely solely on
  `function_exists( 'error_log' )`.

## [1.0.10] - 2026-09-23

### Fixed
- **Delay JS (Advanced mode) rewrite silently discarded when Remove Unused
  CSS was also enabled.** Both features open a nested PHP output buffer on
  `template_redirect`: `BEPLUSPB_UCSS` opens first (priority 0, outer),
  `BEPLUSPB_JS::advanced_buffer_start()` opens last (priority `PHP_INT_MAX`,
  innermost). On `shutdown`, `BEPLUSPB_UCSS::buffer_end()` used to check
  only `ob_get_level() < 1` — true whenever *any* buffer was open, not
  specifically the one it had opened — and ran before Delay JS's own buffer
  had been explicitly closed. That let it `ob_get_clean()` the wrong
  (inner, Delay JS) buffer: PHP still invoked `advanced_rewrite()` as a
  side effect of closing the buffer, but the CLEAN semantics discarded its
  rewritten `<script>` output rather than returning it, so the client
  always received the un-rewritten, un-delayed page — the setting appeared
  to do nothing on any site running both features. Reproduced live on
  `demo-wordpress.minhopsai.com`: `curl` showed 0 occurrences of
  `type="javascript/blocked"` in the response despite `js_delay=1`,
  `js_delay_mode=advanced` being active, confirmed via targeted
  `error_log()` instrumentation showing `advanced_rewrite()` *did* run and
  produce the correctly rewritten buffer, but the bytes reaching the client
  were the original, unmodified 65747-byte buffer, not the rewritten
  79413-byte one.
  **Fix:** `BEPLUSPB_JS` now records its own `ob_get_level()` before
  opening its buffer (mirroring the existing `$buffer_level` pattern
  already used by `BEPLUSPB_HTML`/`BEPLUSPB_CDN`) and closes it explicitly
  via a new `advanced_buffer_end()` hooked on `shutdown` at the lowest
  possible priority (`-PHP_INT_MAX`) using `ob_end_flush()` — guaranteeing
  it is always the first buffer closed, in correct LIFO order, and that
  the rewritten content (not the original) reaches the next buffer level.
  `BEPLUSPB_UCSS::buffer_end()` was also hardened to the same exact-level
  check already used by `BEPLUSPB_HTML`/`BEPLUSPB_CDN`
  (`ob_get_level() !== self::$buffer_level + 1`), so it can never again
  accidentally close a buffer it did not open, regardless of which other
  feature is active. Added `tests/test-buffer-nesting-regression.php`
  (RED-then-GREEN reproduction of the exact bug, now in CI) and new
  debug-log instrumentation (see below) so a similar regression is caught
  immediately instead of silently shipping.
- **Delay JS (Simple mode) dropped `type`, `integrity`, `crossorigin`,
  `nonce`, and `referrerpolicy` attributes when restoring a delayed
  script.** `BEPLUSPB_JS::delay_scripts()` stripped the original `type`
  attribute (to swap in `type="text/plain"`) but never preserved it
  anywhere, and `assets/js/delay.js` only ever copied `src` onto the
  script element it recreated after user interaction. A script originally
  marked `type="module"` came back as a plain classic script (breaking
  `import`/`export` and module execution-order guarantees), and any script
  using Subresource Integrity (`integrity`/`crossorigin`) or a
  nonce-based Content-Security-Policy (`nonce`) lost that protection/
  eligibility entirely on restore — SRI-protected scripts could silently
  stop being verified, and CSP-nonced scripts could be blocked by the
  browser after restore.
  **Fix:** `delay_scripts()` now captures the original `type` (if any)
  into a new `data-bepluspb-type` attribute before stripping it, and
  `delay.js`'s `_bepluspbLoadAll()` sets `s.type` from that attribute and
  copies `integrity`/`crossorigin`/`nonce`/`referrerpolicy` straight from
  the placeholder onto the recreated `<script>` element. Added
  `tests/test-delay-js-regression.php` (now in CI) asserting all of the
  above survive a round-trip through `delay_scripts()`.

### Added
- Debug-log instrumentation (`error_log()`, WordPress `WP_DEBUG_LOG`
  convention — silent unless debug logging is enabled) in
  `BEPLUSPB_JS::advanced_buffer_start()`/`advanced_buffer_end()` recording
  buffer open/close level mismatches, so a future conflict with another
  plugin's own output buffering shows up in `debug.log` immediately
  instead of silently discarding output like this bug did.
- `tests/test-buffer-nesting-regression.php` — standalone regression test
  reproducing the exact nested-buffer LIFO-ordering bug above (RED without
  the fix, GREEN with it); wired into CI as a dedicated
  `buffer-nesting-regression` job.
- `tests/test-delay-js-regression.php` — standalone regression test
  covering Advanced mode's buffer registration and Simple mode's
  attribute-preservation on restore; wired into CI as a dedicated
  `delay-js-regression` job.

## [1.0.9] - 2026-09-16

### Added
- **Cloudflare API integration** (new `class-bepluspb-cloudflare.php` +
  "Cloudflare" settings tab). Admin-triggered only via 2 new AJAX handlers
  (`bepluspb_cf_test_connection`, `bepluspb_cf_purge`) plus a 3rd for
  Development Mode — no outbound Cloudflare calls happen on a normal
  front-end page load, mirroring the "no outbound requests from the
  front-end path" principle already followed by `class-bepluspb-cdn.php`.
  - `BEPLUSPB_Cloudflare::test_connection_and_fetch_zone()` — validates an
    API Token and auto-detects the matching zone by this site's domain;
    zone ID/name are only ever written here, never typed in by hand.
  - `BEPLUSPB_Cloudflare::purge_all()` — wired into the existing Clear
    Cache button when `cloudflare_enabled` is on, purging Cloudflare's
    edge cache alongside the plugin's own CSS/JS cache.
  - `get_development_mode()` / `set_development_mode()` — toggle/check
    Cloudflare Development Mode (auto-expires after 3 hours on
    Cloudflare's side; "Check Status" always re-queries live, never
    trusts a locally cached value).
  - API Token stored in `wp_options` only (never a static file, never
    logged) — same sensitivity handling as the Redis AUTH password (Hard
    Rule #2).
- **Cloudflare Purge/Development Mode rate limiting.** `handle_ajax_cf_purge()`
  and the mutating branches (`on`/`off`) of `handle_ajax_cf_devmode()`
  enforce a 10-second per-user cooldown via a new
  `check_cloudflare_rate_limit()` helper (transient-backed, same pattern as
  the existing `bepluspb_cache_cleared_*` transient). Protects against an
  admin double-clicking (or a stuck tab retrying) tripping Cloudflare's own
  IP-level rate limiting. The read-only `status` dev-mode check is left
  unthrottled. Client-side, the Purge/Dev-Mode-On/Dev-Mode-Off buttons now
  disable for the cooldown window on a successful call (re-enabling
  immediately on failure) to match the server-side behavior.
- **Optional WebP/AVIF image serving** (`cdn_webp_avif` option, CDN tab).
  `BEPLUSPB_CDN::rewrite_url()` (and the two HTML-scanning rewrite paths,
  `rewrite_absolute_urls()`/`rewrite_relative_urls()`) now call new
  `maybe_swap_image_format()` for `.jpg`/`.jpeg`/`.png` paths when the option
  is on: if the visitor's browser declares AVIF/WebP support via the
  `Accept` header (new `accepted_image_formats()`, cached once per request)
  AND a same-named sibling `.avif`/`.webp` file already exists on disk
  (new `sibling_file_exists()`), the sibling path is substituted before the
  CDN domain is applied. AVIF is preferred over WebP when the browser
  accepts both and both files exist (typically 20-30% smaller at
  equivalent quality). Off by default; the plugin never generates or
  converts any image itself — this is a pure URL substitution that only
  fires when the target file is already present.
- `sibling_file_exists()` follows the same realpath()-canonicalize-then-
  prefix-check pattern as `BEPLUSPB_Minify::validate_local_path()` (Hard
  Rule #3) even though its only caller builds the candidate path itself
  (same directory as an already-CDN-eligible URL, swapped extension) —
  defence-in-depth rather than assuming that's sufficient. Verified this
  actually blocks a crafted out-of-ABSPATH path via `realpath()`
  returning a path outside the canonicalized base.
- UI note in the CDN tab's WebP/AVIF checkbox description: full-page
  caching plugins/proxies could serve a cached page's baked-in image URL
  to a visitor whose browser doesn't support that format, since the
  choice is made at render time based on that request's Accept header.

### Fixed
- **Critical: Object Cache never actually connected to Redis, despite the
  UI reporting success.** `lib/object-cache.php` read `$_bepluspb_oc_cfg`
  without an explicit `global $_bepluspb_oc_cfg;` — WordPress core
  `require_once`s this file from *inside* `wp_start_object_cache()`, so the
  top-level variable was never a real global in that scope, and
  `wp_cache_init()` always received `null` instead of the real config. A
  fail-safe catch-all swallowed the resulting error, so the settings page
  reported "connected" while Redis was never actually used. Fixed by adding
  the explicit `global` declaration. Also hardened `install_dropin()`
  (`class-bepluspb-object-cache.php`) to refuse installing the drop-in
  unless `.bepluspb_oc.json` already exists AND `enabled=true` — previously
  a blind copy on a fresh/disabled config could produce a fatal
  `Cannot redeclare function wp_cache_init()` (WSOD across the whole site,
  not recoverable from wp-admin). Verified live over real HTTP (not
  WP-CLI): `connected=true`, real Redis PING succeeded, 39 real cache keys
  observed in Redis after normal page loads; `install_dropin()` on a clean
  site with no config now returns a clear error instead of bricking it.
- **Critical: Object Cache crashed wp-admin (WSOD) whenever the `users`
  cache group held real `WP_User` objects.** WordPress core caches actual
  `WP_User` PHP objects (not scalars/arrays) in the `users` group via
  `wp_cache_add($user->ID, $user, 'users')`. With `users` in
  `global_groups` (persisted through Redis) and the Hard Rule #2
  `unserialize(..., ['allowed_classes' => false])` protection in place (a
  deliberate RCE guard, never to be removed), reading that cached value
  back produced an incomplete `stdClass` instead of a real `WP_User`,
  crashing the moment any code touched a `WP_User` property/method — a
  fatal that only surfaced once a *different* PHP-FPM worker served the
  next request (the worker that originally cached the object still had it
  live in its in-request memory, masking the bug in a single-request test).
  Fixed by moving `users` from `global_groups` to `non_persistent_groups`
  in both places it's defined (`lib/object-cache.php` and
  `beplus-performance-booster.php`); Hard Rule #2's `unserialize` guard is
  untouched. Audited the sibling `userslugs` group and confirmed it is
  safe — WP core only ever caches a plain integer ID there, never an
  object. Re-verified with real generated login cookies
  (`wp_generate_auth_cookie()`) across 5 separate requests plus
  `/wp-admin/` and `/wp-login.php` after a Redis `FLUSHALL` — clean
  `debug.log`, no more `users:*` keys in Redis post-fix.
  **Upgrade note:** sites that had Object Cache installed before this fix
  should run a Redis `FLUSHALL` once after updating, to clear any
  already-corrupted cached `WP_User` objects.
- **Critical: same crash class also affected the `site-transient` group.**
  `get_site_transient('update_core'/'update_plugins'/'update_themes')`
  also returns a real `stdClass` object, not a scalar/array — and the
  admin-bar update-count indicator calls it on *every* wp-admin page load.
  `site-transient` was also in `global_groups`, so it hit the identical
  `unserialize(allowed_classes:false)` corruption as the `users` group
  above. Fixed the same way: moved `site-transient` to
  `non_persistent_groups`. While auditing the rest of `global_groups`
  against WordPress core's actual list (`wp-includes/load.php`), also
  found and fixed a typo: the default group list had `usermeta` but core
  uses `user_meta` (underscore) — meaning that group had silently never
  actually applied since the name never matched. Re-verified with real
  login cookies across 5 separate requests to `/wp-admin/`,
  `options-general.php`, `plugins.php`, `update-core.php` — all HTTP 200,
  clean `debug.log`; confirmed no `users`/`site-transient` keys remain in
  Redis while 47 other legitimate keys continue working normally.

### Removed
- "Known future improvements" note in `CLAUDE.md` for the WebP/AVIF
  feature (was added 2026-09-06, now implemented — see above).

## [1.0.8] - 2026-09-06

### Changed
- `Requires PHP` raised 7.4 → 8.1. 7.4 reached end-of-life 2022-11-28 (no
  security patches for ~4 years); CI matrix now tests 8.1/8.2/8.3 only.
  `phpcs.xml.dist` `testVersion` updated to match. No functional/behavioral
  changes in this release.
- Fixed a CI bug (not a plugin bug), identical to the sibling
  beplus-metadata-ai-analyzer fix: the "Version Consistency Check" job's
  `grep -oP '(?<=Version:\s{0,20})\S+'` used a variable-length lookbehind,
  which GNU grep 3.11 (current Ubuntu Actions runner) rejects outright
  ("lookbehind assertion is not fixed length"), failing the job on every run
  regardless of whether versions actually matched. Replaced with the
  fixed-width `Version:\s*\K\S+`. Verified readme.txt/plugin-header versions
  were already in sync before this fix (1.0.7/1.0.7) — CI false-negative,
  not a real mismatch.

### Deferred (not in this release)
- WebP/AVIF auto-serve via CDN rewrite — flagged in the 2026-09-06
  maintenance review, deliberately deferred (scope/complexity). See
  "Known future improvements" in `CLAUDE.md`.

## [1.0.7] - 2026-09-05

### Security
- **Path traversal hardening in `BEPLUSPB_Minify::url_to_path()`** (Hard Rule
  #3, previously a known unfixed High-severity gap). The resolver used only
  `wp_normalize_path()` (slash unification) plus a `strpos()` prefix check —
  neither collapses `../`, so a crafted asset URL could resolve outside the
  intended tree. Two-part fix:
  1. **Extension allowlist:** the function now returns `false` immediately for
     any URL that isn't a `.css`/`.js` file, before touching the filesystem.
     This is the critical part — every caller (`maybe_minify_css/js`,
     `css.php` inline, `ucss.php`) only ever passes stylesheet/script URLs, so
     nothing else has a legitimate reason to be read. Without it, a URL like
     `content_url() . '/../wp-config.php'` resolved to a real path *inside*
     ABSPATH and would have survived a realpath-only check — verified live on
     a Docker WP site that pre-fix it returned `/var/www/html/wp-config.php`.
  2. **`realpath()` canonicalization:** new private `validate_local_path(
     $path, $base )` resolves `..`/symlinks and re-verifies the canonical path
     is a descendant of the (also canonicalized) allowed base
     (`WP_CONTENT_DIR` or `ABSPATH`), catching traversal that escapes the tree
     entirely (e.g. `/etc/passwd`).
  Verified: legit `.css`/`.js` still resolve correctly (minify/UCSS unaffected);
  `/etc/passwd`, `wp-config.php`, and `../`-escaping `.css` URLs all return
  `false`.

### Reliability
- `BEPLUSPB_Htaccess::add_rules()` now creates a one-time backup
  (`.htaccess.bepluspb-bak`) before the first `insert_with_markers()` write
  (Hard Rule #4 Medium gap). Guarded by the backup file's existence so
  repeated saves never overwrite the pristine original with an
  already-modified copy. Verified: first write creates the backup with the
  untouched original; second write leaves the backup unchanged.

## [1.0.6] - 2026-09-05

### Fixed
- **Remove Unused CSS: stale cache after content edits.** The used-only CSS
  cache (`BEPLUSPB_UCSS`) freshness check only compared `filemtime()` of the
  cached file against the *source stylesheet* — it had no way to detect that
  the *page content* had changed (e.g. a post edited to add a shortcode/block
  whose CSS class had previously been stripped from the cached stylesheet
  because it wasn't in use yet). Verified live: editing a post to add a new
  class kept serving the old, over-trimmed CSS (missing rules for the new
  class) until "Clear Cache" was clicked manually.
  Fixed by adding `BEPLUSPB_UCSS::register_invalidation_hooks()`, which purges
  every cached `ucss-*.css` file on `save_post` (filtered to real,
  non-autosave/non-revision saves of a public post type),
  `transition_post_status` (covers scheduled posts going live via wp-cron,
  which doesn't otherwise fire `save_post` with the final status),
  `switch_theme`, and `customize_save_after`. Registered from `plugins_loaded`
  independently of `BEPLUSPB_UCSS::init()` (which only runs on the front-end
  and would never see wp-admin's `save_post` fire). Deliberately a blanket
  purge rather than single-URL, since there's no reliable way to know which
  other pages (home, archives, widgets) render an excerpt of the changed post.
- Verified: `php -l` clean on both touched files; full activate/deactivate
  cycle on a Dockerized WP + MySQL test site with no Fatal/Warning/Notice;
  reproduced the stale-cache bug pre-fix, confirmed it's gone post-fix
  (content edit → cache purged immediately → next visit regenerates cache
  including the new class); confirmed `switch_theme` also purges correctly.

## [1.0.5] - 2026-09-04

### Security
- **Critical:** the Object Cache config file (`wp-content/.bepluspb_oc.json`),
  which can contain a plaintext Redis/Memcached AUTH password, was served
  directly over HTTP with no access restriction. Verified live: `curl` against
  the file returned `200` with the full JSON body including the password
  field. Fixed by having `write_config()` call a new `protect_config_file()`
  helper that appends a `<Files>` deny rule to `wp-content/.htaccess`
  (Apache/LiteSpeed; nginx hosts need an equivalent manual rule).
- **Critical:** the object-cache drop-in (`lib/object-cache.php`) called
  `unserialize()` on values read back from Redis/Memcached with no
  `allowed_classes` restriction. Combined with the config-leak above, an
  attacker who obtained the Redis credentials could plant a malicious
  serialized payload and trigger PHP Object Injection the moment WordPress
  bootstraps (this drop-in loads before most of WP's security layer).
  Fixed: `unserialize($raw)` → `unserialize($raw, ['allowed_classes' => false])`.

### Known gaps (not yet fixed, tracked for a future release)
- **High:** `url_to_path()` in `class-bepluspb-minify.php` (also used by
  `class-bepluspb-css.php`/`-ucss.php`) resolves enqueued asset URLs to
  filesystem paths without a `realpath()` + prefix check against
  `WP_CONTENT_DIR`. Theoretical path traversal → file disclosure via a
  compromised/misbehaving third-party script/style registration.
- **Medium:** `.htaccess` writes have no backup-before-overwrite mechanism.
- **Medium:** the "test connection" AJAX endpoint (Object Cache tab) allows
  an authenticated admin to probe arbitrary host:port combinations with no
  rate limit or logging (accepted risk — admin-only, but worth hardening).

## [1.0.4] - 2026-08-xx

### Added
- Object Cache support: persistent caching via Redis or Memcached with a WP
  drop-in (`wp-content/object-cache.php`).
- New "Object Cache" settings tab: driver selection, host/port, Redis AUTH
  password, Redis DB index, persistent connection, global/non-persistent
  groups.
- Connection test button with live AJAX result.
- Install/Remove drop-in buttons directly from the settings page.
- "⚡ Enable All Recommended" one-click button on the Dashboard tab.
- Status tab: PHP Extensions panel (Redis, Memcached, OPcache, cURL,
  GD/ImageMagick, mbstring, OpenSSL, zlib, intl availability).

## [1.0.3] - 2026-xx-xx

### Added
- QUIC.cloud (or any pull-zone) CDN support: new "CDN" settings tab
  rewrites enqueued CSS/JS, media library images (incl. srcset), and
  matching content/widget URLs to a configured CDN domain.

## [1.0.2] - 2026-xx-xx

### Added
- Remove Unused CSS: per-URL cached stripping of unused CSS rules, with
  Unused CSS Selector Safelist and Unused CSS URL Excludes options.

## [1.0.1] - 2026-xx-xx

### Added
- Delay Mode option (Simple / Advanced) for JS delay.
- JS Release Delay (ms): fallback timer releasing delayed scripts after
  above-fold images/fonts load; `0` = user interaction only.

### Changed
- JS delay now applies to all users including logged-in administrators.
- Renamed "Image-Load Wait" setting to "JS Release Delay (ms)" for accuracy.

## [1.0.0] - 2026-xx-xx

### Added
- Initial release: JavaScript delay (Simple/Advanced) and defer with
  per-script exclude list, JS Release Delay fallback timer, CSS inline
  minification and non-render-blocking preload swap, browser cache and
  gzip/brotli rules via `.htaccess`, admin bar cache panel, per-page
  cache-disable meta box, full uninstall cleanup.
