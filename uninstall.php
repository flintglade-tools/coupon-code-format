<?php
/**
 * Remove the saved format when the plugin is deleted.
 *
 * @package Coupon_Code_Format
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'flintccf_format' );
