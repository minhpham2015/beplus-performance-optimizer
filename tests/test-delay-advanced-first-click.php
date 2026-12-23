<?php
/**
 * Delay JS (Advanced): the captured first click is replayed only after the scripts settled.
 * The behaviour itself is tested in a browser: docs/delay-js-browser-test.js, part 4.
 *
 * @package Performance_Optimizer_BePlus
 */

// phpcs:disable
$js   = file_get_contents( dirname( __DIR__ ) . '/assets/js/delay-advanced.js' );
$fail = 0;
foreach ( array(
	'the replay waits for the scripts'   => 1 === substr_count( $js, '_bepluspb.settle(()=>dispatchEvent(new CustomEvent(ve)))' ),
	'nothing else replays the click'     => 1 === substr_count( $js, 'new CustomEvent(ve)' ),
	'the wait is defined before the use' => false !== strpos( $js, 'C.settle=' ) && strpos( $js, 'C.settle=' ) < strpos( $js, '_bepluspb.settle(' ),
	'an idle page cannot hold the click' => false !== strpos( $js, 'wt(S,{timeout:50})' ),
	'the wait is limited'                => false !== strpos( $js, 'now-begin>=1000' ),
) as $what => $ok ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $what . "\n";
	$fail += $ok ? 0 : 1;
}
exit( $fail ? 1 : 0 );
