<?php
/**
 * Beplus Performance Booster Object Cache Drop-in.
 * WordPress Object Cache Drop-in — powered by Beplus Performance Booster.
 *
 * Loaded automatically by WordPress when placed at wp-content/object-cache.php.
 * Connects to Redis or Memcached and fulfils the WP persistent cache API.
 * Falls back silently to the default in-memory cache when the backend is
 * unavailable so the site never breaks.
 *
 * @package Beplus_Performance_Booster
 * @since   1.1.0
 */

defined( 'WPINC' ) || exit;

/** Runtime identity used by the isolated post-install probe. */
if ( ! defined( 'BEPLUSPB_DROPIN_BUILD_ID' ) ) {
	define( 'BEPLUSPB_DROPIN_BUILD_ID', 'bepluspb-2.0.0-20261230' );
}

// ---------------------------------------------------------------------------
// Load configuration written by the plugin on settings save.
// ---------------------------------------------------------------------------
//
// IMPORTANT: WordPress core loads this file via `require_once` from
// *inside* wp_start_object_cache() (wp-includes/load.php), so top-level
// variables here are local to that function's scope by default — NOT
// real PHP globals, even though wp_cache_init() below does
// `global $_bepluspb_oc_cfg;`. Without the `global` declaration up
// front, wp_cache_init() would see an uninitialized global (null),
// silently breaking the Redis/Memcached connection while everything
// else (Test Connection, Install) reports success. See CLAUDE.md
// "Known bugs" (2026-09-15) for the full trace of how this was found.
global $_bepluspb_oc_cfg;

$_bepluspb_oc_cfg = array(
	'enabled'               => false,
	'driver'                => 'redis',
	'host'                  => '127.0.0.1',
	'port'                  => 6379,
	'password'              => '',
	'db'                    => 0,
	'persistent'            => true,
	'global_groups'         => array( 'userlogins', 'useremail', 'user_meta', 'site-options' ),
	'non_persistent_groups' => array( 'users', 'site-transient', 'comment', 'counts', 'plugins' ),
);

$_bepluspb_oc_config_file = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR . '/.bepluspb_oc.php' : '';
$_bepluspb_oc_guard       = "<?php exit; ?>\n";

