=== Beplus Performance Booster ===
Contributors: bearsthemes, minhphamit
Tags: performance, lazy load, cache, minify, optimization
Requires at least: 5.0
Tested up to: 7.1.1
Stable tag: 1.3.10
Requires PHP: 8.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WordPress optimizer with JS/CSS minification, lazy loading, asset cleanup, and browser cache headers. Zero dependencies.

== Description ==

Beplus Performance Booster is a no-bloat performance plugin that gives you fine-grained
control over your site's front-end assets. All features can be toggled independently
from a single settings page (Settings > Beplus Performance Booster).

All front-end optimisations are bypassed for logged-in administrators so you never
accidentally break the admin panel or your own editing experience.

**Feature summary:**

* JavaScript delay (Simple / Advanced mode) and defer with per-script exclude list
* JS Release Delay: image-load fallback timer for releasing delayed scripts
* CSS file and inline minification with cache
* Remove Unused CSS: per-URL cached stripping of unused CSS rules
* Non-render-blocking stylesheet loading
* WordPress Core-managed image loading policy with targeted exclusions
* Remove emoji, wp-embed, Gutenberg CSS, WooCommerce assets on non-shop pages
* HTML minification and comment stripping
* Browser cache and gzip/brotli rules via .htaccess
* Per-page option to disable the cache for specific posts/pages
* Custom CDN (pull-zone) URL rewriting for static assets
* Automatic WebP/AVIF image serving when a matching file already exists
* Cloudflare integration: one-click cache purge, zone auto-detection via API
  Token, and Development Mode toggle from wp-admin
* Critical CSS per page type, generated in your own browser, so stylesheets can load after the first paint without a flash of unstyled content
* Priority Images (LCP): preload and top priority for the hero image, plus an "Analyze LCP" tool in the admin bar that finds it for you
* Google Fonts: font-display and preconnect, or download the fonts once and serve them from your own site
* Heartbeat control: slow the WordPress Heartbeat down or switch it off in the dashboard and on the front end
* Resource hints: preconnect and dns-prefetch for the third-party servers your first screen uses
* Safe Testing: try the optimizations as administrator while visitors see the untouched site, and compare any page with `?bepluspb_off=1`
* Automatic exclusions for WooCommerce, Elementor, Divi, XStore, Slider Revolution, Gravity Forms and payment/CAPTCHA scripts
* Cloudflare: purge only the pages you edit instead of the whole zone

Full settings reference (every option, default, and what it does): https://beplusthemes.com/products/beplus-performance-booster/

