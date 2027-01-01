<?php
/**
 * Plugin Name:       Vouchsmith Coupon Codes for WooCommerce
 * Plugin URI:        https://github.com/flintglade-tools/coupon-code-format
 * Description:       Choose the prefix, length and characters of the coupon codes WooCommerce makes, including codes made in bulk with Coupon Generator for WooCommerce.
 * Version:           1.0.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC tested up to:   11.4
 * Author:            Flintglade
 * Author URI:        https://flintglade.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       vouchsmith-coupon-codes-for-woocommerce
 *
 * @package Vouchsmith_Coupon_Codes
 */

defined( 'ABSPATH' ) || exit;

const FLINTCCF_OPTION = 'flintccf_format';

/**
 * Sets of characters a code can be made from.
 *
 * @return array Key => [ label, characters ].
 */
function flintccf_charsets() {
	return array(
		'clear'   => array( __( 'Letters and numbers, without 0 O 1 I L', 'vouchsmith-coupon-codes-for-woocommerce' ), 'ABCDEFGHJKMNPQRSTUVWXYZ23456789' ),
		'all'     => array( __( 'All letters and numbers', 'vouchsmith-coupon-codes-for-woocommerce' ), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789' ),
		'letters' => array( __( 'Letters only', 'vouchsmith-coupon-codes-for-woocommerce' ), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' ),
		'numbers' => array( __( 'Numbers only', 'vouchsmith-coupon-codes-for-woocommerce' ), '0123456789' ),
	);
}

/**
 * Clean a submitted or saved format, filling in what is missing.
 *
 * The bulk generator passes each code through sanitize_title(), which changes most punctuation, so a prefix
 * or suffix may only hold letters, numbers, hyphens and underscores.
 *
 * @param mixed $input Raw values.
 * @return array
 */
function flintccf_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$affix = static function ( $key ) use ( $input ) {
		$text = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? remove_accents( (string) $input[ $key ] ) : '';
		return substr( preg_replace( '/[^A-Za-z0-9_-]/', '', $text ), 0, 40 );
	};
	$number = static function ( $key, $fallback, $min, $max ) use ( $input ) {
		$value = isset( $input[ $key ] ) && is_numeric( $input[ $key ] ) ? (int) $input[ $key ] : $fallback;
		return max( $min, min( $max, $value ) );
	};
	$charset = isset( $input['charset'] ) && is_string( $input['charset'] ) ? $input['charset'] : '';
	return array(
		'prefix'  => $affix( 'prefix' ),
		'suffix'  => $affix( 'suffix' ),
		'length'  => $number( 'length', 8, 4, 32 ),
		'group'   => $number( 'group', 0, 0, 16 ),
		'charset' => array_key_exists( $charset, flintccf_charsets() ) ? $charset : 'clear',
	);
}

/**
 * The saved format.
 *
 * @return array
 */
function flintccf_saved() {
	return flintccf_sanitize( get_option( FLINTCCF_OPTION ) );
}

/**
 * Make one code in the given format.
 *
 * @param array $format A sanitized format.
 * @return string
 */
function flintccf_code( $format ) {
	$characters = flintccf_charsets()[ $format['charset'] ][1];
	$random     = '';
	for ( $i = 0; $i < $format['length']; $i++ ) {
		$random .= $characters[ random_int( 0, strlen( $characters ) - 1 ) ];
	}
	if ( $format['group'] > 0 ) {
		$random = implode( '-', str_split( $random, $format['group'] ) );
	}
	return $format['prefix'] . $random . $format['suffix'];
}

/**
 * Whether a coupon with this code exists. post_name is indexed and post_title is not.
 *
 * @param string $code Coupon code.
 * @return bool
 */
function flintccf_exists( $code ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Must be current: codes are being added in this same request.
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_name IN ( %s, %s ) AND post_type = 'shop_coupon' LIMIT 1", $code, sanitize_title( $code ) ) );
}

/**
 * Make a code that no other coupon has. When short codes are running out, add characters.
 *
 * @param array $format A sanitized format.
 * @return string
 */
function flintccf_unique_code( $format ) {
	$tries = 0;
	do {
		if ( ++$tries % 20 === 0 ) {
			++$format['length'];
		}
		$code = flintccf_code( $format );
	} while ( flintccf_exists( $code ) );
	return $code;
}

/*
 * The "Generate coupon code" button on WooCommerce's own coupon page.
 */
add_filter(
	'woocommerce_coupon_code_generator_characters',
	static function () {
		return flintccf_charsets()[ flintccf_saved()['charset'] ][1];
	}
);
add_filter(
	'woocommerce_coupon_code_generator_character_length',
	static function () {
		return flintccf_saved()['length'];
	}
);
add_filter(
	'woocommerce_coupon_code_generator_prefix',
	static function () {
		return flintccf_saved()['prefix'];
	}
);
add_filter(
	'woocommerce_coupon_code_generator_suffix',
	static function () {
		return flintccf_saved()['suffix'];
	}
);

/*
 * Coupon Generator for WooCommerce, which makes coupons in bulk.
 */
add_filter(
	'woocommerce_coupon_generator_random_coupon_code',
	static function () {
		$format = flintccf_saved();
		if ( current_user_can( 'manage_woocommerce' ) && isset( $_POST['form_data'] ) && is_string( $_POST['form_data'] ) ) {
			// Coupon Generator serializes its nonce and the batch fields together.
			parse_str( wp_strip_all_tags( wp_unslash( $_POST['form_data'] ) ), $form );
			if ( isset( $form['generate_coupons_nonce'], $form['flintccf'] )
				&& is_string( $form['generate_coupons_nonce'] )
				&& is_array( $form['flintccf'] )
				&& wp_verify_nonce( $form['generate_coupons_nonce'], 'wccg_generate_coupons' )
			) {
				$format = flintccf_sanitize( $form['flintccf'] );
			}
		}
		return flintccf_unique_code( $format );
	}
);
add_action(
	'woocommerce_coupon_generator_coupon_options',
	static function () {
		$format = flintccf_saved();
		foreach ( flintccf_fields( $format, 'flintccf' ) as $id => $field ) {
			printf( '<p class="form-field"><label for="flintccf_%1$s">%2$s</label>', esc_attr( $id ), esc_html( $field['label'] ) );
			flintccf_print_control( $field['control'] );
			if ( isset( $field['help'] ) ) {
				printf( '<span class="description">%s</span>', esc_html( $field['help'] ) );
			}
			echo '</p>';
		}
	}
);

/**
 * The controls for a format.
 *
 * @param array  $format Current values.
 * @param string $name   Name of the form array.
 * @return array
 */
function flintccf_fields( $format, $name ) {
	$text = static function ( $key ) use ( $format, $name ) {
		return sprintf( '<input type="text" class="short" style="width:200px" maxlength="40" pattern="[A-Za-z0-9_\-]*" id="flintccf_%1$s" name="%2$s[%1$s]" value="%3$s">', esc_attr( $key ), esc_attr( $name ), esc_attr( $format[ $key ] ) );
	};
	$number = static function ( $key, $min, $max ) use ( $format, $name ) {
		return sprintf( '<input type="number" class="short" style="width:80px" min="%4$d" max="%5$d" id="flintccf_%1$s" name="%2$s[%1$s]" value="%3$d">', esc_attr( $key ), esc_attr( $name ), $format[ $key ], $min, $max );
	};
	$options = '';
	foreach ( flintccf_charsets() as $key => $charset ) {
		$options .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $format['charset'], $key, false ), esc_html( $charset[0] ) );
	}
	return array(
		'prefix'  => array(
			'label'   => __( 'Prefix', 'vouchsmith-coupon-codes-for-woocommerce' ),
			'control' => $text( 'prefix' ),
			'help'    => __( 'Letters, numbers, hyphens and underscores, such as SPRING-', 'vouchsmith-coupon-codes-for-woocommerce' ),
		),
		'length'  => array(
			'label'   => __( 'Random characters', 'vouchsmith-coupon-codes-for-woocommerce' ),
			'control' => $number( 'length', 4, 32 ),
			'help'    => __( 'Shorter codes are easier to guess. 8 or more is safer for valuable coupons.', 'vouchsmith-coupon-codes-for-woocommerce' ),
		),
		'charset' => array(
			'label'   => __( 'Made from', 'vouchsmith-coupon-codes-for-woocommerce' ),
			'control' => sprintf( '<select id="flintccf_charset" name="%s[charset]">%s</select>', esc_attr( $name ), $options ),
		),
		'group'   => array(
			'label'   => __( 'Hyphen after every', 'vouchsmith-coupon-codes-for-woocommerce' ),
			'control' => $number( 'group', 0, 16 ),
			'help'    => __( 'random characters, in codes made in bulk. 0 for no hyphens.', 'vouchsmith-coupon-codes-for-woocommerce' ),
		),
		'suffix'  => array(
			'label'   => __( 'Suffix', 'vouchsmith-coupon-codes-for-woocommerce' ),
			'control' => $text( 'suffix' ),
		),
	);
}

