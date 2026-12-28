<?php
/**
 * Delay JS exclusions that only apply to Delay JS (not to Defer or Minify) and that can depend on the page type.
 *
 * These sources feed one matcher:
 * - third-party services and plugins ticked for every page (`js_delay_skip`);
 * - the global "Exclude from Delay JS" box (`js_delay_exclude`), which understands `re:<pattern>` lines;
 * - presets (gallery, variations, PPOM, XStore...) ticked for a page type (`js_delay_rules`);
 * - the extra keywords typed for that page type.
 *
 * Presets match the script HANDLE as well as the URL, because Minify JS renames files to
 * `uploads/bepluspb-cache/{handle}-{hash}.js` and the `/plugins/<slug>/` part of the path is gone by then.
 *
 * Everything here only turns Delay JS OFF for the matching scripts. Nothing is downloaded, nothing is written
 * outside the plugin's own option, and a rule that cannot be evaluated is ignored (the script is then delayed
 * as usual).
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BEPLUSPB_Delay_Rules
 */
class BEPLUSPB_Delay_Rules {

	const PAGE_TYPES    = array( 'home', 'product', 'shop' );
	const MAX_LINES     = 100;
	const MAX_REGEX     = 20;
	const MAX_LINE_LEN  = 200;
	const MIN_KEYWORD   = 3;
	const MAX_SUBJECT   = 2048;   // Longest URL/handle that is matched against a rule.
	const MAX_INLINE    = 20480;  // Longest inline script text that is matched against a rule.
	const DEBUG_PARAM   = 'bepluspb-delay-debug';
	const MAX_DEBUG_ROW = 400;
	const SEEN_OPTION   = 'bepluspb_delay_seen'; // Scripts seen on debug visits, per page type (not autoloaded).
	const MAX_SEEN      = 200;                   // Scripts remembered per page type.
	const MAX_FILES     = 200;                   // Files ticked per page type.

	/**
	 * Memoised page type of this request.
	 *
	 * @var string|null
	 */
	private static $page_type = null;

	/**
	 * Parsed rules of this request: array( array( 'kind' => 'kw'|'re'|'handle'|'code' (inline code only), 'value' => string, 'why' => string, 'user' => typed by the administrator ) ).
	 *
	 * @var array|null
	 */
	private static $rules = null;

	/**
	 * Debug rows of this request.
	 *
	 * @var array
	 */
	private static $debug_rows = array();

	/**
	 * Debug state: null = not decided yet.
	 *
	 * @var bool|null
	 */
	private static $debug_on = null;

	// -------------------------------------------------------------------------
	// Page type
	// -------------------------------------------------------------------------

	/**
	 * Whether WooCommerce is active (the product and shop rows only make sense then).
	 *
	 * @return bool
	 */
	public static function woocommerce_active() {
		return class_exists( 'WooCommerce' ) || function_exists( 'is_woocommerce' );
	}

	/**
	 * Page types the settings screen offers on this site.
	 *
	 * @return array id => label
	 */
	public static function available_page_types() {
		$types = array();
		if ( self::woocommerce_active() ) {
			$types['product'] = __( 'Single product', 'beplus-performance-booster' );
			$types['shop']    = __( 'Shop and product categories', 'beplus-performance-booster' );
		}
		$types['home'] = __( 'Home page', 'beplus-performance-booster' );
		return $types;
	}