Credits: the Advanced "Delay JS" runtime (`assets/js/delay-advanced.js`) is derived from WP Meteor by Aleksandr Guidrevitch (https://wordpress.org/plugins/wp-meteor/), licensed GPLv3 or later, and modified for this plugin. Because of it the plugin as a whole is distributed under GPLv3 or later terms (GPLv2-or-later code may be combined with GPLv3-or-later code).

== Installation ==

1. Upload the `beplus-performance-booster` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **Settings > Beplus Performance Booster** to configure each feature.

== Frequently Asked Questions ==

= Will this plugin slow down my admin panel? =
No. Every optimisation hook is guarded by `is_admin()` and an additional check that
skips users with the `manage_options` capability on the front-end.

= I see a flash of unstyled content (FOUC) after enabling Non-Render-Blocking CSS. =
Your theme's own stylesheets (including those in sub-folders such as `assets/css/`) are kept render-blocking automatically, but plugin and page-builder stylesheets are deferred. To remove the flash without giving up the speed, turn on **Critical CSS** (Cache Files tab → Critical CSS): it prints the CSS the first screen needs and defers the rest. Otherwise add a URL keyword for the stylesheet that causes the flash to the **Exclude CSS Files** textarea; that file will be loaded normally while the rest are deferred.

= Does self-hosting Google Fonts make my server contact Google? =
Yes, but only when you choose "Self-host", and only your server (never your visitors' browsers): a few requests to fonts.googleapis.com and fonts.gstatic.com download the fonts your pages already use, once. See "External services" below.

= Why does my font still load from Google after I chose Self-host? =
The first time a logged-out visitor opens a page, the plugin only notes which Google Fonts it uses; a background WP-Cron job downloads them a few seconds later. Open one page in a private window and press "Download now" in the Google Fonts card to do it at once. If a download fails, the page keeps the Google link and the card shows the reason.

= The Browser Cache option says my .htaccess is not writable. =
Your server's file permissions do not allow PHP to write to `.htaccess`. Set the
file to 644 (or ask your host) and try again, or add the rules manually.

= Where are the minified CSS/JS cache files stored? =
In `wp-content/uploads/bepluspb-cache/` — inside your `wp-content` directory. The directory
is created automatically with an `index.php` stub (to prevent directory listing) and
a `.htaccess` stub (to block direct PHP execution).

= Is WooCommerce required? =
No. The WooCommerce asset-removal option is only applied when WooCommerce is active.
All other features work independently.

= Can I use this plugin alongside a caching plugin? =
Yes. The .htaccess browser-caching rules complement full-page caches (LiteSpeed
Cache, W3 Total Cache, WP Super Cache, etc.). The JS/CSS optimisations operate at
the PHP output level and work with most caching setups.

= What happens to my settings when I delete the plugin? =
The `uninstall.php` script removes all plugin data: the `bepluspb_settings` option, the
injected `.htaccess` rules, every file in `uploads/bepluspb-cache/`, and the
`_bepluspb_disable_cache` post meta from every post.

= Who develops this plugin? =
This plugin is developed and maintained by BePlus, a WordPress and Shopify development studio. You can learn more about our work at beplusthemes.com.

== External services ==

This plugin connects to outside services only in the two cases below. Both are optional and off by default, and neither runs on a visitor's page load.

**Google Fonts (only when "Google Fonts → Self-host" is selected)**
Your server downloads the Google Fonts stylesheets your own pages already use from fonts.googleapis.com and the font files they name from fonts.gstatic.com, once, in the background (WP-Cron) or when you press "Download now". The requests are made over HTTPS by your server with a generic browser User-Agent; they contain only the font stylesheet or font file being requested, no visitor data and no information about your site. After that your pages link the local copies. Google Fonts terms and privacy information: https://developers.google.com/fonts/terms and https://developers.google.com/fonts/faq/privacy

**Cloudflare (only when you enter an API token under "Cloudflare")**
When you press Test Connection, purge the cache or toggle Development Mode (or clear the plugin's cache with Cloudflare purging enabled), your server calls the Cloudflare API (api.cloudflare.com) with your API token to look up your zone and perform that action. Nothing about your visitors is sent. Cloudflare terms and privacy policy: https://www.cloudflare.com/website-terms/ and https://www.cloudflare.com/privacypolicy/

The optional Page Cache Preload only requests your own site's pages.

== Screenshots ==

1. **Dashboard tab** — Cache stats, master cache toggle, and the one-click recommended-settings panel.
2. **Cache Files tab (Page Cache)** — Full-page caching controls: lifespan, bypass cookies, mobile handling, and per-visitor exclusions.
3. **Status tab** — Live system status report covering PHP, WordPress, server environment, and actionable recommendations.
4. **Cloudflare tab** — API token setup, one-click cache purge, and Development Mode toggle without leaving wp-admin.
5. **Cleanup tab** — Remove unused assets (emoji scripts, oEmbed, Gutenberg CSS) and HTML output optimization.
6. **Advanced tab** — Font preload hints and a custom CDN (pull-zone) URL rewriter for static assets.
7. **Predictive Navigation tab** — Core speculation-rules integration with Safe/Balanced/Fast modes and path exclusions.
8. **Object Cache tab** — Redis/Memcached connection settings, persistent connections, and global cache groups.

== Changelog ==

= 1.3.10 =
* Fix: Minify HTML, Remove Unused CSS and part of the CDN rewriting had no effect on classic themes with WordPress 6.9 or newer, and when several of them were on only one worked.
* Fix: Delay JS (Advanced): the visitor's first click or tap could be lost, for example an Elementor accordion had to be clicked twice.
* Fix: the settings page no longer runs off the side of phones and tablets, and links to a tab open at the top of the page.
* Changed: long settings tabs have buttons that jump to each section, and Save Settings stays in view.

= 1.3.9 =
* New: WP-CLI commands: wp bepluspb status, purge [--cloudflare] and preload.
* New: optional Page Cache size limit (MB). The daily cleanup removes the oldest pages above it. Off by default.
* Changed: the "AI Optimizer" tab is now "MCP (Pro)", an information tab about a separate add-on. You can hide it.
* Fix: multisite: Page Cache is now separate for each site of a network. Before, the site saved last changed the lifetime and exclusions of all sites, and switching it off on one site switched it off everywhere.
* Security: multisite: only a network administrator, on the main site, can now change the Object Cache, which all sites share. Before, the administrator of any site could switch it off or point it at another server.
* Fix: multisite: Object Cache could return the settings or posts of another site, and site details came back empty. Open the Object Cache tab and press Install Drop-in again to get this fix.
* Fix: Object Cache: when Redis or Memcached could not be reached, a deleted setting could still be read until the page finished loading.
* Fix: Delay JS (Advanced) left the WooCommerce block cart and checkout empty until the visitor moved or tapped. Delay JS is now off on these two pages.
* Fix: Heartbeat Control: "Reduce" now works in the post editor and the post list.
* Fix: Non-Render-Blocking CSS no longer defers Elementor's slider and animation styles (Automatic Exclusions).
* Fix: Object Cache: replacing another plugin's drop-in and the purge button work again.
* New (developers): add-ons can add settings tabs with the bepluspb_admin_tabs filter and the bepluspb_admin_tab_panel action.

= 1.3.8 =
* New: Delay JS lets you keep chosen scripts running at once on the pages that need them, per page type (Single product, Shop and product categories, Home page; the product and shop rows appear only when WooCommerce is active). Tick ready-made groups (WooCommerce, product gallery, variation buttons, PPOM, XStore, Elementor, Divi, Flatsome, Avada, WPBakery, Bricks, Woodmart, Porto, Astra, Kadence, Beaver Builder, Slider Revolution, jQuery); only the groups of plugins and themes active on your site are listed. All groups are off by default.
* New: "Exclude from Delay JS only" box: keywords for scripts that must not be delayed, without affecting Defer or Minify. A line starting with re: is a regular expression.
* New: "Scripts seen on these pages": tick individual script files for a page type, from the scripts an administrator's debug visit saw there.
* New: Delay JS debug: as an administrator, add ?bepluspb-delay-debug=1 to a page address (with the option on) and view the page source to see which scripts are delayed or kept and why. Nobody else sees it.
* Fix: groups match the script name as well as its address, so they keep working after Minify JS has renamed a file.
* Note: letting more scripts run at once can raise INP on mobile. Enable only what a page needs and measure again.

= 1.3.7 =
* Fix: Delay JS (Simple and Advanced) broke sliders, menus, product grids and popups on Elementor and XStore pages ("Marionette is not defined", "elementorFrontendConfig is not defined", "React is not defined", "unsupported pseudo: focusable"). A script that runs at once now takes the libraries it needs, and in Advanced mode its inline data and translations, with it. Elementor's library folders are part of its Automatic Exclusions.
* New: Critical CSS option "Load the rest after the page has loaded" (off by default): the deferred stylesheets are fetched after the load event instead of competing with the first image.
* New: when another plugin already owns advanced-cache.php, the Cache Files and Status tabs now tell you which plugin it is.
* New: Delay JS option "Delay even if the script opts out": list keywords (for example gtm.start, pysOptions) to delay tracking scripts that ask plugins not to optimise them.
* New: XStore (theme and XStore Core) is part of Automatic Exclusions (Advanced tab).
* Change: Delay JS (Advanced) now delays Elementor and XStore scripts as well (it replays every script in its original order, so they no longer have to be kept out). Delay JS (Simple), Defer and Minify still keep them out.
* Fix: Critical CSS Generator could not save the result on heavy pages ("This is over the size limit"), or said "Saved" without storing anything on sites whose database alters special characters. The limit is now 250 KB, when the result is still too large embedded files and fonts are left out (and you are told), the saved CSS is plain ASCII, and a save that the database does not keep is reported instead of shown as saved.
* Fix: the Cloudflare tab. Every button said "Request failed" after a successful answer because of a script error, and Test Connection did not keep the zone it found, so "Purge Cloudflare Now" said "No Cloudflare zone configured". Real errors now show the HTTP code and the start of the answer.
* Fix: Cloudflare Development Mode "Check Status" now says whether it is ON or OFF instead of showing a dash.
* Change: on a page with Critical CSS, Elementor's stylesheets no longer block rendering (they load right after the first paint). Pages without Critical CSS are unchanged.
* Fix: the Status tab no longer says "Another caching/minification plugin is active" because of Elementor, Divi or Beaver Builder; only real caching and minification plugins raise it.

= 1.3.6 =
* Fix: the Object Cache drop-in no longer slows every page down when Redis or Memcached is unreachable. It now gives up after 1 second instead of waiting up to 60. Re-install the drop-in from the Object Cache tab to get the fix.
* Fix: the `users` and `site-transient` cache groups can no longer be stored in Redis, whatever the saved lists say. This prevents the "incomplete object" fatal error on wp-admin.
* Fix: the Cache switch, the quick-enable buttons and the Recommended Settings switches no longer turn off options that were on by default after an update.
* Fix: uninstalling removes the Remove Unused CSS token files and cleans every site of a multisite network. A host that needs FTP credentials no longer makes the uninstall stop with a fatal error.
* Fix: Browser Caching marks images and fonts as "immutable" only when the address carries a version number, and older Apache versions (before 2.4.7) no longer answer with a 500 error. Press Save on the Browser Caching option once to get the new rules.
* Fix: replacing another plugin's object-cache drop-in shows the real reason when the backup fails.
* Fix: the Object Cache drop-in opens one connection per request instead of two, and can replace a cached `false` value.

= 1.3.5 =
* New: Heartbeat control (Cleanup tab). Reduce how often WordPress pings admin-ajax.php, or switch the Heartbeat off, separately for the dashboard, the editors and the front end. The editors can only be slowed down, never switched off.
* New: Resource Hints (Advanced tab). Add `preconnect` (up to 4) and `dns-prefetch` (up to 10) hints for third-party servers; only valid http(s) origins are accepted.
* New: Automatic Exclusions (Advanced tab). When WooCommerce, Elementor, Divi, Slider Revolution or Gravity Forms is active, their scripts and styles stay out of minify, defer, delay and CSS deferral, and the cart, checkout and account pages stay out of the page cache. Payment and CAPTCHA scripts (Stripe, PayPal, reCAPTCHA, hCaptcha, Turnstile) are never delayed. On by default; every rule can be skipped, and your own Exclude boxes are never changed.
* New: Safe Testing (Cache Files tab). Only administrators get the optimizations while it is on; visitors see the site as if the plugin did nothing (the Page Cache pauses). Add `?bepluspb_off=1` to any address, or use "View without optimizations" in the admin bar, to load one page without the optimizations.
* New: every change listed under "Exact changes before save" in Recommended Settings has its own switch, saved at once without reloading the page.
* New: Recommended Settings levels Safe, Balanced and Strong next to the site type. Balanced is the plan you had before; Safe leaves out JS minify/defer and HTML minify; Strong adds Non-Render-Blocking CSS and Delay JS. "Restore Previous Settings" undoes it.
* New: Cloudflare "Purge Edited Pages" (off by default). When you publish, update, unpublish or trash a post, only its page, the home page, its archives, the author page and the feed are purged at Cloudflare; a bulk edit purges the whole zone once.

= 1.3.4 =
* Fix: Delay JS (Simple mode) now replays `DOMContentLoaded` and `load` for scripts that run late, so Contact Form 7 and similar forms work instead of reloading the page on submit.
* New: Delay JS never delays cookie/consent banners, Elementor's lazy-background script, "no-js" class switches or other lazy-load scripts, and respects `data-no-optimize`, `data-no-defer`, `data-no-delay` and `data-cfasync="false"`. "Exclude JS Files" now also keeps a script out of Minify JS.
* New: Delay JS (Advanced) plays Elementor entrance animations of the first screen on load instead of after the first interaction.
* New: JS Release Delay presets, and `?bepluspb-nodelay` in a URL loads that page with Delay JS off for comparing or debugging.
* New: HTML lazy load handles iframes (native lazy loading), loads every slide of a slider/carousel, has a "Load Images Early (px)" margin, and can lazy load inline background images (off by default).
* New: images without width/height keep their real proportions in the lazy-load placeholder (no page jump), loaded images get the class `lazyloaded` and fire a `lazyloaded` event, and a notice appears when another lazy-load plugin is active.
* Fix: HTML lazy load no longer breaks an `<img>` written inside an attribute value, and Delay JS (Advanced) leaves scripts inside `<noscript>`, `<template>`, `<textarea>` and comments alone.
* New: Priority Images can be set per page type (single, single-post, archive, blog, search). The list may hold up to 100 lines; one page preloads at most its first 4 matching lines.
* Change: Recommended Settings and the Status tab show option names as the settings screens do.
* Credits: the Advanced Delay JS runtime is derived from WP Meteor (GPLv3 or later).

= 1.3.3 =
* Fix: "Minify JS Files" no longer corrupts scripts that contain a regular expression ending in `\//` (for example Contact Form 7's `index.js`: the form stopped working and the page reloaded on submit). Already-minified one-line bundles are now left alone. Press "Purge ALL Cache" once after updating so the broken copies are rebuilt.
* New: "Lazy Load Method" in the Media settings. "Rewrite the page HTML" lazy-loads every image on the page, including images printed by Elementor and other page builders and `<picture>` sources, with a tiny placeholder and a small script that loads each image about 300 px before it is seen. The first images, eager/high-priority images and the `skip-lazy` / `no-lazy` classes are skipped, and it falls back to the browser's native loading when a Content-Security-Policy blocks inline scripts. The default stays "WordPress Core". Turn off other lazy-load plugins when you use it.
* Change: Elementor Pro's popup stylesheet (printed at the end of the page) no longer blocks rendering when Non-Render-Blocking CSS is on, or Critical CSS is on and the page has an entry.

= 1.3.2 =
* Fix: the Critical CSS Generator no longer saves the admin toolbar's page offset (an empty 32px band above the page for visitors). If you generated Critical CSS with 1.3.0 or 1.3.1, generate it again and save.

= 1.3.1 =
* Change: Critical CSS now works on its own. A page with saved Critical CSS prints it and loads every stylesheet after the first paint whether or not "Non-Render-Blocking CSS" is on; pages without an entry behave as before.
* New: the Critical CSS Generator analyses four screen sizes (phone, tablet, desktop, large screen) and, by default, also the area just below the first screen, so big monitors, tablets and a small scroll no longer show unstyled elements. After updating, generate your Critical CSS again.
* Fix: the Critical CSS Generator now says why an analysis failed (slow page, blocked frame, redirect, script error), works on slow connections and on pages where the footer script is delayed, and offers "Analyse this window only" as a fallback and a copyable technical report.
* Fix: the Critical CSS Generator and LCP Analyzer panels no longer scramble text on right-to-left sites.
* Fix: Google Fonts settings: the note about Self-host is no longer red and the font-display labels are no longer cut off.

= 1.3.0 =
* New: Critical CSS. Print the CSS the first screen needs in the page head and load every stylesheet after the first paint, with no flash of unstyled content. Generate it from the admin bar ("Generate Critical CSS"): the page is analysed in your browser on a phone-sized and a desktop-sized copy and saved per page type (front page, posts, pages, archives…; right-to-left pages separately). Or paste CSS by hand. Off by default; needs Non-Render-Blocking CSS.
* New: Priority Images (LCP). Tell the browser which image is the Largest Contentful Paint of a page: it is preloaded with high priority and no longer lazy-loaded. The new "Analyze LCP" tool in the admin bar finds the LCP element for mobile and desktop, explains what is wrong with it and fills Priority Images for you.
* New: Google Fonts. "Optimize" adds font-display and preconnect to Google Fonts links. "Self-host" downloads the fonts once to your own site (background download, or "Download now") so visitors' browsers no longer contact Google; until a font is downloaded the page keeps the Google link. Off by default. See "External services".
* New: with a CDN, the plugin now opens the connection to the CDN host early (preconnect).
* Fix: Non-Render-Blocking CSS no longer makes themes flash unstyled. All stylesheets inside your theme and parent theme folders (not only style.css) stay render-blocking unless Critical CSS covers the first paint.
* Fix: the Page Cache stayed off on multilingual sites that use one domain or subdomain per language (WPML, Polylang): it kept saying the site address had changed and cached nothing. After updating, press Save once on the Page Cache settings.
* Change: the readme now lists the external services (Google Fonts self-hosting, Cloudflare).

= 1.2.2 =
* New: Recommended Settings now recognises Elementor; keeps its CSS/JS alone since Elementor optimises its own. Fix: Remove Unused CSS keeps dynamically-added classes (menus, sliders, pop-ups, notices) and builds its stylesheet from several visits. Fix: Minify CSS/Inline All CSS rewrite relative url()/@import paths so fonts/images keep working after caching. Fix: Page Cache no longer stores a page before Remove Unused CSS finishes trimming it. Fix: Non-Render-Blocking CSS always keeps your theme's main stylesheet blocking, skips print/async stylesheets, and respects a Content-Security-Policy. New: Inline All CSS can skip Elementor stylesheets.

= 1.2.1 =
* Fix: a site could crash completely (wp-admin "Cannot redeclare wp_cache_init()") after turning Object Cache off; re-save/Install Drop-in once to update. Fix: Delay JS no longer double-submits a form, and inline "after" code stays in order.

= 1.2.0 =
* New: optional Page Cache Preload — after a cache clear, cron warms the home page and up to 500 recent pages in the background. Change: Page Cache lifespan capped at 1–24 hours (was 72) to avoid expired form tokens on cached pages.

= 1.1.14 =
* New: optional Page Cache (static HTML for logged-out visitors, auto-skipped for carts/forms/personalised pages) and a one-click admin-bar "Purge ALL Cache" button. Several fixes: Remove Unused CSS cache invalidation on save, admin/logged-in users always see original CSS/JS, safer .htaccess browser-cache rules, Delay JS no longer breaks inline scripts, faster Object Cache round-trips.

= 1.1.13 =
* Security: blocked web access to the object-cache drop-in backup folder (could contain cache passwords), unguessable backup names, drop-in restore now works on PHP-FPM hosts, Object Cache clear no longer wipes other sites/apps sharing the same Redis/Memcached server, CSS minification no longer mangles selectors like ".a :hover" or quoted strings.

= 1.1.12 =
* Reliability/security hardening of the Object Cache drop-in replace/restore flow (path/symlink checks, checksum-verified backups, transaction locking, automatic rollback); Dashboard Cache Actions reorganized; added WordPress 6.8+ Predictive Navigation (Core Speculation Rules, safe/balanced/fast modes, off by default) and local Recommended Settings with safe apply/restore; Lazy Load Core-attribute policy corrected for WP 5.5–6.4; an internal debug-log message now only appears when WP_DEBUG_LOG is explicitly on.

= 1.0.10 =
* Fix: Delay JS (Advanced) could silently do nothing when Remove Unused CSS was also enabled — a nested-output-buffer close-order bug discarded Delay JS's rewritten output. Fix: Delay JS (Simple) now preserves a script's `type`/`integrity`/`crossorigin`/`nonce`/`referrerpolicy` attributes on restore.

= 1.0.9 =
* New: Cloudflare tab (API-token zone detection, one-click purge, Development Mode toggle) and an optional Serve WebP/AVIF Images toggle. Fixed: Object Cache (Redis) silently never actually connecting; two crashes that could white-screen wp-admin via the `users`/`site-transient` cache groups (flush Redis once after updating); `install_dropin()` no longer installs without a valid saved config.

= 1.0.8 =
* Maintenance: `Requires PHP` raised to 8.1 (7.4 reached end-of-life). No functional changes.

= 1.0.7 =
* Security (hardening): the CSS/JS minify and Remove Unused CSS URL-to-path resolver now canonicalizes with `realpath()` and verifies the result stays inside the site root before reading a file. Reliability: root `.htaccess` is backed up once before this plugin's first write.

= 1.0.6 =
* Fixed: Remove Unused CSS cache wasn't invalidated when a page's own content changed (only the stylesheet file's mtime was checked) — now purged automatically on post save/publish, theme switch and Customizer save.

= 1.0.5 =
* Security: the Object Cache config file (can hold a plaintext Redis/Memcached password) is now blocked from direct HTTP access via `.htaccess` (nginx sites need an equivalent rule manually); cached values are now unserialized with `allowed_classes => false` to prevent PHP Object Injection.

= 1.0.4 =
* Added Object Cache support (Redis/Memcached drop-in) with its own settings tab, connection test, install/remove buttons, and a "⚡ Enable All Recommended" one-click button on the Dashboard.

= 1.0.3 =
* Added QUIC.cloud (or any pull-zone) CDN support: rewrites enqueued CSS/JS, media library images (incl. srcset) and matching content/widget URLs to a configured CDN domain.

= 1.0.2 =
* Added Remove Unused CSS: per-URL cached stripping of unused CSS rules, with a selector safelist and URL excludes.

= 1.0.1 =
* Added Delay Mode (Simple / Advanced) and JS Release Delay (ms) fallback timer for JS delay; now applies to logged-in administrators too.

= 1.0.0 =
* Initial release: JS delay/defer, JS Release Delay fallback timer, CSS/JS minification with disk cache, native lazy loading with an IntersectionObserver polyfill, LCP image protection, asset cleanup (emoji/wp-embed/Gutenberg/WooCommerce on non-shop pages), HTML minification, browser-cache/gzip .htaccess rules, per-page cache-disable meta box, and a full uninstall script.

(Full historical changelog: https://github.com/minhpham2015/beplus-performance-optimizer/blob/master/CHANGELOG.md)

== Upgrade Notice ==

= 1.3.10 =
Minify HTML, Remove Unused CSS and the CDN work again on classic themes with WordPress 6.9+: if you had them on, check your pages after updating. Also fixes a lost first click with Delay JS (Advanced) and the settings page on phones. If you use Delay JS (Advanced) with a page cache or CDN, press "Purge ALL Cache" once after updating.

= 1.3.9 =
Adds WP-CLI commands and an optional Page Cache size limit. The AI Optimizer tab is now MCP (Pro) and can be hidden. Multisite: fixes Page Cache and Object Cache settings of one site affecting the others. If you use Object Cache, open its tab and press Install Drop-in again.

= 1.3.8 =
Adds Delay JS exclusions by page type (product, shop, home), a Delay-only exclude box with regular expressions, and a debug view. Nothing changes until you tick a group; press "Purge ALL Cache" once after updating.

= 1.3.7 =
Fixes Elementor/XStore pages that broke with Delay JS (Simple and Advanced), Critical CSS that could not be saved, and the Cloudflare buttons. Press Test Connection once more on the Cloudflare tab, generate Critical CSS again, and press "Purge ALL Cache" once after updating.

= 1.3.6 =
Fixes for the Object Cache (connection timeout, `users` group) and for switches that reset default-on options. If you use Object Cache, open its tab and press Install Drop-in again to get the fixes. If you use Browser Caching, press Save once to refresh the rules.

= 1.3.5 =
Adds Heartbeat control, Resource Hints, Safe Testing, Recommended Settings levels and Cloudflare purge-by-page. Automatic Exclusions are on by default: scripts of WooCommerce, Elementor and a few other plugins are no longer delayed or deferred. Press "Purge ALL Cache" once after updating.

= 1.3.4 =
Delay JS now keeps consent banners and Elementor's background script running at once, fixes forms that reloaded the page in Simple mode, and plays Elementor entrance animations on load. HTML lazy load covers iframes and sliders.

= 1.3.3 =
Fixes "Minify JS Files" breaking scripts such as Contact Form 7 (press "Purge ALL Cache" once after updating) and adds an optional HTML lazy-load method that works with Elementor.

= 1.3.2 =
Fixes an empty band above the page caused by Critical CSS generated while logged in. If you use Critical CSS, generate it again and save after updating.

= 1.3.1 =
Critical CSS no longer needs Non-Render-Blocking CSS, and its generator covers more screen sizes. If you use Critical CSS, generate it again after updating.

= 1.3.0 =
Adds Critical CSS, Priority Images with an LCP Analyzer, and Google Fonts optimisation/self-hosting (all off by default). Non-Render-Blocking CSS now keeps your whole theme folder's CSS render-blocking (fixes the flash of unstyled content). Multilingual sites with one domain per language (WPML/Polylang): press Save once on the Page Cache settings after updating.

= 1.2.2 =
Makes Remove Unused CSS, Minify CSS, Inline All CSS and Non-Render-Blocking CSS much safer (fonts/images, JavaScript-toggled classes, theme stylesheet, CSP). Inline All CSS now skips Elementor stylesheets by default. Used-only CSS files are rebuilt automatically after updating.

= 1.2.1 =
Fixes a site-wide crash that could follow turning Object Cache off. If you use Object Cache, press "Install Drop-in" once on the Object Cache tab after updating.

= 1.2.0 =
Adds optional Page Cache Preload (off by default) that rebuilds the cache in the background after it is cleared. The Page Cache lifespan is now capped at 24 hours; a higher saved value is lowered automatically.

= 1.1.14 =
Adds an optional, off-by-default Page Cache, a one-click confirmed "Purge ALL Cache" in the admin bar, and many reliability fixes (Remove Unused CSS cache, .htaccess cache headers, Delay JS, Object Cache drop-in). Administrators now see the original CSS/JS; other logged-in users get the minified files. If you use Object Cache, the drop-in is updated: reinstall or update it from the Object Cache tab.

= 1.1.13 =
Security and reliability update: protects drop-in backups and the minified-file cache from exposing sensitive files, makes Object Cache replacement work on PHP-FPM hosts, and stops cache purges from affecting other sites sharing Redis/Memcached. If you use Object Cache with other sites on the same Redis server, set a unique WP_CACHE_KEY_SALT per site.

= 1.0.9 =
New Cloudflare integration (cache purge, Development Mode toggle) and
optional WebP/AVIF image serving on the CDN tab (both off by default). Fixes
critical Object Cache bugs: Redis was silently never connecting despite
reporting success, and caching the logged-in user or update-count indicator
through Redis could crash wp-admin. If you already had Object Cache
enabled, flush your Redis cache once after updating.

= 1.0.8 =
Requires PHP 8.1+ now (was 7.4, now end-of-life). No functional changes.

= 1.0.7 =
Security hardening for the CSS/JS path resolver (realpath + extension
allowlist) and automatic .htaccess backup before first write. Recommended.

= 1.0.6 =
Fixes stale CSS after editing content when "Remove Unused CSS" is enabled.
Recommended update for anyone using that feature.

= 1.0.5 =
Security fix: protects the Object Cache config file from direct HTTP access
and hardens the object-cache drop-in against PHP Object Injection.
Recommended update for anyone using the Object Cache feature with Redis or
Memcached.

= 1.0.4 =
New Object Cache tab, "Enable All Recommended" button, and PHP Extensions panel in Status. Object cache is off by default — install the drop-in from the settings page to activate.

= 1.0.3 =
New CDN tab: rewrite static-asset URLs to a QUIC.cloud (or other) CDN domain. Off by default — no upgrade steps required.

= 1.0.2 =
New Remove Unused CSS tab: per-URL cached stripping of unused CSS rules. Off by default — no upgrade steps required.

= 1.0.1 =
New JS delay options: Delay Mode (Simple/Advanced) and JS Release Delay (ms). No upgrade steps required.

= 1.0.0 =
Initial release — no upgrade steps required.
