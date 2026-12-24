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
lacks('bepluspb-recommendation-profile',$admin,'no plan to choose');
has('What was found',$admin,'signals displayed'); has('Confidence',$admin,'confidence displayed');
has('What would change',$admin,'diff preview exists');
has('format_recommendation_value',$admin,'recommendation preview value formatter exists');
has("return 'Active';",$admin,'boolean one is presented as Active');
has("return 'Inactive';",$admin,'boolean zero is presented as Inactive');
has('self::format_recommendation_value( $change[\'from\'] )',$admin,'current preview uses formatted value');
has('self::format_recommendation_value( $change[\'to\'] )',$admin,'recommended preview uses formatted value');
has('infer_profile( BEPLUSPB_Recommendations::local_signals() )',$admin,'plan and builder overrides detected server-side'); has('builder_overlays()',$admin,'builder note displayed');
has('Apply recommended',$admin,'apply action exists'); has('Turn recommended features off',$admin,'disable action exists'); has('Restore previous settings',$admin,'restore exists');
has('does not deactivate the plugin',$admin,'disable scope explained');
has('data-recommendation-confirm',$admin,'confirmation contract');
has('.bepluspb-recommendation-summary',$css,'responsive cards styled'); has('@media ( max-width: 782px )',$css,'responsive breakpoint');
has("querySelectorAll('[data-recommendation-confirm]')",$js,'confirmation behavior external');
has("if ( apply_filters( 'bepluspb_show_recommendations', true ) )",$admin,'an add-on that chooses the settings can hide the section');
lacks('dataLayer',$js,'no telemetry'); echo "PASS: Recommended Settings v2 UI contract\n";
