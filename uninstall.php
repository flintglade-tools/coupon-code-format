<?php
/**
 * Remove the saved format when the plugin is deleted.
 *
 * @package Vouchsmith_Coupon_Codes
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'flintccf_format' );
