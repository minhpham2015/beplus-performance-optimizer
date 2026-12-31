<?php
/**
 * Overview: optimization score and check list.
 *
 * Part of BEPLUSPB_Admin, split out of class-bepluspb-admin.php.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait BEPLUSPB_Admin_Health {

	/**
	 * Collect what BEPLUSPB_Health::evaluate() needs.
	 *
	 * @param array $opts      Current option values.
	 * @param array $pc_status Result of BEPLUSPB_Page_Cache::get_status().
	 * @param array $detected  Result of BEPLUSPB_Recommendations::infer_profile().
	 * @return array Result of evaluate() plus 'live' and 'due'.
	 */
	private static function health_report( $opts, $pc_status, $detected ) {
		$live   = BEPLUSPB_Health::last( $opts );
		$files  = BEPLUSPB_Health::last_files( $opts );
		$text   = BEPLUSPB_Health::judge_files( $files )['rows']['text']['state'];
		$report = BEPLUSPB_Health::evaluate(
			$opts,
			$detected['plan'],
			array(
				'pages_on'    => ! empty( $pc_status['enabled'] ),
				'pages_error' => ! empty( $pc_status['errors'] ),
				'writable'    => ! empty( BEPLUSPB_Minify::get_cache_stats()['writable'] ),
				'nginx'       => self::server_is_nginx(),
				'kept'        => $files && 'unknown' !== $text && ( ! $live || $files['time'] >= $live['time'] ) ? 'on' === $text : null,
			),
			$live
		);

		$report['live'] = $live;
		$report['due']  = BEPLUSPB_Health::is_due( $opts, $live );
		return $report;
	}

	/**
	 * The score: ring, verdict and result of the last check.
	 *
	 * @param array $report Result of health_report().
	 */
	private static function render_health_score( $report ) {
		$titles = array(
			'off'     => __( 'Optimizations are off', 'beplus-performance-booster' ),
			'testing' => __( 'Safe testing is on', 'beplus-performance-booster' ),
			'broken'  => __( 'Something does not work', 'beplus-performance-booster' ),
			'good'    => __( 'Your site is well optimized', 'beplus-performance-booster' ),
			'fair'    => __( 'Good, with room to improve', 'beplus-performance-booster' ),
			'low'     => __( 'There is more speed to gain', 'beplus-performance-booster' ),
		);
		$round  = 327; // Length of the ring: 2 * pi * 52.
		?>
		<div class="bepluspb-score is-<?php echo esc_attr( $report['status'] ); ?>">
			<svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">
				<circle class="bepluspb-score-track" cx="60" cy="60" r="52"/>
				<?php if ( $report['percent'] > 0 ) : ?>
				<circle class="bepluspb-score-bar" cx="60" cy="60" r="52" transform="rotate(-90 60 60)" stroke-dasharray="<?php echo (int) round( $round * $report['percent'] / 100 ); ?> <?php echo (int) $round; ?>"/>
				<?php endif; ?>
			</svg>
			<strong><?php echo (int) $report['percent']; ?><small>%</small></strong>
		</div>
		<div class="bepluspb-score-text">
			<h2 id="bepluspb-hero-title"><?php echo esc_html( $titles[ $report['status'] ] ); ?></h2>
			<p>
				<?php
				if ( 'testing' === $report['status'] ) {
					esc_html_e( 'Visitors get the original pages until you switch it off in the header.', 'beplus-performance-booster' );
				} elseif ( 'broken' === $report['status'] ) {
					esc_html_e( 'Visitors may see a broken page now. The settings alone would give the score above.', 'beplus-performance-booster' );
				} elseif ( 'off' === $report['status'] ) {
					esc_html_e( 'Visitors get the original site: no page cache, no smaller files, no lazy load.', 'beplus-performance-booster' );
				} elseif ( $report['done'] === $report['total'] ) {
					/* translators: %d: number of optimizations. */
					echo esc_html( sprintf( __( 'All %d optimizations that fit this site are on and working.', 'beplus-performance-booster' ), $report['total'] ) );
				} else {
					echo esc_html(
						sprintf(
							/* translators: 1: number of optimizations that work, 2: number of optimizations that fit the site. */
							__( '%1$d of the %2$d optimizations that fit this site are on and working.', 'beplus-performance-booster' ),
							$report['done'],
							$report['total']
						)
					);
				}
				?>
			</p>
			<?php if ( 'off' === $report['status'] ) : ?>
			<p class="bepluspb-check-row"><button type="button" class="button button-primary" id="bepluspb-turn-on"><?php esc_html_e( 'Turn on', 'beplus-performance-booster' ); ?></button></p>
			<?php elseif ( 'testing' !== $report['status'] ) : ?>
			<p class="bepluspb-check-line" role="status"><?php echo esc_html( self::health_check_text( $report['live'] ) ); ?></p>
			<p class="bepluspb-check-row"><button type="button" class="button" id="bepluspb-health-check"><?php $report['live'] ? esc_html_e( 'Check again', 'beplus-performance-booster' ) : esc_html_e( 'Check the site', 'beplus-performance-booster' ); ?></button></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The last check in one or two sentences.
	 *
	 * @param array|null $live Result of BEPLUSPB_Health::last().
	 * @return string
	 */
	private static function health_check_text( $live ) {
		if ( ! $live ) {
			return __( 'Not checked with the current settings yet.', 'beplus-performance-booster' );
		}
		if ( $live['code'] >= 500 ) {
			/* translators: %d: HTTP status code. */
			$text = sprintf( __( 'The home page answers visitors with error %d.', 'beplus-performance-booster' ), $live['code'] );
		} elseif ( 200 !== $live['code'] ) {
			$text = __( 'The server could not open its own home page as a visitor, so the score is based on the settings only.', 'beplus-performance-booster' );
		} elseif ( $live['broken'] ) {
			/* translators: %s: file names. */
			$text = sprintf( __( 'The home page asks for files that are missing: %s. Use "Clear all cache", then check again.', 'beplus-performance-booster' ), implode( ', ', $live['broken'] ) );
		} else {
			/* translators: %s: time in milliseconds. */
			$text = sprintf( $live['hit'] ? __( 'The home page opens for visitors from the page cache, in %s ms.', 'beplus-performance-booster' ) : __( 'The home page opens for visitors, in %s ms.', 'beplus-performance-booster' ), number_format_i18n( $live['ms'] ) );
		}
		/* translators: %s: time span, e.g. "5 minutes". */
		return $text . ' ' . sprintf( __( 'Checked %s ago.', 'beplus-performance-booster' ), human_time_diff( $live['time'] ) );
	}

	/**
	 * The check list: what is left first, then what works.
	 *
	 * @param array $report Result of health_report().
	 */
	private static function render_health_list( $report ) {
		$left = array();
		$done = array();
		foreach ( $report['items'] as $item ) {
			if ( 'ok' === $item['state'] ) {
				$done[] = $item;
			} else {
				$left[] = $item;
			}
		}
		$running = 'off' !== $report['status'];
		?>
		<?php if ( $left ) : ?>
		<h3><?php esc_html_e( 'What you can improve', 'beplus-performance-booster' ); ?></h3>
		<ul class="bepluspb-todo">
			<?php foreach ( $left as $item ) : ?>
			<li class="is-<?php echo esc_attr( $item['state'] ); ?>">
				<?php self::render_icon( 'off' === $item['state'] ? 'plus' : 'alert' ); ?>
				<span class="bepluspb-todo-text"><strong><?php echo esc_html( $item['label'] ); ?></strong><span><?php echo esc_html( $item['text'] ); ?></span></span>
				<?php if ( $item['missing'] > 0 ) : ?>
				<span class="bepluspb-todo-gain">+<?php echo (int) $item['missing']; ?>%</span>
				<?php endif; ?>
				<a class="button bepluspb-rec-link" href="#bepluspb-tab-<?php echo esc_attr( $item['tab'] ); ?>"><?php esc_html_e( 'Open', 'beplus-performance-booster' ); ?><span class="screen-reader-text"> <?php echo esc_html( $item['label'] ); ?></span></a>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<?php if ( $done ) : ?>
			<?php
			// What is left to do comes first; the rest is one line then.
			$title = $running ? __( 'What works', 'beplus-performance-booster' ) : __( 'Set up, but switched off now', 'beplus-performance-booster' );
			if ( $left ) :
				?>
		<details class="bepluspb-works"><summary><?php echo esc_html( $title . ' (' . count( $done ) . ')' ); ?></summary>
			<?php else : ?>
		<h3><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
		<ul class="bepluspb-done<?php echo $running ? '' : ' is-idle'; ?>">
			<?php foreach ( $done as $item ) : ?>
			<li><a class="bepluspb-rec-link" href="#bepluspb-tab-<?php echo esc_attr( $item['tab'] ); ?>">
				<?php self::render_icon( 'check' ); ?>
				<span><strong><?php echo esc_html( $item['label'] ); ?></strong><span><?php echo esc_html( $item['text'] ); ?></span></span>
			</a></li>
			<?php endforeach; ?>
		</ul>
			<?php if ( $left ) : ?>
		</details>
			<?php endif; ?>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'The score is about the optimizations that fit this site. It is not a PageSpeed score.', 'beplus-performance-booster' ); ?></p>
		<?php
	}

	/**
	 * Handle wp_ajax_bepluspb_health: the score as HTML, after a new check when asked for one.
	 *
	 * Changes no setting. The address that is checked is always the home page of this site.
	 */
	public static function handle_ajax_health() {
		check_ajax_referer( 'bepluspb_health', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$opts = bepluspb_get_options();
		if ( ! empty( $_POST['check'] ) && ! empty( $opts['cache_enabled'] ) ) {
			BEPLUSPB_Health::check( $opts );
		}
		$detected = BEPLUSPB_Recommendations::infer_profile( BEPLUSPB_Recommendations::local_signals() );
		$report   = self::health_report( $opts, BEPLUSPB_Page_Cache::get_status( false ), $detected );

		ob_start();
		self::render_health_score( $report );
		$score = ob_get_clean();
		ob_start();
		self::render_health_list( $report );
		wp_send_json_success(
			array(
				'score' => $score,
				'list'  => ob_get_clean(),
				'due'   => $report['due'],
				'bar'   => self::admin_bar_state( $opts ),
			)
		);
	}
}
