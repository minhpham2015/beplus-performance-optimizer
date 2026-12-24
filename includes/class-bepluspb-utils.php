<?php
/**
 * Shared utility helpers for Beplus Performance Booster.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BEPLUSPB_Utils
 *
 * Static utility methods shared across the plugin's feature classes.
 */
class BEPLUSPB_Utils {

	/**
	 * Return $result only when a string transform of $original succeeded.
	 *
	 * The preg_replace() family returns null on PCRE failure
	 * (backtrack/JIT limits on very large pages), and a later step fed that
	 * null yields an empty string. Echoing either would send a blank page,
	 * so fall back to the untouched input instead.
	 *
	 * @param  mixed  $result   Output of a transform.
	 * @param  string $original Input given to that transform.
	 * @return string
	 */
	public static function guard_transform( $result, $original ) {
		if ( is_string( $result ) && ( '' !== $result || '' === $original ) ) {
			return $result;
		}
		return $original;
	}

	/**
	 * Run a page transform from an output-buffer callback, failing open.
	 *
	 * The page features work in the callback of their own ob_start(), so it does not matter who closes the
	 * buffer or when: WordPress 6.9+ opens one more buffer around classic themes, which used to be on top
	 * of ours at shutdown. No code in here may call ob_start(): PHP forbids it inside a callback.
	 *
	 * @param  string   $html      Buffered output.
	 * @param  int      $phase     PHP_OUTPUT_HANDLER_* flags.
	 * @param  callable $transform Gets the HTML, returns the new HTML.
	 * @return string
	 */
	public static function transform_buffer( $html, $phase, $transform ) {
		// Only the last chunk is rewritten, and nothing that is being thrown away.
		if ( '' === $html || ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) || ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) ) {
			return $html;
		}
		try {
			return self::guard_transform( $transform( $html ), $html );
		} catch ( \Throwable $e ) {
			return $html;
		}
	}

	/**
	 * Close a buffer opened at $level when it is the top one. Otherwise it is left to WordPress, which closes
	 * every buffer in the right order at shutdown priority 1.
	 *
	 * @param  int|null $level ob_get_level() before the buffer was opened.
	 * @return void
	 */
	public static function close_buffer( $level ) {
		if ( null !== $level && ob_get_level() === $level + 1 ) {
			ob_end_flush();
		}
	}

	// -------------------------------------------------------------------------
	// JavaScript comment stripping
	// -------------------------------------------------------------------------

	/**
	 * Whether a "/" after the code in $out starts a regular expression (true) or is a division (false).
	 *
	 * Decided from the last significant token: an operator or opening punctuation (or one of the
	 * keywords below) allows a regex; an identifier, number, ")" or "]" or a string means division.
	 * Doubtful cases (`++ /`, `) /`) count as division: a wrong "regex" would copy code verbatim and
	 * could leave a comment behind, while a missed regex is what broke Contact Form 7.
	 *
	 * @param  string $out JavaScript emitted so far (comments already removed).
	 * @return bool
	 */
	private static function regex_allowed( $out ) {
		$tail = rtrim( substr( $out, -40 ) );
		if ( '' === $tail ) {
			return true;
		}
		$p = $tail[ strlen( $tail ) - 1 ];
		if ( ( '+' === $p || '-' === $p ) && strlen( $tail ) > 1 && $tail[ strlen( $tail ) - 2 ] === $p ) {
			return false; // For example: a++ / b.
		}
		if ( false !== strpos( '(,=:[!&|?{};+-*%<>~^', $p ) ) {
			return true;
		}
		if ( preg_match( '/([A-Za-z_$][\w$]*)$/', $tail, $m ) ) {
			return in_array( $m[1], array( 'return', 'typeof', 'instanceof', 'in', 'of', 'new', 'delete', 'void', 'throw', 'case', 'do', 'else', 'yield', 'await' ), true );
		}
		return false;
	}

	/**
	 * End offset (after the closing "/") of the regex literal that starts at $start, or null when
	 * none closes on the same line (then it was a division after all).
	 *
	 * @param  string $js    JavaScript source.
	 * @param  int    $start Offset of the opening "/".
	 * @param  int    $len   Source length.
	 * @return int|null
	 */
	private static function regex_literal_end( $js, $start, $len ) {
		$i        = $start + 1;
		$in_class = false;
		while ( $i < $len ) {
			$c = $js[ $i ];
			if ( "\n" === $c || "\r" === $c ) {
				return null;
			}
			if ( '\\' === $c ) {
				$i += 2;
				continue;
			}
			if ( $in_class ) {
				if ( ']' === $c ) {
					$in_class = false;
				}
			} elseif ( '[' === $c ) {
				$in_class = true;
			} elseif ( '/' === $c ) {
				return $i + 1;
			}
			++$i;
		}
		return null;
	}

	/**
	 * Strip single-line (//) and multi-line (/* … * /) comments from a
	 * JavaScript source string while correctly handling:
	 *
	 *  - String literals  (single-quote, double-quote, template literal)
	 *  - Escape sequences inside strings
	 *  - RegExp literals
	 *  - URL protocol slashes  (`http://`, `https://`, `://` patterns)
	 *  - License / copyright blocks  (preserves `/*!` … `* /` when $preserve_license is true)
	 *
	 * @param  string $js               Raw JavaScript source.
	 * @param  bool   $preserve_license Whether to keep /*! … * / license blocks. Default true.
	 * @return string JavaScript with comments removed.
	 */
	public static function strip_js_comments( $js, $preserve_license = true ) {
		$out = '';
		$len = strlen( $js );
		$i   = 0;

		while ( $i < $len ) {
			$c = $js[ $i ];

			// ----------------------------------------------------------------
			// String literals — single quote
			// ----------------------------------------------------------------
			if ( "'" === $c ) {
				$out .= $c;
				++$i;
				while ( $i < $len ) {
					$c    = $js[ $i++ ];
					$out .= $c;
					if ( '\\' === $c && $i < $len ) {
						$out .= $js[ $i++ ];
						continue;
					}
					if ( "'" === $c ) {
						break;
					}
				}
				continue;
			}

			// ----------------------------------------------------------------
			// String literals — double quote
			// ----------------------------------------------------------------
			if ( '"' === $c ) {
				$out .= $c;
				++$i;
				while ( $i < $len ) {
					$c    = $js[ $i++ ];
					$out .= $c;
					if ( '\\' === $c && $i < $len ) {
						$out .= $js[ $i++ ];
						continue;
					}
					if ( '"' === $c ) {
						break;
					}
				}
				continue;
			}

			// ----------------------------------------------------------------
			// Template literals (backtick)
			// ----------------------------------------------------------------
			if ( '`' === $c ) {
				$out .= $c;
				++$i;
				while ( $i < $len ) {
					$c    = $js[ $i++ ];
					$out .= $c;
					if ( '\\' === $c && $i < $len ) {
						$out .= $js[ $i++ ];
						continue;
					}
					if ( '`' === $c ) {
						break;
					}
				}
				continue;
			}

			// ----------------------------------------------------------------
			// Potential comment or regex
			// ----------------------------------------------------------------
			if ( '/' === $c && ( $i + 1 ) < $len ) {
				$next = $js[ $i + 1 ];

				// Regular-expression literal, e.g. s.replace(/^\//, ""): copied verbatim, because the
				// "//" or "/*" inside it (`\//`, `[/*]`) is not a comment. It can never start with
				// "/" or "*" (those begin comments) and only appears where an expression may start.
				if ( '/' !== $next && '*' !== $next && self::regex_allowed( $out ) ) {
					$end = self::regex_literal_end( $js, $i, $len );
					if ( null !== $end ) {
						$out .= substr( $js, $i, $end - $i );
						$i    = $end;
						continue;
					}
				}

				// Single-line comment //.
				if ( '/' === $next ) {
					// Preserve URL protocol (e.g. http://, https://).
					if ( $i >= 1 && ':' === $js[ $i - 1 ] ) {
						$out .= $c;
						++$i;
						continue;
					}
					// Skip to end of line.
					$i += 2;
					while ( $i < $len && "\n" !== $js[ $i ] ) {
						++$i;
					}
					// Keep the newline to preserve line-count.
					if ( $i < $len ) {
						$out .= "\n";
						++$i;
					}
					continue;
				}

				// Multi-line comment /* … */.
				if ( '*' === $next ) {
					$is_license = $preserve_license
						&& ( $i + 2 ) < $len
						&& '!' === $js[ $i + 2 ];

					$i      += 2; // Skip /*.
					$comment = '';
					while ( $i < $len ) {
						if ( '*' === $js[ $i ] && ( $i + 1 ) < $len && '/' === $js[ $i + 1 ] ) {
							$i += 2; // Skip */.
							break;
						}
						$comment .= $js[ $i++ ];
					}

					if ( $is_license ) {
						$out .= '/*' . $comment . '*/'; // $comment already starts with the "!".
					} else {
						$out .= ' ';
					}
					continue;
				}
			}

			// ----------------------------------------------------------------
			// Any other character — copy verbatim.
			// ----------------------------------------------------------------
			$out .= $c;
			++$i;
		}

		return $out;
	}

	// -------------------------------------------------------------------------
	// Output-buffer context guards
	// -------------------------------------------------------------------------

	/**
	 * Whether the current request is one where full-page output buffering
	 * (URL rewriting, script delay, HTML minification, etc.) must be skipped:
	 * REST/JSON responses, the login page, page-builder editor/preview frames,
	 * and AMP endpoints.
	 *
	 * @return bool
	 */
	public static function is_buffer_excluded_request() {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return true;
		}

		// Customizer preview frame.
		if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
			return true;
		}

		// Login page.
		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return true;
		}

		// Page-builder editor / preview frames.
		$builder_params = array(
			'bricks',
			'brizy-edit-iframe',
			'builder',
			'ct_builder',
			'elementor-preview',
			'et_fb',
			'fb-edit',
			'fl_builder',
			'preview',
			'tb-preview',
			'tve',
			'uxb_iframe',
			'vc_action',
			'vc_editable',
			'vcv-action',
			'wyp_mode',
			'wyp_page_type',
			'zionbuilder-preview',
		);
		foreach ( $builder_params as $param ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET[ $param ] ) ) {
				return true;
			}
		}

		// Elementor editor / preview.
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance ) {
			$editor  = \Elementor\Plugin::$instance->editor;
			$preview = \Elementor\Plugin::$instance->preview;
			if ( ( $editor && $editor->is_edit_mode() ) || ( $preview && $preview->is_preview_mode() ) ) {
				return true;
			}
		}

		// AMP.
		if ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) {
			return true;
		}
		if ( function_exists( 'ampforwp_is_amp_endpoint' ) && ampforwp_is_amp_endpoint() ) {
			return true;
		}

		return false;
	}
}