	/**
	 * The page type of the current request: product, shop, home or '' (anything else).
	 * Must be called after the main query ran (wp_enqueue_scripts, template_redirect).
	 *
	 * @return string
	 */
	public static function page_type() {
		if ( null !== self::$page_type ) {
			return self::$page_type;
		}
		$type = '';
		if ( function_exists( 'is_product' ) && is_product() ) {
			$type = 'product';
		} elseif ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) {
			$type = 'shop';
		} elseif ( ( function_exists( 'is_front_page' ) && is_front_page() ) || ( function_exists( 'is_home' ) && is_home() ) ) {
			$type = 'home';
		}
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filters the page type used for the Delay JS page rules.
			 *
			 * @param string $type product, shop, home or ''.
			 */
			$filtered = apply_filters( 'bepluspb_delay_page_type', $type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- prefixed.
			$type     = is_string( $filtered ) && ( '' === $filtered || in_array( $filtered, self::PAGE_TYPES, true ) ) ? $filtered : $type;
		}
		self::$page_type = $type;
		return $type;
	}

	/** Forget everything memoised for the request (tests, and a changed main query). */
	public static function reset() {
		self::$page_type  = null;
		self::$rules      = null;
		self::$debug_rows = array();
		self::$debug_on   = null;
	}

	// -------------------------------------------------------------------------
	// Presets
	// -------------------------------------------------------------------------

	/**
	 * The presets. `handles` are compared with the script handle (exactly, case-insensitive); `paths` are plain
	 * substrings of the script URL; `types` are the page types the preset is offered for; `detect` tells whether
	 * the plugin/theme it is for is active (the settings screen lists only detected presets); `rec` are the page types
	 * the "tick recommended" button ticks it for.
	 *
	 * @return array id => preset
	 */
	public static function presets() {
		$presets = array(
			'jquery'     => array(
				'label'   => __( 'jQuery core', 'beplus-performance-booster' ),
				'note'    => __( 'Off by default. Delay JS (Advanced) replays jQuery with everything else; keeping it unblocked makes the scripts that need it start at once. Delay JS (Simple) never delays jQuery.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => array(),
				'handles' => array( 'jquery', 'jquery-core', 'jquery-migrate' ),
				'paths'   => array( '/wp-includes/js/jquery/jquery.min.js', '/wp-includes/js/jquery/jquery-migrate' ),
				'detect'  => true,
			),
			'woo'        => array(
				'label'   => __( 'WooCommerce front end', 'beplus-performance-booster' ),
				'note'    => __( 'woocommerce, add-to-cart and BlockUI scripts.', 'beplus-performance-booster' ),
				'types'   => array( 'product', 'shop', 'home' ),
				'rec'     => array( 'product', 'shop' ),
				// Not wc-cart-fragments: running it at once fires an AJAX request on every page load.
				'handles' => array( 'woocommerce', 'wc-add-to-cart', 'wc-jquery-blockui', 'jquery-blockui' ),
				'paths'   => array( 'assets/js/frontend/woocommerce', 'assets/js/frontend/add-to-cart.', 'jquery-blockui' ),
				'detect'  => self::woocommerce_active(),
			),
			'gallery'    => array(
				'label'   => __( 'Product gallery (slider, zoom, lightbox)', 'beplus-performance-booster' ),
				'note'    => __( 'WooCommerce gallery scripts and the XStore Swiper/PhotoSwipe files.', 'beplus-performance-booster' ),
				'types'   => array( 'product', 'shop' ),
				'rec'     => array( 'product' ),
				'handles' => array( 'wc-single-product', 'wc-zoom', 'zoom', 'flexslider', 'wc-flexslider', 'photoswipe', 'photoswipe-ui-default', 'wc-photoswipe', 'photoswipe_optimize', 'et_swiper-slider', 'swiper' ),
				'paths'   => array( 'woocommerce/assets/js/flexslider/', 'woocommerce/assets/js/zoom/', 'woocommerce/assets/js/photoswipe/', 'single-product', 'photoswipe', 'swiper' ),
				'detect'  => self::woocommerce_active(),
			),
			'variations' => array(
				'label'   => __( 'Variation buttons (size, colour...)', 'beplus-performance-booster' ),
				'note'    => __( 'add-to-cart-variation with its Underscore and wp-util libraries.', 'beplus-performance-booster' ),
				'types'   => array( 'product', 'shop' ),
				'rec'     => array( 'product' ),
				'handles' => array( 'wc-add-to-cart-variation', 'wc-add-to-cart', 'underscore', 'wp-util' ),
				'paths'   => array( 'add-to-cart-variation' ),
				'detect'  => self::woocommerce_active(),
			),
			'ppom'       => array(
				'label'   => __( 'PPOM product fields', 'beplus-performance-booster' ),
				'note'    => __( 'PPOM for WooCommerce input, price, rules and popup scripts, plus the libraries they use.', 'beplus-performance-booster' ),
				'types'   => array( 'product', 'shop' ),
				'rec'     => array( 'product' ),
				'handles' => array( 'ppom-inputs', 'ppom-price', 'ppom-variation-rules', 'ppom-tooltip-lib', 'ppom-sm-popup', 'wc-accounting', 'accounting', 'jquery-ui-core', 'jquery-ui-datepicker' ),
				'paths'   => array( 'woocommerce-product-addon/', 'ppom' ),
				'detect'  => array(
					'plugins'   => array( 'ppom', 'woocommerce-product-addon/' ),
					'constants' => array( 'PPOM_VERSION' ),
					'classes'   => array( 'NM_PersonalizedProduct' ),
				),
			),
			'xstore'     => array(
				'label'   => __( 'XStore theme and XStore Core', 'beplus-performance-booster' ),
				'note'    => __( 'XStore theme scripts and the swatches (option buttons) from XStore Core.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'etheme_general_all_js', 'etheme_woocommerce_all_scripts', 'etheme_elementor_all_widgets_js', 'et-woo-swatches', 'et_swiper-slider', 'photoswipe_optimize' ),
				'paths'   => array( '/themes/xstore/js/', 'et-core-plugin/', 'etheme' ),
				'detect'  => array(
					'themes'  => array( 'xstore' ),
					'plugins' => array( 'et-core-plugin/' ),
				),
			),
			'elementor'  => array(
				'label'   => __( 'Elementor', 'beplus-performance-booster' ),
				'note'    => __( 'Elementor and Elementor Pro front-end scripts (widgets, sliders, popups).', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'elementor-*', 'swiper' ),
				'paths'   => array( 'elementor/assets/js/', 'elementor-pro/assets/js/', 'elementor/assets/lib/', 'elementor-pro/assets/lib/' ),
				'detect'  => array(
					'constants' => array( 'ELEMENTOR_VERSION' ),
					'plugins'   => array( 'elementor/', 'elementor-pro/' ),
				),
			),
			'divi'       => array(
				'label'   => __( 'Divi / Extra / Divi Builder', 'beplus-performance-booster' ),
				'note'    => __( 'Divi framework and module scripts.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'divi-*', 'et-builder-*', 'et-core-*', 'et-jquery-*', 'et_pb_*', 'et-divi-*' ),
				'paths'   => array( 'themes/divi/js/', 'themes/extra/scripts/', 'divi-builder/' ),
				'detect'  => array(
					'themes'  => array( 'divi', 'extra' ),
					'plugins' => array( 'divi-builder/' ),
				),
			),
			'flatsome'   => array(
				'label'   => __( 'Flatsome', 'beplus-performance-booster' ),
				'note'    => __( 'Flatsome theme scripts (header, sliders, product gallery, live search).', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'flatsome-*', 'flickity' ),
				'paths'   => array( 'themes/flatsome/assets/js/' ),
				'detect'  => array( 'themes' => array( 'flatsome' ) ),
			),
			'avada'      => array(
				'label'   => __( 'Avada / Fusion Builder', 'beplus-performance-booster' ),
				'note'    => __( 'Avada theme and Fusion Builder scripts.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'avada-*', 'fusion-*', 'cssua' ),
				'paths'   => array( 'themes/avada/assets/js/', 'fusion-builder/assets/js/', 'fusion-core/js/' ),
				'detect'  => array(
					'themes'  => array( 'avada' ),
					'plugins' => array( 'fusion-builder/' ),
				),
			),
			'wpbakery'   => array(
				'label'   => __( 'WPBakery Page Builder', 'beplus-performance-booster' ),
				'note'    => __( 'WPBakery front-end scripts (rows, sliders, tabs, grids).', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'wpb_composer_front_js', 'vc_*', 'vc-*', 'wpb-*' ),
				'paths'   => array( 'js_composer/assets/js/' ),
				'detect'  => array(
					'plugins'   => array( 'js_composer/' ),
					'constants' => array( 'WPB_VC_VERSION' ),
				),
			),
			'bricks'     => array(
				'label'   => __( 'Bricks', 'beplus-performance-booster' ),
				'note'    => __( 'Bricks front-end scripts.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'bricks-*' ),
				'paths'   => array( 'themes/bricks/assets/js/' ),
				'detect'  => array( 'themes' => array( 'bricks' ) ),
			),
			'woodmart'   => array(
				'label'   => __( 'Woodmart', 'beplus-performance-booster' ),
				'note'    => __( 'Woodmart theme scripts (header, product gallery, swatches, quick view).', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'wd-*', 'woodmart-*' ),
				'paths'   => array( 'themes/woodmart/js/' ),
				'detect'  => array( 'themes' => array( 'woodmart' ) ),
			),
			'porto'      => array(
				'label'   => __( 'Porto', 'beplus-performance-booster' ),
				'note'    => __( 'Porto theme scripts.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'porto-*', 'porto_*' ),
				'paths'   => array( 'themes/porto/js/' ),
				'detect'  => array( 'themes' => array( 'porto' ) ),
			),
			'astra'      => array(
				'label'   => __( 'Astra', 'beplus-performance-booster' ),
				'note'    => __( 'Astra theme scripts (menu, sticky header, WooCommerce extras).', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'astra-*' ),
				'paths'   => array( 'themes/astra/assets/js/' ),
				'detect'  => array( 'themes' => array( 'astra' ) ),
			),
			'kadence'    => array(
				'label'   => __( 'Kadence', 'beplus-performance-booster' ),
				'note'    => __( 'Kadence theme and Kadence Blocks scripts.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'kadence-*' ),
				'paths'   => array( 'themes/kadence/assets/js/', 'kadence-blocks/dist/' ),
				'detect'  => array(
					'themes'  => array( 'kadence' ),
					'plugins' => array( 'kadence-blocks/' ),
				),
			),
			'beaver'     => array(
				'label'   => __( 'Beaver Builder', 'beplus-performance-booster' ),
				'note'    => __( 'Beaver Builder front-end scripts.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'fl-builder*', 'jquery-bxslider' ),
				'paths'   => array( 'bb-plugin/js/', 'beaver-builder-lite-version/js/' ),
				'detect'  => array(
					'plugins'   => array( 'bb-plugin/', 'beaver-builder-lite-version/' ),
					'constants' => array( 'FL_BUILDER_VERSION' ),
				),
			),
			'revslider'  => array(
				'label'   => __( 'Slider Revolution', 'beplus-performance-booster' ),
				'note'    => __( 'Slider Revolution scripts: a slider that starts late shows an empty area at the top of the page.', 'beplus-performance-booster' ),
				'types'   => self::PAGE_TYPES,
				'rec'     => self::PAGE_TYPES,
				'handles' => array( 'revmin', 'tp-tools', 'rs-*', 'revslider*' ),
				'paths'   => array( 'revslider/', 'rs-plugin' ),
				'detect'  => array(
					'plugins'   => array( 'revslider/' ),
					'constants' => array( 'RS_REVISION' ),
				),
			),
		);
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filters the Delay JS presets (id => preset). Every entry is re-validated.
			 *
			 * @param array $presets Presets.
			 */
			$filtered = apply_filters( 'bepluspb_delay_presets', $presets ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- prefixed.
			$presets  = is_array( $filtered ) ? $filtered : $presets;
		}
		$clean = array();
		foreach ( $presets as $id => $preset ) {
			if ( is_string( $id ) && 1 === preg_match( '/^[a-z0-9_]{1,30}$/D', $id ) && is_array( $preset ) ) {
				$clean[ $id ] = $preset;
			}
		}
		return $clean;
	}

	/**
	 * Whether the plugin/theme a preset is for is active on this site.
	 *
	 * @param array $preset Preset.
	 * @return bool
	 */
	public static function preset_detected( $preset ) {
		$detect = isset( $preset['detect'] ) ? $preset['detect'] : true;
		if ( ! is_array( $detect ) ) {
			return (bool) $detect;
		}
		foreach ( isset( $detect['themes'] ) ? (array) $detect['themes'] : array() as $theme ) {
			foreach ( array( 'get_template', 'get_stylesheet' ) as $fn ) {
				if ( function_exists( $fn ) && strtolower( (string) $fn() ) === strtolower( (string) $theme ) ) {
					return true;
				}
			}
		}
		$plugins = array();
		if ( function_exists( 'get_option' ) ) {
			$plugins = array_map( 'strval', (array) get_option( 'active_plugins', array() ) );
			if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site_option' ) ) {
				$plugins = array_merge( $plugins, array_map( 'strval', array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) ) );
			}
		}
		foreach ( isset( $detect['plugins'] ) ? (array) $detect['plugins'] : array() as $needle ) {
			foreach ( $plugins as $plugin ) {
				if ( '' !== (string) $needle && false !== stripos( $plugin, (string) $needle ) ) {
					return true;
				}
			}
		}
		foreach ( isset( $detect['constants'] ) ? (array) $detect['constants'] : array() as $constant ) {
			if ( is_string( $constant ) && defined( $constant ) ) {
				return true;
			}
		}
		foreach ( isset( $detect['classes'] ) ? (array) $detect['classes'] : array() as $class ) {
			if ( is_string( $class ) && class_exists( $class, false ) ) {
				return true;
			}
		}
		return false;
	}

	// -------------------------------------------------------------------------
	// Third-party services and plugins that run at once on every page (`js_delay_skip`)
	// -------------------------------------------------------------------------

	/**
	 * Headings of the third-party list.
	 *
	 * @return array id => label
	 */
	public static function service_groups() {
		return array(
			'analytics' => __( 'Analytics', 'beplus-performance-booster' ),
			'ads'       => __( 'Ads and marketing', 'beplus-performance-booster' ),
			'chat'      => __( 'Chat', 'beplus-performance-booster' ),
			'media'     => __( 'Maps, video and embeds', 'beplus-performance-booster' ),
		);
	}

	/**
	 * Third-party services: id => array( group, label (a brand name), URL keywords, keywords of its inline snippet ).
	 * URL keywords also match inline code, because a snippet that loads the file contains its address.
	 *
	 * @return array
	 */
	public static function services() {
		return array(
			'google_analytics'   => array( 'analytics', 'Google Analytics (gtag.js)', array( 'googletagmanager.com/gtag/', 'google-analytics.com' ), array( 'gtag(' ) ),
			'google_tag_manager' => array( 'analytics', 'Google Tag Manager', array( 'googletagmanager.com/gtm.js' ), array( 'gtm.start' ) ),
			'clarity'            => array( 'analytics', 'Microsoft Clarity', array( 'clarity.ms' ), array() ),
			'hotjar'             => array( 'analytics', 'Hotjar', array( 'static.hotjar.com' ), array( '_hjSettings' ) ),
			'matomo'             => array( 'analytics', 'Matomo', array( 'matomo.js', 'piwik.js', 'cdn.matomo.cloud' ), array( '_paq.push' ) ),
			'plausible'          => array( 'analytics', 'Plausible', array( 'plausible.io/js/' ), array() ),
			'yandex_metrica'     => array( 'analytics', 'Yandex Metrica', array( 'mc.yandex.ru' ), array() ),
			'ab_testing'         => array( 'analytics', 'A/B testing (VWO, Optimizely)', array( 'visualwebsiteoptimizer.com', 'cdn.optimizely.com' ), array( '_vwo_code' ) ),
			'facebook_pixel'     => array( 'ads', 'Facebook (Meta) Pixel', array( '/fbevents.js' ), array( 'fbq(' ) ),
			'google_ads'         => array( 'ads', 'Google Ads and AdSense', array( 'googlesyndication.com', 'googleadservices.com', 'doubleclick.net' ), array( 'adsbygoogle' ) ),
			'tiktok_pixel'       => array( 'ads', 'TikTok Pixel', array( 'analytics.tiktok.com' ), array( 'ttq.' ) ),
			'pinterest_tag'      => array( 'ads', 'Pinterest Tag', array( 's.pinimg.com/ct' ), array( 'pintrk(' ) ),
			'linkedin_insight'   => array( 'ads', 'LinkedIn Insight Tag', array( 'snap.licdn.com' ), array( '_linkedin_partner_id' ) ),
			'microsoft_ads'      => array( 'ads', 'Microsoft Ads', array( 'bat.bing.com' ), array() ),
			'x_pixel'            => array( 'ads', 'X (Twitter) Pixel', array( 'static.ads-twitter.com' ), array( 'twq(' ) ),
			'snapchat_pixel'     => array( 'ads', 'Snapchat Pixel', array( 'sc-static.net/scevent' ), array( 'snaptr(' ) ),
			'klaviyo'            => array( 'ads', 'Klaviyo', array( 'static.klaviyo.com' ), array( '_learnq' ) ),
			'mailchimp'          => array( 'ads', 'Mailchimp', array( 'chimpstatic.com', 'list-manage.com' ), array() ),
			'tawk'               => array( 'chat', 'Tawk.to', array( 'embed.tawk.to' ), array( 'Tawk_API' ) ),
			'crisp'              => array( 'chat', 'Crisp', array( 'client.crisp.chat' ), array( 'CRISP_WEBSITE_ID' ) ),
			'intercom'           => array( 'chat', 'Intercom', array( 'widget.intercom.io' ), array( 'intercomSettings' ) ),
			'tidio'              => array( 'chat', 'Tidio', array( 'code.tidio.co' ), array() ),
			'zendesk'            => array( 'chat', 'Zendesk', array( 'static.zdassets.com' ), array( 'zESettings' ) ),
			'livechat'           => array( 'chat', 'LiveChat', array( 'cdn.livechatinc.com' ), array( '__lc.license' ) ),
			'hubspot'            => array( 'chat', 'HubSpot (chat, forms, tracking)', array( 'js.hs-scripts.com', 'js.hsforms.net', 'js.hs-analytics.net' ), array( 'hbspt.' ) ),
			'facebook_sdk'       => array( 'chat', 'Facebook SDK (Messenger, page plugin)', array( 're:connect\\.facebook\\.net/[^/]+/sdk' ), array( 'fbAsyncInit' ) ),
			'zalo'               => array( 'chat', 'Zalo', array( 'sp.zalo.me' ), array() ),
			'google_maps'        => array( 'media', 'Google Maps', array( 'maps.googleapis.com/maps/api', 'maps.google.com/maps/api' ), array( 'google.maps.' ) ),
			'youtube'            => array( 'media', 'YouTube player', array( 'youtube.com/iframe_api', 'youtube.com/player_api' ), array( 'YT.Player' ) ),
			'vimeo'              => array( 'media', 'Vimeo player', array( 'player.vimeo.com/api' ), array( 'Vimeo.Player' ) ),
			'social_embeds'      => array( 'media', 'Instagram and X (Twitter) embeds', array( 'instagram.com/embed.js', 'platform.twitter.com/widgets.js' ), array() ),
			'trustpilot'         => array( 'media', 'Trustpilot', array( 'widget.trustpilot.com' ), array() ),
			'calendly'           => array( 'media', 'Calendly', array( 'assets.calendly.com' ), array( 'Calendly.' ) ),
		);
	}

	/**
	 * Active plugins of this site: folder => name. Single-file plugins have no folder to match and are left out.
	 *
	 * @return array
	 */
	public static function site_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active = array_map( 'strval', (array) get_option( 'active_plugins', array() ) );
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			$active = array_merge( $active, array_map( 'strval', array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) ) );
		}
		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$slug = dirname( (string) $file );
			// Not this plugin or its add-on: they have nothing to keep out.
			if ( in_array( $file, $active, true ) && self::valid_slug( $slug ) && 0 !== strpos( $slug, 'beplus-performance-' ) ) {
				$out[ $slug ] = ! empty( $data['Name'] ) ? wp_strip_all_tags( $data['Name'] ) : $slug;
			}
		}
		natcasesort( $out );
		return $out;
	}

	/**
	 * Whether other rules already keep a plugin's scripts out of Delay JS (Automatic exclusions, built-in list).
	 *
	 * @param string $slug Plugin folder.
	 * @param array  $opts Options.
	 * @return bool
	 */
	public static function plugin_is_automatic( $slug, $opts ) {
		if ( BEPLUSPB_JS::is_builtin_excluded( '/' . $slug . '/' ) ) {
			return true;
		}
		$context = isset( $opts['js_delay_mode'] ) && 'advanced' === $opts['js_delay_mode'] ? 'delay_advanced' : '';
		foreach ( BEPLUSPB_Compat::automatic( $opts, 'js', $context ) as $keyword ) {
			if ( 0 === strpos( $keyword, $slug . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A plugin folder name that may be stored and matched.
	 *
	 * @param mixed $slug Folder.
	 * @return bool
	 */
	private static function valid_slug( $slug ) {
		return self::valid_handle( $slug ) && '' !== trim( $slug, '.' );
	}

	/**
	 * Clean the ticked services and plugins.
	 *
	 * @param mixed $posted Checkbox names (id => 1) or the stored lists, under `services` and `plugins`.
	 * @return array{services:string[],plugins:string[]}
	 */
	public static function sanitize_skip( $posted ) {
		$clean = array(
			'services' => array(),
			'plugins'  => array(),
		);
		foreach ( array_keys( $clean ) as $kind ) {
			if ( ! is_array( $posted ) || empty( $posted[ $kind ] ) || ! is_array( $posted[ $kind ] ) ) {
				continue;
			}
			foreach ( $posted[ $kind ] as $key => $value ) {
				// The stored form is a list (0 => id). A folder can be a number too, but its value is then "1".
				$id = is_int( $key ) && is_string( $value ) && '1' !== $value ? $value : ( $value ? (string) $key : '' );
				if ( 'services' === $kind ? isset( self::services()[ $id ] ) : self::valid_slug( $id ) ) {
					$clean[ $kind ][] = $id;
				}
			}
			$clean[ $kind ] = array_slice( array_values( array_unique( $clean[ $kind ] ) ), 0, self::MAX_FILES );
		}
		return $clean;
	}

	/**
	 * The rules of the ticked services and plugins.
	 *
	 * @param mixed $skip Stored `js_delay_skip`.
	 * @return array
	 */
	private static function skip_rules( $skip ) {
		$skip     = self::sanitize_skip( $skip );
		$services = self::services();
		$rules    = array();
		foreach ( $skip['services'] as $id ) {
			/* translators: %s: service name. */
			$why = sprintf( __( 'service %s', 'beplus-performance-booster' ), $services[ $id ][1] );
			foreach ( $services[ $id ][2] as $url ) {
				$regex   = 0 === strpos( $url, 're:' );
				$rules[] = array(
					'kind'  => $regex ? 're' : 'kw',
					'value' => $regex ? self::compile_regex( substr( $url, 3 ) ) : $url,
					'user'  => true,
					'why'   => $why,
				);
			}
			foreach ( $services[ $id ][3] as $code ) {
				$rules[] = array(
					'kind'  => 'code',
					'value' => $code,
					'user'  => true,
					'why'   => $why,
				);
			}
		}
		$folder = defined( 'WP_PLUGIN_DIR' ) ? basename( WP_PLUGIN_DIR ) : 'plugins';
		foreach ( $skip['plugins'] as $slug ) {
			$rules[] = array(
				'kind'  => 'kw',
				'value' => '/' . $folder . '/' . $slug . '/',
				/* translators: %s: plugin folder. */
				'why'   => sprintf( __( 'plugin %s', 'beplus-performance-booster' ), $slug ),
			);
		}
		return $rules;
	}

	// -------------------------------------------------------------------------
	// Parsing, validation and saving
	// -------------------------------------------------------------------------

	/**
	 * Turn the pattern after `re:` into a delimited regex, or '' when it is not acceptable.
	 *
	 * @param string $pattern Pattern typed by the administrator.
	 * @return string
	 */
	public static function compile_regex( $pattern ) {
		$pattern = (string) $pattern;
		if ( '' === $pattern || strlen( $pattern ) > self::MAX_LINE_LEN || preg_match( '/[\x00-\x1F\x7F]/', $pattern ) ) {
			return '';
		}
		$regex = '~' . str_replace( '~', '\\~', $pattern ) . '~i';
		// Compile it once against an empty string; turn the warning of an invalid pattern into a failure.
		$failed = false;
		set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_set_error_handler, WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- local, restored right below; only detects an invalid pattern.
			static function () use ( &$failed ) {
				$failed = true;
				return true;
			}
		);
		$result = preg_match( $regex, '' );
		restore_error_handler();
		if ( $failed || false === $result || PREG_NO_ERROR !== preg_last_error() ) {
			return '';
		}
		return $regex;
	}

	/**
	 * Clean a textarea of keywords: one per line, `re:<pattern>` for a regular expression.
	 *
	 * @param string $text   Raw text.
	 * @param array  $errors Lines that were dropped, with the reason (by reference).
	 * @return string Newline-separated valid lines.
	 */
	public static function sanitize_text( $text, &$errors = array() ) {
		$out   = array();
		$regex = 0;
		$lines = preg_split( '/\R/', (string) $text );
		$lines = is_array( $lines ) ? $lines : array();
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( count( $out ) >= self::MAX_LINES ) {
				$errors[] = sprintf( /* translators: %d: maximum number of lines. */ __( 'Only the first %d lines are kept.', 'beplus-performance-booster' ), self::MAX_LINES );
				break;
			}
			if ( strlen( $line ) > self::MAX_LINE_LEN || preg_match( '/[\x00-\x1F\x7F<>"`]/', $line ) ) {
				$errors[] = sprintf( /* translators: %s: the rejected line. */ __( '"%s" was not saved (too long or contains forbidden characters).', 'beplus-performance-booster' ), self::short( $line, 40 ) );
				continue;
			}
			if ( 0 === stripos( $line, 're:' ) ) {
				$line = 're:' . ltrim( substr( $line, 3 ) );
				if ( ++$regex > self::MAX_REGEX ) {
					$errors[] = sprintf( /* translators: %d: maximum number of regular expressions. */ __( 'Only %d regular expressions are kept.', 'beplus-performance-booster' ), self::MAX_REGEX );
					continue;
				}
				if ( '' === self::compile_regex( substr( $line, 3 ) ) ) {
					$errors[] = sprintf( /* translators: %s: the rejected line. */ __( '"%s" is not a valid regular expression and was not saved.', 'beplus-performance-booster' ), self::short( $line, 40 ) );
					continue;
				}
			} elseif ( strlen( $line ) < self::MIN_KEYWORD ) {
				$errors[] = sprintf( /* translators: %s: the rejected line. */ __( '"%s" is too short to be a safe keyword and was not saved.', 'beplus-performance-booster' ), $line );
				continue;
			}
			$out[] = $line;
		}
		return implode( "\n", array_values( array_unique( $out ) ) );
	}

	/**
	 * Clean the per page type rules of the settings form.
	 *
	 * @param mixed $posted Posted js_delay_rules (type => array( presets => list, keywords => text )).
	 * @param array $errors Dropped lines (by reference).
	 * @return array type => array( presets => list, keywords => string ); types without anything are left out.
	 */
	public static function sanitize_rules( $posted, &$errors = array() ) {
		$clean   = array();
		$presets = array_keys( self::presets() );
		if ( ! is_array( $posted ) ) {
			return $clean;
		}
		foreach ( self::PAGE_TYPES as $type ) {
			if ( empty( $posted[ $type ] ) || ! is_array( $posted[ $type ] ) ) {
				continue;
			}
			$ticked = array();
			if ( isset( $posted[ $type ]['presets'] ) && is_array( $posted[ $type ]['presets'] ) ) {
				foreach ( $posted[ $type ]['presets'] as $key => $value ) {
					// Checkbox names (preset => 1) or a plain list of ids.
					$id = is_string( $key ) && ! is_numeric( $key ) ? ( $value ? $key : '' ) : ( is_string( $value ) ? $value : '' );
					if ( '' !== $id && in_array( $id, $presets, true ) ) {
						$ticked[] = $id;
					}
				}
			}
			$keywords = isset( $posted[ $type ]['keywords'] ) && is_string( $posted[ $type ]['keywords'] )
				? self::sanitize_text( $posted[ $type ]['keywords'], $errors )
				: '';
			$files    = array();
			if ( isset( $posted[ $type ]['files'] ) && is_array( $posted[ $type ]['files'] ) ) {
				foreach ( $posted[ $type ]['files'] as $handle => $value ) {
					if ( $value && self::valid_handle( (string) $handle ) && count( $files ) < self::MAX_FILES ) {
						$files[] = (string) $handle;
					}
				}
			}
			if ( $ticked || '' !== $keywords || $files ) {
				$clean[ $type ] = array(
					'presets'  => array_values( array_unique( $ticked ) ),
					'keywords' => $keywords,
					'files'    => array_values( array_unique( $files ) ),
				);
			}
		}
		return $clean;
	}

	/**
	 * Parse a keyword textarea into rules.
	 *
	 * @param string $text Text saved by sanitize_text() (re-validated here).
	 * @param string $why  Where the rules come from (debug output).
	 * @return array
	 */
	private static function parse_text( $text, $why ) {
		$rules = array();
		$regex = 0;
		$lines = preg_split( '/\R/', (string) $text );
		foreach ( is_array( $lines ) ? array_slice( $lines, 0, self::MAX_LINES ) : array() as $line ) {
			$line = trim( $line );
			if ( '' === $line || strlen( $line ) > self::MAX_LINE_LEN ) {
				continue;
			}
			if ( 0 === stripos( $line, 're:' ) ) {
				$compiled = ++$regex <= self::MAX_REGEX ? self::compile_regex( substr( $line, 3 ) ) : '';
				if ( '' !== $compiled ) {
					$rules[] = array(
						'kind'  => 're',
						'value' => $compiled,
						'user'  => true,
						'why'   => $why . ': ' . $line,
					);
				}
			} elseif ( strlen( $line ) >= self::MIN_KEYWORD ) {
				$rules[] = array(
					'kind'  => 'kw',
					'value' => $line,
					'user'  => true,
					'why'   => $why . ': ' . $line,
				);
			}
		}
		return $rules;
	}

	/**
	 * The rules in force on this request: the global Delay-only box plus the page rules of the current page type.
	 *
	 * @return array
	 */
	public static function rules() {
		if ( null !== self::$rules ) {
			return self::$rules;
		}
		self::$rules = array();
		if ( ! function_exists( 'bepluspb_get_options' ) ) {
			return self::$rules;
		}
		$opts = bepluspb_get_options();
		if ( ! empty( $opts['js_delay_exclude'] ) ) {
			self::$rules = self::parse_text( $opts['js_delay_exclude'], __( 'Exclude from Delay JS box', 'beplus-performance-booster' ) );
		}
		if ( ! empty( $opts['js_delay_skip'] ) ) {
			self::$rules = array_merge( self::$rules, self::skip_rules( $opts['js_delay_skip'] ) );
		}
		$type = self::page_type();
		if ( '' !== $type && ! empty( $opts['js_delay_rules'][ $type ] ) && is_array( $opts['js_delay_rules'][ $type ] ) ) {
			$page    = $opts['js_delay_rules'][ $type ];
			$presets = self::presets();
			foreach ( isset( $page['presets'] ) ? (array) $page['presets'] : array() as $id ) {
				if ( ! is_string( $id ) || ! isset( $presets[ $id ] ) ) {
					continue;
				}
				foreach ( isset( $presets[ $id ]['handles'] ) ? (array) $presets[ $id ]['handles'] : array() as $handle ) {
					// A handle, or a prefix ending in * (builder scripts share a prefix: elementor-*, flatsome-*).
					if ( is_string( $handle ) && strlen( $handle ) <= self::MAX_LINE_LEN && 1 === preg_match( '/^[A-Za-z0-9_.\-]{2,}\*?$/D', $handle ) ) {
						self::$rules[] = array(
							'kind'  => 'handle',
							'value' => strtolower( $handle ),
							/* translators: %s: preset id. */
							'why'   => sprintf( __( 'preset %s', 'beplus-performance-booster' ), $id ) . ' (handle ' . $handle . ')',
						);
					}
				}
				foreach ( isset( $presets[ $id ]['paths'] ) ? (array) $presets[ $id ]['paths'] : array() as $path ) {
					if ( is_string( $path ) && strlen( $path ) >= self::MIN_KEYWORD && strlen( $path ) <= self::MAX_LINE_LEN ) {
						self::$rules[] = array(
							'kind'  => 'kw',
							'value' => $path,
							/* translators: %s: preset id. */
							'why'   => sprintf( __( 'preset %s', 'beplus-performance-booster' ), $id ) . ' (' . $path . ')',
						);
					}
				}
			}
			// Files ticked in the "scripts seen" list: exact handles.
			foreach ( isset( $page['files'] ) ? array_slice( (array) $page['files'], 0, self::MAX_FILES ) : array() as $file ) {
				if ( self::valid_handle( $file ) ) {
					self::$rules[] = array(
						'kind'  => 'handle',
						'value' => strtolower( $file ),
						/* translators: %s: script handle. */
						'why'   => sprintf( __( 'file ticked for this page type (%s)', 'beplus-performance-booster' ), $file ),
					);
				}
			}
			if ( ! empty( $page['keywords'] ) ) {
				/* translators: %s: page type. */
				self::$rules = array_merge( self::$rules, self::parse_text( $page['keywords'], sprintf( __( '%s page keywords', 'beplus-performance-booster' ), $type ) ) );
			}
		}
		return self::$rules;
	}

	// -------------------------------------------------------------------------
	// Matching
	// -------------------------------------------------------------------------

	/**
	 * The handle of a script from the id of its tag (`handle-js`), or '' when it has none.
	 *
	 * @param string $id Tag id.
	 * @return string
	 */
	public static function handle_from_id( $id ) {
		return 1 === preg_match( '/^(.+)-js$/D', (string) $id, $m ) ? $m[1] : '';
	}

	/**
	 * Why a script is kept out of Delay JS by these rules ('' when it is not).
	 *
	 * @param string $handle Script handle ('' when unknown).
	 * @param string $src    Script URL ('' for an inline script).
	 * @return string Reason for the debug output, '' when no rule matches.
	 */
	public static function excluded_reason( $handle, $src ) {
		$name   = (string) $handle;
		$handle = strtolower( substr( $name, 0, self::MAX_SUBJECT ) );
		$src    = substr( (string) $src, 0, self::MAX_SUBJECT );
		$rules  = self::rules();
		if ( ! $rules ) {
			return '';
		}
		// Minify JS changed the URL to bepluspb-cache/{handle}-{hash}.js: the registered one still names the plugin.
		$scripts  = '' !== $handle && function_exists( 'wp_scripts' ) ? wp_scripts() : null;
		$original = isset( $scripts->registered[ $name ]->src ) && is_string( $scripts->registered[ $name ]->src ) ? substr( $scripts->registered[ $name ]->src, 0, self::MAX_SUBJECT ) : '';
		foreach ( $rules as $rule ) {
			if ( 'code' === $rule['kind'] ) {
				continue;
			}
			if ( 'handle' === $rule['kind'] ) {
				$want   = $rule['value'];
				$prefix = '*' === substr( $want, -1 );
				if ( '' !== $handle && ( $prefix ? 0 === strpos( $handle, substr( $want, 0, -1 ) ) : $handle === $want ) ) {
					return $rule['why'];
				}
				continue;
			}
			foreach ( array_unique( array( $src, $original, $handle ) ) as $subject ) {
				if ( '' !== $subject && self::subject_matches( $rule, $subject ) ) {
					return $rule['why'];
				}
			}
		}
		return '';
	}

	/**
	 * Why an inline script is kept out of Delay JS by the keyword/regex rules ('' when it is not). Presets and plugins
	 * are not matched against code, only services, keywords and regular expressions.
	 *
	 * @param string $content Inline code.
	 * @return string
	 */
	public static function inline_excluded_reason( $content ) {
		$content = substr( (string) $content, 0, self::MAX_INLINE );
		if ( '' === $content ) {
			return '';
		}
		foreach ( self::rules() as $rule ) {
			if ( ! empty( $rule['user'] ) && self::subject_matches( $rule, $content ) ) {
				return $rule['why'];
			}
		}
		return '';
	}

	/**
	 * Whether one keyword/regex rule matches a string. A regex that cannot be evaluated never matches.
	 *
	 * @param array  $rule    Rule.
	 * @param string $subject String.
	 * @return bool
	 */
	private static function subject_matches( $rule, $subject ) {
		if ( 're' === $rule['kind'] ) {
			$hit = preg_match( $rule['value'], $subject );
			return 1 === $hit;
		}
		return false !== stripos( $subject, $rule['value'] );
	}

	/**
	 * The plain (non-regex) keywords in force, for the Simple mode browser loader.
	 *
	 * @return string[]
	 */
	public static function plain_keywords() {
		$out = array();
		foreach ( self::rules() as $rule ) {
			if ( 'kw' === $rule['kind'] ) {
				$out[] = $rule['value'];
			}
		}
		return array_values( array_unique( $out ) );
	}

	// -------------------------------------------------------------------------
	// Debug
	// -------------------------------------------------------------------------

	/**
	 * Whether this request is a Delay JS debug request: the option is on, the URL carries the parameter and the
	 * visitor is an administrator. Administrators otherwise see the untouched page, so this is the one way for them
	 * to see what visitors get. Output only ever reaches that administrator.
	 *
	 * @param array $opts Options.
	 * @return bool
	 */
	public static function debug_requested( $opts ) {
		if ( empty( $opts['js_delay_debug'] ) || ! isset( $_GET[ self::DEBUG_PARAM ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only switch, nothing is stored.
			return false;
		}
		return function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
	}

	/**
	 * Whether debug rows are being collected (same test as debug_requested(), memoised).
	 *
	 * @return bool
	 */
	public static function debug_on() {
		if ( null === self::$debug_on ) {
			self::$debug_on = function_exists( 'bepluspb_get_options' ) && self::debug_requested( bepluspb_get_options() );
		}
		return self::$debug_on;
	}

	/**
	 * Remember one script decision for the debug report.
	 *
	 * @param string $what     Handle, URL or start of the inline code.
	 * @param bool   $delayed  Whether the script is delayed.
	 * @param string $reason   Why it is kept (empty when delayed).
	 * @param string $handle  Script handle, when known (the "scripts seen" list is built from these).
	 * @param string $url     Script URL, when known.
	 */
	public static function record( $what, $delayed, $reason = '', $handle = '', $url = '' ) {
		if ( ! self::debug_on() || count( self::$debug_rows ) >= self::MAX_DEBUG_ROW ) {
			return;
		}
		self::$debug_rows[] = array( self::short( preg_replace( '/\s+/', ' ', (string) $what ), 140 ), $delayed, (string) $reason, (string) $handle, (string) $url );
	}

	// -------------------------------------------------------------------------
	// Scripts seen on debug visits (the file list of the settings screen)
	// -------------------------------------------------------------------------

	/**
	 * A handle that may be stored and ticked.
	 *
	 * @param mixed $handle Handle.
	 * @return bool
	 */
	public static function valid_handle( $handle ) {
		return is_string( $handle ) && 1 === preg_match( '/^[A-Za-z0-9_.\-]{1,100}$/D', $handle );
	}

	/**
	 * Scripts remembered for a page type: handle => array( 'u' => short URL, 's' => 'd' (delayed) | 'k' (kept) ).
	 *
	 * @param string $type Page type.
	 * @return array{time:int,items:array}
	 */
	public static function seen( $type ) {
		$empty = array(
			'time'  => 0,
			'items' => array(),
		);
		if ( ! function_exists( 'get_option' ) || ! in_array( $type, self::PAGE_TYPES, true ) ) {
			return $empty;
		}
		$all = get_option( self::SEEN_OPTION, array() );
		if ( ! is_array( $all ) || empty( $all[ $type ]['items'] ) || ! is_array( $all[ $type ]['items'] ) ) {
			return $empty;
		}
		$items = array();
		foreach ( $all[ $type ]['items'] as $handle => $item ) {
			$handle = (string) $handle;
			if ( self::valid_handle( $handle ) && is_array( $item ) ) {
				$items[ $handle ] = array(
					'u' => isset( $item['u'] ) ? self::clean_url( $item['u'] ) : '',
					's' => isset( $item['s'] ) && 'k' === $item['s'] ? 'k' : 'd',
				);
			}
		}
		return array(
			'time'  => isset( $all[ $type ]['time'] ) ? (int) $all[ $type ]['time'] : 0,
			'items' => $items,
		);
	}

	/**
	 * A URL for display: no query string, no control characters, at most 160 characters.
	 *
	 * @param mixed $url URL.
	 * @return string
	 */
	private static function clean_url( $url ) {
		$url = is_string( $url ) ? preg_replace( '/[\x00-\x1F\x7F<>"\'`\\\\]/', '', strtok( $url, '?#' ) ) : '';
		return self::short( (string) $url, 160 );
	}

	/**
	 * Merge the scripts of this debug request into the list of the page type (union over visits, newest state wins).
	 * Only for an administrator's debug request (debug_on()), only handles that pass valid_handle(), written with
	 * update_option() and only when something changed.
	 */
	public static function save_seen() {
		$type = self::page_type();
		if ( '' === $type || ! self::debug_on() || ! function_exists( 'update_option' ) || ! function_exists( 'get_option' ) ) {
			return;
		}
		$current = self::seen( $type );
		$items   = $current['items'];
		$changed = false;
		foreach ( self::$debug_rows as $row ) {
			$handle = isset( $row[3] ) ? $row[3] : '';
			if ( ! self::valid_handle( $handle ) ) {
				continue;
			}
			$new = array(
				'u' => '' !== $row[4] ? self::clean_url( $row[4] ) : ( isset( $items[ $handle ]['u'] ) ? $items[ $handle ]['u'] : '' ),
				's' => $row[1] ? 'd' : 'k',
			);
			if ( ! isset( $items[ $handle ] ) ) {
				if ( count( $items ) >= self::MAX_SEEN ) {
					continue;
				}
			} elseif ( $items[ $handle ] === $new ) {
				continue;
			}
			$items[ $handle ] = $new;
			$changed          = true;
		}
		if ( ! $changed ) {
			return;
		}
		$stored = get_option( self::SEEN_OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		$stored[ $type ] = array(
			'time'  => time(),
			'items' => $items,
		);
		update_option( self::SEEN_OPTION, $stored, false );
	}

	/**
	 * Forget the scripts remembered for some page types (the "Clear list" tick of the settings form).
	 *
	 * @param array $types Page types.
	 */
	public static function forget_seen( $types ) {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
			return;
		}
		$all = get_option( self::SEEN_OPTION, array() );
		if ( ! is_array( $all ) ) {
			return;
		}
		$before = count( $all );
		foreach ( (array) $types as $type ) {
			if ( in_array( $type, self::PAGE_TYPES, true ) ) {
				unset( $all[ $type ] );
			}
		}
		if ( count( $all ) !== $before ) {
			update_option( self::SEEN_OPTION, $all, false );
		}
	}

	/**
	 * The debug report as an HTML comment ('' when nothing was recorded or debug is off).
	 *
	 * @return string
	 */
	public static function report() {
		if ( ! self::debug_on() ) {
			return '';
		}
		$lines   = array( 'Beplus Delay JS debug (visible to administrators only)', 'Page type: ' . ( '' !== self::page_type() ? self::page_type() : 'other' ), 'Rules in force: ' . count( self::rules() ) );
		$delayed = 0;
		foreach ( self::$debug_rows as $row ) {
			$delayed += $row[1] ? 1 : 0;
			$lines[]  = ( $row[1] ? 'DELAYED ' : 'KEPT    ' ) . $row[0] . ( '' !== $row[2] ? '  <- ' . $row[2] : '' );
		}
		$lines[] = sprintf( 'Delayed: %d, kept: %d', $delayed, count( self::$debug_rows ) - $delayed );
		// How many scripts each rule source kept (the settings screen cannot know this without loading the page).
		$by_rule = array();
		foreach ( self::$debug_rows as $row ) {
			if ( ! $row[1] && '' !== $row[2] ) {
				$source             = preg_match( '/^(preset \S+|[^:(]+)/', $row[2], $m ) ? trim( $m[1] ) : $row[2];
				$by_rule[ $source ] = isset( $by_rule[ $source ] ) ? $by_rule[ $source ] + 1 : 1;
			}
		}
		arsort( $by_rule );
		foreach ( $by_rule as $source => $count ) {
			$lines[] = sprintf( 'Kept by %s: %d', $source, $count );
		}
		// A comment cannot contain "--" or end early: neutralise anything that could.
		$text = str_replace( array( '--', '>', '<' ), array( '- -', '&gt;', '&lt;' ), implode( "\n", $lines ) );
		return "\n<!--\n" . $text . "\n-->\n";
	}

	/**
	 * Truncate a string for messages and debug rows.
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum length.
	 * @return string
	 */
	private static function short( $text, $max ) {
		$text = (string) $text;
		return strlen( $text ) > $max ? substr( $text, 0, $max ) . '...' : $text;
	}
}