if ( $_bepluspb_oc_config_file && file_exists( $_bepluspb_oc_config_file ) ) {
	$_bepluspb_oc_json = file_get_contents( $_bepluspb_oc_config_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( $_bepluspb_oc_json && 0 === strpos( $_bepluspb_oc_json, $_bepluspb_oc_guard ) ) {
		$_bepluspb_oc_parsed = json_decode( substr( $_bepluspb_oc_json, strlen( $_bepluspb_oc_guard ) ), true );
		if ( is_array( $_bepluspb_oc_parsed ) ) {
			$_bepluspb_oc_cfg = array_merge( $_bepluspb_oc_cfg, $_bepluspb_oc_parsed );
		}
	}
}

// If Object Cache is disabled in config (or the config is missing/unreadable), define NOTHING and
// let WordPress core load its own default cache. This file must not require core's cache.php
// itself: PHP declares top-level functions when it COMPILES a file, so a global wp_cache_*()
// function written at the top level below would already exist when core's cache.php is
// required, and the site dies with "Cannot redeclare wp_cache_init()". That is why every global
// function below sits inside a conditional block: a conditional function is only declared when
// execution reaches it, and this `return` stops execution first.
if ( empty( $_bepluspb_oc_cfg['enabled'] ) ) {
	return;
}

// ---------------------------------------------------------------------------
// WP_Object_Cache class.
// ---------------------------------------------------------------------------

if ( ! class_exists( 'WP_Object_Cache' ) ) :

	/**
	 * Core class that implements an object cache backed by Redis or Memcached.
	 *
	 * @since 1.1.0
	 */
	class WP_Object_Cache {

		/**
		 * Backend client (Redis|Memcached|null).
		 *
		 * @var object|null
		 */
		private $client = null;

		/**
		 * Seconds to wait for the backend connection. A down or filtered host must cost one short wait,
		 * not PHP's default_socket_timeout (60 s) on every request.
		 */
		const CONNECT_TIMEOUT = 1.0;

		/**
		 * Seconds to wait for a backend reply.
		 */
		const READ_TIMEOUT = 2.0;

		/**
		 * Groups that hold PHP objects (WP_User, update transients). They cannot survive the
		 * unserialize( allowed_classes => false ) of Hard Rule #2, so they are never persisted,
		 * whatever the saved config says.
		 */
		const ALWAYS_NON_PERSISTENT = array( 'users', 'site-transient' );

		/**
		 * Empty file in wp-content. While it exists the backend may hold values older than the database (a change
		 * could not be sent to it, or this drop-in was not in use for a while), so nothing is read from it before
		 * it has been flushed. Same name in BEPLUSPB_Object_Cache and BEPLUSPB_Dropin_Workflow.
		 */
		const STALE_MARKER = '/.bepluspb_oc_stale';

		/**
		 * Memcached result codes that mean "the server was not reached" (it reports them instead of throwing):
		 * host lookup, connect, write, read, errno, timeout, marked dead, temporarily disabled.
		 */
		const MEMCACHED_UNREACHABLE = array( 2, 3, 5, 7, 26, 31, 35, 47 );

		/**
		 * Driver name: 'redis' or 'memcached'.
		 *
		 * @var string
		 */
		private $driver;

		/**
		 * Whether the backend connection is alive.
		 *
		 * @var bool
		 */
		private $connected = false;

		/**
		 * In-memory cache for the current request.
		 *
		 * @var array
		 */
		private $cache = array();

		/**
		 * Groups stored globally across blog IDs (Multisite).
		 *
		 * @var array
		 */
		private $global_groups = array();

		/**
		 * Groups that are never persisted to the backend.
		 *
		 * @var array
		 */
		private $non_persistent_groups = array();

		/**
		 * Current blog ID prefix for cache keys.
		 *
		 * @var string
		 */
		private $blog_prefix;

		/**
		 * Site-wide cache key salt (from WP_CACHE_KEY_SALT constant if defined).
		 *
		 * @var string
		 */
		private $salt;

		/**
		 * Cache hits counter.
		 *
		 * @var int
		 */
		public $cache_hits = 0;

		/**
		 * Memcached flush generation (part of every key; bumping it orphans old keys).
		 *
		 * @var string
		 */
		private $flush_gen = '0';

		/**
		 * Cache misses counter.
		 *
		 * @var int
		 */
		public $cache_misses = 0;

		/**
		 * Constructor.
		 *
		 * @param array $cfg Configuration from .bepluspb_oc.json.
		 */
		public function __construct( $cfg ) {
			global $blog_id;

			$this->driver                = isset( $cfg['driver'] ) ? $cfg['driver'] : 'redis';
			$this->blog_prefix           = is_multisite() ? (int) $blog_id . ':' : '';
			$site_root                   = realpath( ABSPATH );
			$site_root                   = false !== $site_root ? $site_root : ABSPATH;
			$this->salt                  = defined( 'WP_CACHE_KEY_SALT' ) ? WP_CACHE_KEY_SALT : 'bepluspb-' . substr( hash( 'sha256', $site_root ), 0, 20 );
			$this->global_groups         = ! empty( $cfg['global_groups'] ) ? array_values( array_diff( (array) $cfg['global_groups'], self::ALWAYS_NON_PERSISTENT ) ) : array();
			$this->non_persistent_groups = array_values( array_unique( array_merge( ! empty( $cfg['non_persistent_groups'] ) ? (array) $cfg['non_persistent_groups'] : array(), self::ALWAYS_NON_PERSISTENT ) ) );

			$this->_connect( $cfg );
			$this->_flush_if_stale();
		}

		// -------------------------------------------------------------------------
		// Values that are older than the database
		// -------------------------------------------------------------------------

		/**
		 * Remember that a change did not reach the backend. Checked every time, not once per request: another
		 * request may have flushed and removed the file in between.
		 */
		private function _mark_stale() {
			$file = WP_CONTENT_DIR . self::STALE_MARKER;
			clearstatcache( true, $file );
			if ( ! is_file( $file ) ) {
				@touch( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_touch -- runs before WP_Filesystem exists; a read-only wp-content must not print a warning.
			}
		}

		/**
		 * Start over when the backend may hold old values. Flushed before the file goes away, so that no request
		 * finds old values without it, and again after, for a change that was missed in between. When that is
		 * not possible this request works without the backend.
		 */
		private function _flush_if_stale() {
			$file = WP_CONTENT_DIR . self::STALE_MARKER;
			if ( ! $this->connected || ! is_file( $file ) ) {
				return;
			}
			$ok = $this->flush();
			if ( $ok ) {
				@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink -- another request may have removed it already.
				clearstatcache( true, $file );
				$ok = ! is_file( $file ) && $this->flush();
			}
			if ( ! $ok ) {
				$this->_mark_stale();
				$this->connected = false;
			}
		}

		/**
		 * Whether the last Memcached command did not reach the server.
		 *
		 * @return bool
		 */
		private function _memcached_unreachable() {
			return 'memcached' === $this->driver && $this->client && in_array( $this->client->getResultCode(), self::MEMCACHED_UNREACHABLE, true );
		}

		// -------------------------------------------------------------------------
		// Connection
		// -------------------------------------------------------------------------

		/**
		 * Establish connection to Redis or Memcached.
		 *
		 * @param array $cfg Configuration array.
		 */
		private function _connect( $cfg ) {
			$host       = isset( $cfg['host'] ) ? $cfg['host'] : '127.0.0.1';
			$port       = isset( $cfg['port'] ) ? (int) $cfg['port'] : 6379;
			$password   = isset( $cfg['password'] ) ? $cfg['password'] : '';
			$db         = isset( $cfg['db'] ) ? (int) $cfg['db'] : 0;
			$persistent = ! empty( $cfg['persistent'] );

			try {
				if ( 'redis' === $this->driver ) {
					if ( ! class_exists( 'Redis' ) ) {
						return;
					}
					$this->client = new Redis();
					if ( $persistent ) {
						$this->client->pconnect( $host, $port, self::CONNECT_TIMEOUT );
					} else {
						$this->client->connect( $host, $port, self::CONNECT_TIMEOUT );
					}
					// Without a read timeout a half-dead connection still blocks the request for default_socket_timeout.
					$this->client->setOption( Redis::OPT_READ_TIMEOUT, self::READ_TIMEOUT );
					if ( $password ) {
						$this->client->auth( $password );
					}
					if ( $db ) {
						$this->client->select( $db );
					}
					$this->client->ping();
					$this->connected = true;

				} elseif ( 'memcached' === $this->driver ) {
					if ( ! class_exists( 'Memcached' ) ) {
						return;
					}
					$pid          = $persistent ? 'bepluspb-' . substr( hash( 'sha256', $this->salt ), 0, 16 ) : null;
					$this->client = new Memcached( $pid );
					$this->client->setOption( Memcached::OPT_CONNECT_TIMEOUT, (int) ( self::CONNECT_TIMEOUT * 1000 ) );
					$this->client->setOption( Memcached::OPT_SEND_TIMEOUT, (int) ( self::READ_TIMEOUT * 1000000 ) );
					$this->client->setOption( Memcached::OPT_RECV_TIMEOUT, (int) ( self::READ_TIMEOUT * 1000000 ) );
					if ( empty( $this->client->getServerList() ) ) {
						$this->client->addServer( $host, $port );
					}
					$this->connected = true;
					$gen             = $this->client->get( $this->salt . ':__flush_gen' );
					$this->flush_gen = $gen ? (string) $gen : '0';
					if ( false === $gen && $this->_memcached_unreachable() ) {
						$this->connected = false; // Without the generation, writes would go to keys nobody reads.
					}
				}
			} catch ( Exception $e ) {
				$this->connected = false;
				$this->client    = null;
			}
		}

		// -------------------------------------------------------------------------
		// Key helpers
		// -------------------------------------------------------------------------

		/**
		 * Build a backend cache key.
		 *
		 * @param  string $key   Cache key.
		 * @param  string $group Cache group.
		 * @return string
		 */
		private function _key( $key, $group ) {
			$prefix = $this->_is_global( $group ) ? '' : $this->blog_prefix;
			$gen    = 'memcached' === $this->driver ? 'g' . $this->flush_gen . ':' : '';
			return $this->salt . ':' . $gen . $prefix . $group . ':' . $key;
		}

		/**
		 * Whether a group should not be persisted.
		 *
		 * @param  string $group Group name.
		 * @return bool
		 */
		private function _is_non_persistent( $group ) {
			return in_array( $group, $this->non_persistent_groups, true );
		}

		/**
		 * Whether a group is global (not blog-prefixed).
		 *
		 * @param  string $group Group name.
		 * @return bool
		 */
		private function _is_global( $group ) {
			return in_array( $group, $this->global_groups, true );
		}

		/**
		 * Whether a value is, or contains, a PHP object.
		 *
		 * Such a value cannot be read back (Hard Rule #2: allowed_classes => false turns it into an
		 * incomplete object), whatever group it is in: WP_Site, WP_Network, posts, comments, plugins' own
		 * classes. So it stays in this request's memory only, and one found in the backend is a miss.
		 *
		 * @param  mixed $data Value.
		 * @return bool
		 */
		private function _has_object( $data ) {
			if ( is_array( $data ) ) {
				foreach ( $data as $item ) {
					if ( ( is_array( $item ) || is_object( $item ) ) && $this->_has_object( $item ) ) {
						return true;
					}
				}
				return false;
			}
			return is_object( $data );
		}

		// -------------------------------------------------------------------------
		// Cache API
		// -------------------------------------------------------------------------

		/**
		 * Adds data to the cache if the key doesn't already exist.
		 *
		 * @param  string $key    Cache key.
		 * @param  mixed  $data   Data to cache.
		 * @param  string $group  Cache group.
		 * @param  int    $expire Expiry in seconds (0 = no expiry).
		 * @return bool
		 */
		public function add( $key, $data, $group = 'default', $expire = 0 ) {
			if ( $this->_memory_has( $key, $group ) ) {
				return false;
			}

			// Fills a gap with what the database holds, so nothing to mark as stale here.
			if ( ! $this->connected || $this->_is_non_persistent( $group ) || $this->_has_object( $data ) ) {
				$this->_store_in_memory( $key, $data, $group );
				return true;
			}

			// Atomic across PHP processes: only succeeds when the backend key is
			// absent, so a concurrent request's newer value is never overwritten.
			$backend_key = $this->_key( $key, $group );
			$payload     = serialize( $data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize

			try {
				if ( 'redis' === $this->driver ) {
					$options = array( 'nx' );
					if ( $expire ) {
						$options['ex'] = (int) $expire;
					}
					$added = (bool) $this->client->set( $backend_key, $payload, $options );
				} else {
					$added = (bool) $this->client->add( $backend_key, $payload, $expire );
				}
			} catch ( Exception $e ) {
				$this->_store_in_memory( $key, $data, $group );
				return true; // Backend unavailable: in-memory add succeeded, as in set().
			}

			if ( $added ) {
				$this->_store_in_memory( $key, $data, $group );
			}
			return $added;
		}

		/**
		 * Sets data in the cache.
		 *
		 * @param  string $key    Cache key.
		 * @param  mixed  $data   Data to cache.
		 * @param  string $group  Cache group.
		 * @param  int    $expire Expiry in seconds (0 = no expiry).
		 * @return bool
		 */
		public function set( $key, $data, $group = 'default', $expire = 0 ) {
			$this->_store_in_memory( $key, $data, $group );

			if ( $this->_is_non_persistent( $group ) ) {
				return true;
			}
			if ( ! $this->connected ) {
				$this->_mark_stale();
				return true;
			}

			if ( $this->_has_object( $data ) ) {
				// The backend may hold an older plain value for this key (e.g. -1, "no such site").
				$this->_delete_from_backend( $key, $group );
				return true;
			}

			$backend_key = $this->_key( $key, $group );
			$payload     = serialize( $data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize

			try {
				if ( 'redis' === $this->driver ) {
					if ( $expire ) {
						return (bool) $this->client->setEx( $backend_key, $expire, $payload );
					}
					return (bool) $this->client->set( $backend_key, $payload );
				} else {
					$stored = (bool) $this->client->set( $backend_key, $payload, $expire );
					if ( ! $stored && $this->_memcached_unreachable() ) {
						$this->_mark_stale();
					}
					return $stored;
				}
			} catch ( Exception $e ) {
				$this->_mark_stale();
				return true; // Return true — in-memory set succeeded.
			}
		}

		/**
		 * Retrieves data from the cache.
		 *
		 * @param  string $key    Cache key.
		 * @param  string $group  Cache group.
		 * @param  bool   $force  Whether to force an update of the local cache.
		 * @param  bool   &$found  Whether the key was found.
		 * @return mixed|false Data on success, false on failure.
		 */
		public function get( $key, $group = 'default', $force = false, &$found = null ) {
			if ( $this->_can_use_memory( $key, $group, $force ) ) {
				++$this->cache_hits;
				$found = true;
				return $this->_get_from_memory( $key, $group );
			}

			if ( ! $this->connected || $this->_is_non_persistent( $group ) ) {
				++$this->cache_misses;
				$found = false;
				return false;
			}

			try {
				$backend_key = $this->_key( $key, $group );
				$raw         = ( 'redis' === $this->driver )
				? $this->client->get( $backend_key )
				: $this->client->get( $backend_key );

				if ( false === $raw || null === $raw ) {
					++$this->cache_misses;
					$found = false;
					return false;
				}

				// Restrict unserialize() to scalars/arrays only (allowed_classes => false).
				// This blocks PHP Object Injection if a stored value is ever tampered with
				// (e.g. Redis reachable by another tenant, or credentials leaked) — the cost
				// is that a PHP object cannot be cached at all, see _has_object().
				$data = unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
				if ( $this->_has_object( $data ) ) { // Written by an older drop-in.
					++$this->cache_misses;
					$found = false;
					return false;
				}
				$this->_store_in_memory( $key, $data, $group );
				++$this->cache_hits;
				$found = true;
				return $data;
			} catch ( Exception $e ) {
				++$this->cache_misses;
				$found = false;
				return false;
			}
		}

		/**
		 * Deletes data from the cache.
		 *
		 * @param  string $key   Cache key.
		 * @param  string $group Cache group.
		 * @return bool
		 */
		public function delete( $key, $group = 'default' ) {
			$this->_delete_from_memory( $key, $group );

			if ( $this->_is_non_persistent( $group ) ) {
				return true;
			}
			if ( ! $this->connected ) {
				$this->_mark_stale();
				return true;
			}
			return $this->_delete_from_backend( $key, $group );
		}

		/**
		 * Whether a read is answered from the request's memory. A forced read skips it only when the backend can
		 * hold a newer copy: with no backend, a non-persistent group or an object, memory is the only copy, and
		 * reporting a miss makes core's "forced read, reload, add()" keep the old value (add() finds it in memory).
		 *
		 * @param  string $key   Cache key.
		 * @param  string $group Cache group.
		 * @param  bool   $force Whether the caller asked to bypass the local copy.
		 * @return bool
		 */
		private function _can_use_memory( $key, $group, $force ) {
			if ( ! $this->_memory_has( $key, $group ) ) {
				return false;
			}
			return ! $force || ! $this->connected || $this->_is_non_persistent( $group )
				|| $this->_has_object( $this->_get_from_memory( $key, $group ) );
		}

		/**
		 * Delete one item from the backend only.
		 *
		 * @param  string $key   Cache key.
		 * @param  string $group Cache group.
		 * @return bool
		 */
		private function _delete_from_backend( $key, $group ) {
			try {
				$backend_key = $this->_key( $key, $group );
				if ( 'redis' === $this->driver ) {
					return (bool) $this->client->del( $backend_key );
				} else {
					$deleted = (bool) $this->client->delete( $backend_key );
					if ( ! $deleted && $this->_memcached_unreachable() ) {
						$this->_mark_stale();
					}
					return $deleted;
				}
			} catch ( Exception $e ) {
				$this->_mark_stale();
				return false;
			}
		}

		/**
		 * Increments a numeric item's value.
		 *
		 * @param  string $key    Cache key.
		 * @param  int    $offset Increment amount.
		 * @param  string $group  Cache group.
		 * @return int|false
		 */
		public function incr( $key, $offset = 1, $group = 'default' ) {
			return $this->_adjust( $key, (int) $offset, $group );
		}

		/**
		 * Decrements a numeric item's value (never below zero).
		 *
		 * @param  string $key    Cache key.
		 * @param  int    $offset Decrement amount.
		 * @param  string $group  Cache group.
		 * @return int|false
		 */
		public function decr( $key, $offset = 1, $group = 'default' ) {
			return $this->_adjust( $key, 0 - (int) $offset, $group );
		}

		/**
		 * Shared incr/decr implementation.
		 *
		 * Values are stored serialized, so the backend's native INCRBY cannot be
		 * used (it rejects "i:5;" and would create a raw, unreadable key when
		 * the item is missing). Read-modify-write instead, keeping the remaining
		 * TTL on Redis, and keep the in-memory copy in sync.
		 *
		 * @param  string $key    Cache key.
		 * @param  int    $delta  Signed amount.
		 * @param  string $group  Cache group.
		 * @return int|false False when the item does not exist or is not numeric.
		 */
		private function _adjust( $key, $delta, $group ) {
			$persistent = $this->connected && ! $this->_is_non_persistent( $group );
			$value      = $persistent ? $this->get( $key, $group, true, $found ) : $this->get( $key, $group, false, $found );
			if ( ! $found || ! is_numeric( $value ) ) {
				return false;
			}

			$value  = max( 0, (int) $value + $delta );
			$expire = 0;
			if ( $persistent && 'redis' === $this->driver ) {
				try {
					$ttl    = $this->client->ttl( $this->_key( $key, $group ) );
					$expire = is_int( $ttl ) && $ttl > 0 ? $ttl : 0;
				} catch ( Exception $e ) {
					$expire = 0;
				}
			}
			$this->set( $key, $value, $group, $expire );
			return $value;
		}

		/**
		 * Retrieves several items in one backend round trip (MGET / getMulti).
		 *
		 * @param  array  $keys  Cache keys.
		 * @param  string $group Cache group.
		 * @param  bool   $force Skip the local copy and re-read from the backend.
		 * @return array key => value (false for misses).
		 */
		public function get_multiple( $keys, $group = 'default', $force = false ) {
			$values  = array();
			$missing = array();

			foreach ( $keys as $key ) {
				if ( $this->_can_use_memory( $key, $group, $force ) ) {
					++$this->cache_hits;
					$values[ $key ] = $this->_get_from_memory( $key, $group );
					continue;
				}
				$values[ $key ] = false;
				$missing[]      = $key;
			}

			if ( ! $missing ) {
				return $values;
			}

			if ( ! $this->connected || $this->_is_non_persistent( $group ) ) {
				$this->cache_misses += count( $missing );
				return $values;
			}

			try {
				$backend_keys = array();
				foreach ( $missing as $key ) {
					$backend_keys[] = $this->_key( $key, $group );
				}

				if ( 'redis' === $this->driver ) {
					$raws = $this->client->mGet( $backend_keys );
					$raws = is_array( $raws ) ? array_values( $raws ) : array();
				} else {
					$found = $this->client->getMulti( $backend_keys );
					$raws  = array();
					foreach ( $backend_keys as $i => $backend_key ) {
						$raws[ $i ] = is_array( $found ) && isset( $found[ $backend_key ] ) ? $found[ $backend_key ] : false;
					}
				}

				foreach ( $missing as $i => $key ) {
					$raw = isset( $raws[ $i ] ) ? $raws[ $i ] : false;
					if ( false === $raw || null === $raw ) {
						++$this->cache_misses;
						continue;
					}
					// Same object-injection restriction as get() — see the note there.
					$data = unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
					if ( $this->_has_object( $data ) ) {
						++$this->cache_misses;
						continue;
					}
					$this->_store_in_memory( $key, $data, $group );
					++$this->cache_hits;
					$values[ $key ] = $data;
				}
			} catch ( Exception $e ) {
				$this->cache_misses += count( $missing );
			}

			return $values;
		}

		/**
		 * Sets several items; Redis writes are pipelined into one round trip.
		 *
		 * @param  array  $data   key => value.
		 * @param  string $group  Cache group.
		 * @param  int    $expire Expiry in seconds (0 = none).
		 * @return array key => bool.
		 */
		public function set_multiple( $data, $group = 'default', $expire = 0 ) {
			if ( ! $this->connected || $this->_is_non_persistent( $group ) || 'redis' !== $this->driver ) {
				$results = array();
				foreach ( $data as $key => $value ) {
					$results[ $key ] = $this->set( $key, $value, $group, $expire );
				}
				return $results;
			}

			$results   = array();
			$in_memory = array(); // Values kept in memory only: deleting nothing is not a failure.
			try {
				$pipe = $this->client->pipeline();
				foreach ( $data as $key => $value ) {
					$this->_store_in_memory( $key, $value, $group );
					if ( $this->_has_object( $value ) ) {
						$pipe->del( $this->_key( $key, $group ) );
						$in_memory[ $key ] = true;
						continue;
					}
					$payload = serialize( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
					if ( $expire ) {
						$pipe->setEx( $this->_key( $key, $group ), $expire, $payload );
					} else {
						$pipe->set( $this->_key( $key, $group ), $payload );
					}
				}
				$replies = $pipe->exec();
				if ( ! is_array( $replies ) ) {
					$this->_mark_stale();
				}
				$i = 0;
				foreach ( $data as $key => $value ) {
					$results[ $key ] = isset( $in_memory[ $key ] ) || ! is_array( $replies ) || ! empty( $replies[ $i ] );
					++$i;
				}
			} catch ( Exception $e ) {
				$this->_mark_stale();
				$this->_leave_pipeline();
				foreach ( $data as $key => $value ) {
					$this->_store_in_memory( $key, $value, $group );
					$results[ $key ] = true; // In-memory copy succeeded, as in set().
				}
			}

			return $results;
		}

		/**
		 * Adds several items that don't already exist.
		 *
		 * @param  array  $data   key => value.
		 * @param  string $group  Cache group.
		 * @param  int    $expire Expiry in seconds (0 = none).
		 * @return array key => bool.
		 */
		public function add_multiple( $data, $group = 'default', $expire = 0 ) {
			$results = array();
			foreach ( $data as $key => $value ) {
				$results[ $key ] = $this->add( $key, $value, $group, $expire );
			}
			return $results;
		}

		/**
		 * Deletes several items; Redis deletes are pipelined into one round trip.
		 *
		 * @param  array  $keys  Cache keys.
		 * @param  string $group Cache group.
		 * @return array key => bool.
		 */
		public function delete_multiple( $keys, $group = 'default' ) {
			$results = array();

			if ( ! $this->connected || $this->_is_non_persistent( $group ) ) {
				if ( $keys && ! $this->_is_non_persistent( $group ) ) {
					$this->_mark_stale();
				}
				foreach ( $keys as $key ) {
					$this->_delete_from_memory( $key, $group );
					$results[ $key ] = true;
				}
				return $results;
			}

			try {
				if ( 'redis' === $this->driver ) {
					$pipe = $this->client->pipeline();
					foreach ( $keys as $key ) {
						$this->_delete_from_memory( $key, $group );
						$pipe->del( $this->_key( $key, $group ) );
					}
					$replies = $pipe->exec();
					if ( ! is_array( $replies ) ) {
						$this->_mark_stale();
					}
					$i = 0;
					foreach ( $keys as $key ) {
						$results[ $key ] = ! is_array( $replies ) || ! empty( $replies[ $i ] );
						++$i;
					}
				} else {
					$backend_keys = array();
					foreach ( $keys as $key ) {
						$this->_delete_from_memory( $key, $group );
						$backend_keys[ $key ] = $this->_key( $key, $group );
					}
					$replies = $this->client->deleteMulti( array_values( $backend_keys ) );
					if ( $this->_memcached_unreachable() ) {
						$this->_mark_stale();
					}
					foreach ( $backend_keys as $key => $backend_key ) {
						$results[ $key ] = is_array( $replies ) && isset( $replies[ $backend_key ] ) && true === $replies[ $backend_key ];
					}
				}
			} catch ( Exception $e ) {
				$this->_mark_stale();
				$this->_leave_pipeline();
				foreach ( $keys as $key ) {
					$results[ $key ] = false;
				}
			}

			return $results;
		}

		/**
		 * Abandon a half-built Redis pipeline so a persistent connection is not
		 * left in pipeline mode for the next request.
		 */
		private function _leave_pipeline() {
			if ( 'redis' !== $this->driver || ! $this->client ) {
				return;
			}
			try {
				$this->client->discard();
			} catch ( Exception $e ) {
				$this->connected = false; // Unrecoverable: fall back to in-memory only.
			}
		}

		/**
		 * Whether a cache API feature is available with the current backend.
		 *
		 * @param  string $feature Feature name.
		 * @return bool
		 */
		public function supports( $feature ) {
			switch ( $feature ) {
				case 'add_multiple':
				case 'set_multiple':
				case 'get_multiple':
				case 'delete_multiple':
				case 'flush_runtime':
					return true;
				case 'flush_group':
					return 'redis' === $this->driver;
				default:
					return false;
			}
		}

		/**
		 * Clears only the per-request in-memory copy; the backend is untouched.
		 *
		 * @return bool
		 */
		public function flush_runtime() {
			$this->cache = array();
			return true;
		}

		/**
		 * Flushes one group. Redis only (SCAN of this site's keys in the group);
		 * Memcached cannot enumerate keys, so it reports false.
		 *
		 * @param  string $group Cache group.
		 * @return bool
		 */
		public function flush_group( $group ) {
			unset( $this->cache[ $this->_memory_group( $group ) ] );

			if ( $this->_is_non_persistent( $group ) ) {
				return true;
			}
			if ( ! $this->connected ) {
				$this->_mark_stale();
				return true;
			}
			if ( 'redis' !== $this->driver ) {
				return false;
			}

			try {
				$pattern = preg_replace( '/([\\\\*?\\[\\]])/', '\\\\$1', $this->_key( '', $group ) ) . '*';
				$it      = null;
				do {
					$keys = $this->client->scan( $it, $pattern, 500 );
					if ( is_array( $keys ) && $keys ) {
						if ( method_exists( $this->client, 'unlink' ) ) {
							$this->client->unlink( $keys );
						} else {
							$this->client->del( $keys );
						}
					}
				} while ( $it > 0 );
				return true;
			} catch ( Exception $e ) {
				$this->_mark_stale();
				return false;
			}
		}

		/**
		 * Flushes the entire object cache.
		 *
		 * @return bool
		 */
		public function flush() {
			$this->cache = array();

			if ( ! $this->connected ) {
				$this->_mark_stale();
				return true;
			}

			// Scope the flush to THIS site's key namespace so other sites/apps sharing the
			// backend are untouched (core calls wp_cache_flush() on theme switch, imports, etc.).
			try {
				if ( 'redis' === $this->driver ) {
					$pattern = preg_replace( '/([\\\\*?\\[\\]])/', '\\\\$1', $this->salt ) . ':*';
					$it      = null;
					do {
						$keys = $this->client->scan( $it, $pattern, 500 );
						if ( is_array( $keys ) && $keys ) {
							if ( method_exists( $this->client, 'unlink' ) ) {
								$this->client->unlink( $keys );
							} else {
								$this->client->del( $keys );
							}
						}
					} while ( $it > 0 );
					return true;
				}
				$gk = $this->salt . ':__flush_gen';
				$n  = $this->client->increment( $gk );
				if ( false === $n ) {
					$n = $this->client->add( $gk, 1 ) ? 1 : $this->client->increment( $gk );
				}
				if ( false === $n ) {
					$this->_mark_stale();
					return false;
				}
				$this->flush_gen = (string) $n;
				return true;
			} catch ( Exception $e ) {
				$this->_mark_stale();
				return false;
			}
		}

		/**
		 * Replaces data in the cache only if the key already exists.
		 *
		 * @param  string $key    Cache key.
		 * @param  mixed  $data   Data to cache.
		 * @param  string $group  Cache group.
		 * @param  int    $expire Expiry in seconds.
		 * @return bool
		 */
		public function replace( $key, $data, $group = 'default', $expire = 0 ) {
			$this->get( $key, $group, false, $found );
			if ( ! $found ) { // Not "=== false": a legitimately cached false value must still be replaceable.
				return false;
			}
			return $this->set( $key, $data, $group, $expire );
		}

		/**
		 * Adds one or more groups to the list of global groups.
		 *
		 * @param string|array $groups Group name(s).
		 */
		public function add_global_groups( $groups ) {
			$this->global_groups = array_unique( array_merge( $this->global_groups, (array) $groups ) );
		}

		/**
		 * Adds one or more groups to the list of non-persistent groups.
		 *
		 * @param string|array $groups Group name(s).
		 */
		public function add_non_persistent_groups( $groups ) {
			$this->non_persistent_groups = array_unique( array_merge( $this->non_persistent_groups, (array) $groups ) );
		}

		/**
		 * Switches internal blog prefix on Multisite.
		 *
		 * @param int $blog_id New blog ID.
		 */
		public function switch_to_blog( $blog_id ) {
			$this->blog_prefix = is_multisite() ? (int) $blog_id . ':' : '';
		}

		/**
		 * Returns cache stats for display.
		 *
		 * @return array
		 */
		public function get_stats() {
			return array(
				'connected' => $this->connected,
				'driver'    => $this->driver,
				'hits'      => $this->cache_hits,
				'misses'    => $this->cache_misses,
			);
		}

		// -------------------------------------------------------------------------
		// In-memory helpers
		// -------------------------------------------------------------------------

		/**
		 * Name a group has in the local in-memory cache. Like the backend keys it depends on the site:
		 * after switch_to_blog() the options and posts of the previous site must not be found.
		 *
		 * @param string $group Group.
		 * @return string
		 */
		private function _memory_group( $group ) {
			return $this->_is_global( $group ) ? $group : $this->blog_prefix . $group;
		}

		/**
		 * Store value in local in-memory cache.
		 *
		 * @param string $key   Cache key.
		 * @param mixed  $value Value.
		 * @param string $group Group.
		 */
		private function _store_in_memory( $key, $value, $group ) {
			$group = $this->_memory_group( $group );
			if ( ! isset( $this->cache[ $group ] ) ) {
				$this->cache[ $group ] = array();
			}
			$this->cache[ $group ][ $key ] = is_object( $value ) ? clone $value : $value;
		}

		/**
		 * Whether the local in-memory cache holds $key (including false/null values).
		 *
		 * @param  string $key   Cache key.
		 * @param  string $group Group.
		 * @return bool
		 */
		private function _memory_has( $key, $group ) {
			$group = $this->_memory_group( $group );
			return isset( $this->cache[ $group ] ) && array_key_exists( $key, $this->cache[ $group ] );
		}

		/**
		 * Retrieve value from local in-memory cache.
		 *
		 * @param  string $key   Cache key.
		 * @param  string $group Group.
		 * @return mixed|false
		 */
		private function _get_from_memory( $key, $group ) {
			if ( $this->_memory_has( $key, $group ) ) {
				$val = $this->cache[ $this->_memory_group( $group ) ][ $key ];
				return is_object( $val ) ? clone $val : $val;
			}
			return false;
		}

		/**
		 * Delete value from local in-memory cache.
		 *
		 * @param string $key   Cache key.
		 * @param string $group Group.
		 */
		private function _delete_from_memory( $key, $group ) {
			unset( $this->cache[ $this->_memory_group( $group ) ][ $key ] );
		}
	}

endif; // class_exists( 'WP_Object_Cache' ). phpcs:ignore Squiz.PHP.CommentedOutCode.Found -- referencing the guard condition by name, not commented-out code.

// ---------------------------------------------------------------------------
// Global WP cache functions (required API surface).
// ---------------------------------------------------------------------------

if ( ! function_exists( 'wp_cache_init' ) ) {
	global $wp_object_cache, $_bepluspb_oc_cfg;

	/**
	 * Initialise the object cache.
	 */
	function wp_cache_init() {
		global $wp_object_cache, $_bepluspb_oc_cfg;
		// This file calls wp_cache_init() itself when it loads, and core calls it again right after:
		// reuse the instance instead of opening (and authenticating) a second backend connection.
		if ( $wp_object_cache instanceof WP_Object_Cache ) {
			return;
		}
		$wp_object_cache = new WP_Object_Cache( $_bepluspb_oc_cfg );
	}

	/**
	 * Add data to the cache if it doesn't already exist.
	 *
	 * @param int|string $key    Cache key.
	 * @param mixed      $data   Cache data.
	 * @param string     $group  Cache group. Default 'default'.
	 * @param int        $expire Expire time in seconds. Default 0.
	 * @return bool
	 */
	function wp_cache_add( $key, $data, $group = '', $expire = 0 ) {
		global $wp_object_cache;
		return $wp_object_cache->add( $key, $data, $group ? $group : 'default', (int) $expire );
	}

	/**
	 * Replace a value in the cache.
	 *
	 * @param int|string $key    Cache key.
	 * @param mixed      $data   Cache data.
	 * @param string     $group  Cache group.
	 * @param int        $expire Expire time in seconds.
	 * @return bool
	 */
	function wp_cache_replace( $key, $data, $group = '', $expire = 0 ) {
		global $wp_object_cache;
		return $wp_object_cache->replace( $key, $data, $group ? $group : 'default', (int) $expire );
	}

	/**
	 * Save data to the cache.
	 *
	 * @param int|string $key    Cache key.
	 * @param mixed      $data   Cache data.
	 * @param string     $group  Cache group. Default 'default'.
	 * @param int        $expire Expire time in seconds. Default 0.
	 * @return bool
	 */
	function wp_cache_set( $key, $data, $group = '', $expire = 0 ) {
		global $wp_object_cache;
		return $wp_object_cache->set( $key, $data, $group ? $group : 'default', (int) $expire );
	}

	/**
	 * Retrieve the cache contents from the cache by key and group.
	 *
	 * @param int|string $key   Cache key.
	 * @param string     $group Cache group. Default 'default'.
	 * @param bool       $force Optional. Whether to force an update of the local cache. Default false.
	 * @param bool       &$found Optional. Whether the key was found in the cache. Default null.
	 * @return mixed|false
	 */
	function wp_cache_get( $key, $group = '', $force = false, &$found = null ) {
		global $wp_object_cache;
		return $wp_object_cache->get( $key, $group ? $group : 'default', $force, $found );
	}

	/**
	 * Remove the cache contents matching key and group.
	 *
	 * @param int|string $key   Cache key.
	 * @param string     $group Cache group. Default 'default'.
	 * @param int        $deprecated Deprecated. Not used.
	 * @return bool
	 */
	function wp_cache_delete( $key, $group = '', $deprecated = 0 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- required by the wp_cache_delete() core API signature.
		global $wp_object_cache;
		return $wp_object_cache->delete( $key, $group ? $group : 'default' );
	}

	/**
	 * Increment numeric cache item's value.
	 *
	 * @param int|string $key    Cache key.
	 * @param int        $offset The amount by which to increment the item's value.
	 * @param string     $group  Cache group. Default 'default'.
	 * @return int|false
	 */
	function wp_cache_incr( $key, $offset = 1, $group = '' ) {
		global $wp_object_cache;
		return $wp_object_cache->incr( $key, $offset, $group ? $group : 'default' );
	}

	/**
	 * Decrement numeric cache item's value.
	 *
	 * @param int|string $key    Cache key.
	 * @param int        $offset The amount by which to decrement the item's value.
	 * @param string     $group  Cache group.
	 * @return int|false
	 */
	function wp_cache_decr( $key, $offset = 1, $group = '' ) {
		global $wp_object_cache;
		return $wp_object_cache->decr( $key, $offset, $group ? $group : 'default' );
	}

	/**
	 * Remove all cache items.
	 *
	 * @return bool
	 */
	function wp_cache_flush() {
		global $wp_object_cache;
		return $wp_object_cache->flush();
	}

	/**
	 * Retrieve several cache items at once.
	 *
	 * @param array  $keys  Cache keys.
	 * @param string $group Cache group.
	 * @param bool   $force Whether to bypass the local copy.
	 * @return array
	 */
	function wp_cache_get_multiple( $keys, $group = '', $force = false ) {
		global $wp_object_cache;
		return $wp_object_cache->get_multiple( $keys, $group ? $group : 'default', $force );
	}

	/**
	 * Save several cache items at once.
	 *
	 * @param array  $data   key => value.
	 * @param string $group  Cache group.
	 * @param int    $expire Expire time in seconds.
	 * @return array
	 */
	function wp_cache_set_multiple( $data, $group = '', $expire = 0 ) {
		global $wp_object_cache;
		return $wp_object_cache->set_multiple( $data, $group ? $group : 'default', (int) $expire );
	}

	/**
	 * Add several cache items at once.
	 *
	 * @param array  $data   key => value.
	 * @param string $group  Cache group.
	 * @param int    $expire Expire time in seconds.
	 * @return array
	 */
	function wp_cache_add_multiple( $data, $group = '', $expire = 0 ) {
		global $wp_object_cache;
		return $wp_object_cache->add_multiple( $data, $group ? $group : 'default', (int) $expire );
	}

	/**
	 * Delete several cache items at once.
	 *
	 * @param array  $keys  Cache keys.
	 * @param string $group Cache group.
	 * @return array
	 */
	function wp_cache_delete_multiple( $keys, $group = '' ) {
		global $wp_object_cache;
		return $wp_object_cache->delete_multiple( $keys, $group ? $group : 'default' );
	}

	/**
	 * Clear the per-request in-memory cache only.
	 *
	 * @return bool
	 */
	function wp_cache_flush_runtime() {
		global $wp_object_cache;
		return $wp_object_cache->flush_runtime();
	}

	/**
	 * Remove all items in one cache group.
	 *
	 * @param string $group Cache group.
	 * @return bool
	 */
	function wp_cache_flush_group( $group ) {
		global $wp_object_cache;
		return $wp_object_cache->flush_group( $group );
	}

	/**
	 * Whether this cache implementation supports a feature.
	 *
	 * @param string $feature Feature name.
	 * @return bool
	 */
	function wp_cache_supports( $feature ) {
		global $wp_object_cache;
		return $wp_object_cache->supports( $feature );
	}

	/**
	 * Closes the cache.
	 *
	 * @return bool
	 */
	function wp_cache_close() {
		return true;
	}

	/**
	 * Add a group or set of groups to the list of global groups.
	 *
	 * @param string|array $groups Group name(s).
	 */
	function wp_cache_add_global_groups( $groups ) {
		global $wp_object_cache;
		$wp_object_cache->add_global_groups( $groups );
	}

	/**
	 * Add a group or set of groups to the list of non-persistent groups.
	 *
	 * @param string|array $groups Group name(s).
	 */
	function wp_cache_add_non_persistent_groups( $groups ) {
		global $wp_object_cache;
		$wp_object_cache->add_non_persistent_groups( $groups );
	}

	/**
	 * Switch the internal blog ID. Used in Multisite.
	 *
	 * @param int $blog_id Blog ID.
	 */
	function wp_cache_switch_to_blog( $blog_id ) {
		global $wp_object_cache;
		$wp_object_cache->switch_to_blog( $blog_id );
	}

	// Initialise immediately.
	wp_cache_init();
}
