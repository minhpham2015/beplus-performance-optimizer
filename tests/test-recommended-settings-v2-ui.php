<?php
/**
 * Standalone Recommended Settings v2 contract test.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/admin-source.php'; // phpcs:ignore
$root=dirname(__DIR__); $admin=bepluspb_admin_source(); $css=file_get_contents($root.'/assets/css/admin-settings.css'); $js=file_get_contents($root.'/assets/js/admin.js'); $boot=file_get_contents($root.'/beplus-performance-booster.php');
function has($n,$h,$m){if(false===strpos($h,$n)){throw new RuntimeException('FAIL: '.$m);}}
function lacks($n,$h,$m){if(false!==strpos($h,$n)){throw new RuntimeException('FAIL: '.$m);}}
has("class-bepluspb-recommendations.php",$boot,'engine loaded');
has("admin_post_bepluspb_recommendation_action",$admin,'secured endpoint registered');
has("check_admin_referer( 'bepluspb_recommendation_action'",$admin,'nonce checked');
has("current_user_can( 'manage_options' )",$admin,'capability checked');
has('bepluspb-recommendation-profile',$admin,'profile override exists');
has('Detected signals',$admin,'signals displayed'); has('Confidence',$admin,'confidence displayed');
has('Exact changes before save',$admin,'diff preview exists');
has('format_recommendation_value',$admin,'recommendation preview value formatter exists');
has("return 'Active';",$admin,'boolean one is presented as Active');
has("return 'Inactive';",$admin,'boolean zero is presented as Inactive');
has('self::format_recommendation_value( $change[\'from\'] )',$admin,'current preview uses formatted value');
has('self::format_recommendation_value( $change[\'to\'] )',$admin,'recommended preview uses formatted value');
has('plan_for( $profile',$admin,'preview and apply share one plan builder'); has('detect_builders( BEPLUSPB_Recommendations::local_signals() )',$admin,'builder overrides detected server-side on apply'); has('builder_overlays()',$admin,'builder note displayed');
has('Apply Recommended',$admin,'apply action exists'); has('Disable Recommended',$admin,'disable action exists'); has('Restore Previous Settings',$admin,'restore exists');
has('does not deactivate the plugin',$admin,'disable scope explained');
has('data-recommendation-confirm',$admin,'confirmation contract');
has('.bepluspb-recommendation-grid',$css,'responsive cards styled'); has('@media ( max-width: 782px )',$css,'responsive breakpoint');
has("querySelectorAll('[data-recommendation-confirm]')",$js,'confirmation behavior external');
lacks('dataLayer',$js,'no telemetry'); echo "PASS: Recommended Settings v2 UI contract\n";
