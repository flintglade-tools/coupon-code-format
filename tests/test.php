<?php
/**
 * Makes coupons through WooCommerce and Coupon Generator for WooCommerce, and checks the codes.
 *
 * Run inside WordPress with the three plugins active. Prints one line per check and "FAILED" if any is wrong.
 */
require '/wordpress/wp-load.php';
defined( 'FLINTCCF_TEST_SITE' ) && FLINTCCF_TEST_SITE || exit;
$failed = 0;
function check( $what, $ok, $detail = '' ) {
	global $failed;
	$failed += $ok ? 0 : 1;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . ( $ok ? '' : ' ' . wp_json_encode( $detail ) ) . "\n";
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
$dir = WP_PLUGIN_DIR . '/coupon-generator-for-woocommerce/includes/admin/';
if ( ! function_exists( 'wccg_generate_coupons' ) ) {
	require_once $dir . 'wccg-core-functions.php';
}
wp_set_current_user( 1 );

function batch( $count, $fields, $slashed = true ) {
	global $wpdb;
	$last               = (int) $wpdb->get_var( "SELECT MAX(ID) FROM $wpdb->posts" );
	$_POST['form_data'] = http_build_query( array( 'number_of_coupons' => $count, 'generate_coupons_nonce' => wp_create_nonce( 'wccg_generate_coupons' ) ) + ( null === $fields ? array() : array( 'flintccf' => $fields ) ) );
	wccg_generate_coupons( $count, array( 'number_of_coupons' => $count, 'excerpt' => '', 'coupon_amount' => '5', 'expiry_date' => '', 'minimum_amount' => '', 'maximum_amount' => '', 'customer_email' => '' ) );
	return $wpdb->get_col( $wpdb->prepare( "SELECT post_title FROM $wpdb->posts WHERE post_type='shop_coupon' AND ID > %d", $last ) );
}
function all_match( $codes, $pattern ) {
	return array_filter( $codes, static fn( $c ) => ! preg_match( $pattern, $c ) );
}

$codes = batch( 50, array( 'prefix' => 'SPRING-', 'length' => 6, 'charset' => 'clear', 'group' => 0, 'suffix' => '' ) );
check( 'prefix and length', 50 === count( $codes ) && ! all_match( $codes, '/^spring-[a-hjkmnp-z2-9]{6}$/' ), array_slice( $codes, 0, 3 ) );

$codes = batch( 20, array( 'prefix' => '', 'length' => 9, 'charset' => 'numbers', 'group' => 3, 'suffix' => '_X' ) );
check( 'groups, numbers and suffix', ! all_match( $codes, '/^\d{3}-\d{3}-\d{3}_x$/' ), array_slice( $codes, 0, 3 ) );

$codes = batch( 3, array( 'prefix' => "é V1.5'; <b>", 'length' => 999, 'charset' => 'nonsense', 'group' => -4 ) );
check( 'odd input is cleaned', ! all_match( $codes, '/^ev15b[a-hjkmnp-z2-9]{32}$/' ), $codes );

update_option( FLINTCCF_OPTION, array( 'prefix' => 'VIP', 'length' => '10', 'charset' => 'letters', 'group' => '5', 'suffix' => '' ) );
$codes = batch( 5, null );
check( 'saved format is used when the batch has none', ! all_match( $codes, '/^vip[a-z]{5}-[a-z]{5}$/' ), $codes );

// A custom format applies only to the manager's verified batch.
$hook     = 'woocommerce_coupon_generator_random_coupon_code';
$override = array( 'flintccf' => array( 'prefix' => 'BATCH-' ) );
foreach ( array( 'missing' => null, 'wrong action' => wp_create_nonce( 'other' ), 'malformed' => array( 'x' ) ) as $case => $nonce ) {
	$_POST['form_data'] = http_build_query( $override + array( 'generate_coupons_nonce' => $nonce ) );
	check( "$case nonce uses the saved format", 0 === strpos( apply_filters( $hook, '' ), 'VIP' ) );
}
$_POST['form_data'] = array();
check( 'non-string form uses the saved format', 0 === strpos( apply_filters( $hook, '' ), 'VIP' ) );
$user_id = wp_insert_user( array( 'user_login' => 'batch-reader', 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
wp_set_current_user( $user_id );
$_POST['form_data'] = http_build_query( $override + array( 'generate_coupons_nonce' => wp_create_nonce( 'wccg_generate_coupons' ) ) );
check( 'subscriber with valid nonce cannot override', 0 === strpos( apply_filters( $hook, '' ), 'VIP' ) );
$manager_id = wp_insert_user( array( 'user_login' => 'batch-manager', 'user_pass' => wp_generate_password(), 'role' => 'shop_manager' ) );
wp_set_current_user( $manager_id );
check( 'another user’s nonce cannot override', 0 === strpos( apply_filters( $hook, '' ), 'VIP' ) );
$_POST['form_data'] = http_build_query( $override + array( 'generate_coupons_nonce' => wp_create_nonce( 'wccg_generate_coupons' ) ) );
check( 'shop manager can set the batch format', 0 === strpos( apply_filters( $hook, '' ), 'BATCH-' ) );
wp_set_current_user( 1 );
unset( $_POST['form_data'] );
check( 'no form uses the saved format', 0 === strpos( apply_filters( $hook, '' ), 'VIP' ) );

$start = microtime( true );
$codes = array();
for ( $i = 0; $i < 21; $i++ ) {
	$codes = array_merge( $codes, batch( 500, array( 'prefix' => '', 'length' => 4, 'charset' => 'numbers', 'group' => 0, 'suffix' => '' ) ) );
}
check( '10,500 four-digit codes are all different', 10500 === count( $codes ) && 10500 === count( array_unique( $codes ) ), count( array_unique( $codes ) ) );
printf( "     (%.1f s, longest code %d digits)\n", microtime( true ) - $start, max( array_map( 'strlen', $codes ) ) );

$coupon = new WC_Coupon( strtoupper( $codes[0] ) );
check( 'WooCommerce finds the coupon', $coupon->get_id() > 0 && '5' === $coupon->get_amount(), $coupon->get_amount() );

check( 'the button on the coupon page', 'VIP' === apply_filters( 'woocommerce_coupon_code_generator_prefix', '' ) && 10 === apply_filters( 'woocommerce_coupon_code_generator_character_length', 8 ) && 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' === apply_filters( 'woocommerce_coupon_code_generator_characters', '' ) );

ob_start();
do_action( 'woocommerce_coupon_generator_coupon_options' );
$html = ob_get_clean();
check( 'fields on the generator page', 5 === substr_count( $html, 'name="flintccf[' ) && false !== strpos( $html, 'value="VIP"' ) && preg_match( '~<option (?=[^>]*selected)[^>]*value="letters"~', $html ), $html );
ob_start();
flintccf_page();
$html = ob_get_clean();
check( 'settings page', 5 === substr_count( $html, 'name="flintccf_format[' ) && preg_match( '~<code>VIP[A-Z]{5}-[A-Z]{5}</code>~', $html ), $html );

echo $failed ? "FAILED $failed\n" : "all passed\n";