/**
 * Print a control made by flintccf_fields().
 *
 * @param string $html Form control.
 */
function flintccf_print_control( $html ) {
	$shared = array_fill_keys( array( 'class', 'style', 'id', 'name', 'value' ), true );
	echo wp_kses(
		$html,
		array(
			'input'  => $shared + array_fill_keys( array( 'type', 'min', 'max', 'maxlength', 'pattern' ), true ),
			'select' => $shared,
			'option' => array(
				'value'    => true,
				'selected' => true,
			),
		)
	);
}

/*
 * Settings page, next to Coupons.
 */
add_action(
	'admin_menu',
	static function () {
		global $admin_page_hooks;
		add_submenu_page(
			isset( $admin_page_hooks['woocommerce-marketing'] ) ? 'woocommerce-marketing' : 'woocommerce',
			__( 'Coupon code format', 'vouchsmith-coupon-codes-for-woocommerce' ),
			__( 'Coupon code format', 'vouchsmith-coupon-codes-for-woocommerce' ),
			'manage_woocommerce',
			'coupon-code-format',
			'flintccf_page'
		);
	},
	99
);
add_action(
	'admin_init',
	static function () {
		register_setting(
			'flintccf',
			FLINTCCF_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'flintccf_sanitize',
			)
		);
	}
);
add_filter(
	'option_page_capability_flintccf',
	static function () {
		return 'manage_woocommerce';
	}
);
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=coupon-code-format' ) ), esc_html__( 'Settings', 'vouchsmith-coupon-codes-for-woocommerce' ) ) );
		return $links;
	}
);

/**
 * Print the settings page.
 */
function flintccf_page() {
	$format = flintccf_saved();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Coupon code format', 'vouchsmith-coupon-codes-for-woocommerce' ); ?></h1>
		<?php settings_errors(); ?>
		<p>
			<?php esc_html_e( 'For the "Generate coupon code" button and Coupon Generator for WooCommerce, where you can change it for each batch.', 'vouchsmith-coupon-codes-for-woocommerce' ); ?>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'flintccf' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( flintccf_fields( $format, FLINTCCF_OPTION ) as $id => $field ) : ?>
					<tr>
						<th scope="row"><label for="flintccf_<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td>
							<?php flintccf_print_control( $field['control'] ); ?>
							<?php if ( isset( $field['help'] ) ) : ?>
								<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Example made in bulk', 'vouchsmith-coupon-codes-for-woocommerce' ); ?></th>
					<td><code><?php echo esc_html( flintccf_code( $format ) ); ?></code></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
