<?php
/**
 * WooCommerce checkout checks.
 *
 * @package WooCommerce_Checkout_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Read-only diagnostic queries (COUNT/SIZE) on core tables; results are not cacheable and values are fixed strings.
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

/**
 * Whether WooCommerce is active and loaded.
 *
 * @return bool
 */
function dpca_wc_ready() {
	return class_exists( 'WooCommerce' ) && function_exists( 'WC' ) && function_exists( 'wc_get_page_id' );
}

/**
 * Checks list.
 *
 * @return array
 */
function dpca_checks() {
	if ( ! dpca_wc_ready() ) {
		return array(
			array(
				__( 'WooCommerce', 'speedwright-checkout-auditor-for-woocommerce' ),
				'missing',
				__( 'WooCommerce is not active', 'speedwright-checkout-auditor-for-woocommerce' ),
				'dpca_check_missing',
			),
		);
	}
	$s_pay   = __( 'Payments and checkout flow', 'speedwright-checkout-auditor-for-woocommerce' );
	$s_form  = __( 'Checkout form', 'speedwright-checkout-auditor-for-woocommerce' );
	$s_ship  = __( 'Shipping, tax and stock', 'speedwright-checkout-auditor-for-woocommerce' );
	$s_trust = __( 'Trust and legal', 'speedwright-checkout-auditor-for-woocommerce' );
	$s_data  = __( 'Orders and products', 'speedwright-checkout-auditor-for-woocommerce' );
	return array(
		array( $s_pay, 'pages', __( 'Cart and checkout pages', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_pages' ),
		array( $s_pay, 'gateways', __( 'Payment methods', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_gateways' ),
		array( $s_pay, 'testmode', __( 'Test or sandbox mode', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_testmode' ),
		array( $s_pay, 'guest', __( 'Guest checkout', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_guest' ),
		array( $s_pay, 'speed', __( 'Cart and checkout speed', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_speed' ),
		array( $s_form, 'fields', __( 'Optional fields shown at checkout', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_fields' ),
		array( $s_ship, 'shipping', __( 'Shipping setup', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_shipping' ),
		array( $s_ship, 'stock', __( 'Stock hold time', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_stock' ),
		array( $s_ship, 'tax', __( 'Taxes', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_tax' ),
		array( $s_ship, 'emails', __( 'New order email', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_emails' ),
		array( $s_trust, 'https', __( 'HTTPS on the shop', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_https' ),
		array( $s_trust, 'legal', __( 'Terms and privacy pages', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_legal' ),
		array( $s_data, 'failed', __( 'Failed and cancelled orders (last 30 days)', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_failed' ),
		array( $s_data, 'products', __( 'Product data quality', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_products' ),
		array( $s_data, 'recovery', __( 'Abandoned cart recovery', 'speedwright-checkout-auditor-for-woocommerce' ), 'dpca_check_recovery' ),
	);
}

/**
 * WooCommerce missing.
 */
function dpca_check_missing() {
	return dpca_result( 'missing', 'info', __( 'WooCommerce is not active', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Activate WooCommerce to audit your checkout. Nothing else is needed.', 'speedwright-checkout-auditor-for-woocommerce' ) );
}

/**
 * Pages.
 */
function dpca_check_pages() {
	$title = __( 'Cart and checkout pages', 'speedwright-checkout-auditor-for-woocommerce' );
	$out   = array();
	foreach ( array(
		'cart'     => __( 'Cart', 'speedwright-checkout-auditor-for-woocommerce' ),
		'checkout' => __( 'Checkout', 'speedwright-checkout-auditor-for-woocommerce' ),
	) as $key => $label ) {
		$id   = (int) wc_get_page_id( $key );
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post || 'publish' !== $post->post_status ) {
			$out[] = dpca_result(
				'page_' . $key,
				'fail',
				/* translators: %s: Cart or Checkout */
				sprintf( __( '%s page', 'speedwright-checkout-auditor-for-woocommerce' ), $label ),
				/* translators: %s: page name */
				sprintf( __( 'The %s page is missing or not published.', 'speedwright-checkout-auditor-for-woocommerce' ), strtolower( $label ) ),
				__( 'Go to <strong>WooCommerce &rarr; Settings &rarr; Advanced</strong> and assign a published page. WooCommerce can re-create the pages from <strong>WooCommerce &rarr; Status &rarr; Tools</strong>.', 'speedwright-checkout-auditor-for-woocommerce' ),
				3
			);
			continue;
		}
		$has = has_shortcode( $post->post_content, 'woocommerce_' . $key ) || has_block( 'woocommerce/' . $key, $post );
		if ( ! $has ) {
			$out[] = dpca_result(
				'page_' . $key,
				'warn',
				/* translators: %s: Cart or Checkout */
				sprintf( __( '%s page', 'speedwright-checkout-auditor-for-woocommerce' ), $label ),
				__( 'The page is published but does not contain the WooCommerce block or shortcode (it may be built with a page builder widget, which is fine).', 'speedwright-checkout-auditor-for-woocommerce' ),
				__( 'Open the page and confirm the cart or checkout area really appears. Test a full purchase.', 'speedwright-checkout-auditor-for-woocommerce' ),
				2
			);
			continue;
		}
		$out[] = dpca_result( 'page_' . $key, 'pass', /* translators: %s: Cart or Checkout */ sprintf( __( '%s page', 'speedwright-checkout-auditor-for-woocommerce' ), $label ), __( 'Published and contains the WooCommerce element.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 3 );
	}
	return $out;
}

/**
 * Enabled gateways.
 *
 * @return array id => gateway object.
 */
function dpca_enabled_gateways() {
	$out = array();
	$gws = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
	foreach ( (array) $gws as $id => $g ) {
		if ( is_object( $g ) && isset( $g->enabled ) && 'yes' === $g->enabled ) {
			$out[ $id ] = $g;
		}
	}
	return $out;
}

/**
 * Gateways.
 */
function dpca_check_gateways() {
	$title = __( 'Payment methods', 'speedwright-checkout-auditor-for-woocommerce' );
	$gws   = dpca_enabled_gateways();
	$n     = count( $gws );
	$names = array();
	foreach ( $gws as $g ) {
		$names[] = esc_html( wp_strip_all_tags( method_exists( $g, 'get_method_title' ) ? $g->get_method_title() : $g->id ) );
	}
	if ( 0 === $n ) {
		return dpca_result( 'gateways', 'fail', $title, __( 'No payment method is enabled, so customers cannot pay.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Enable at least one method in <strong>WooCommerce &rarr; Settings &rarr; Payments</strong>.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
	}
	$detail = sprintf(
		/* translators: 1: number, 2: list of names */
		__( '%1$d enabled: %2$s.', 'speedwright-checkout-auditor-for-woocommerce' ),
		$n,
		implode( ', ', $names )
	);
	if ( 1 === $n ) {
		return dpca_result( 'gateways', 'warn', $title, $detail, __( 'Offer a second option (for example a card gateway plus a wallet or UPI/bank option). Customers who do not see their preferred method often leave.', 'speedwright-checkout-auditor-for-woocommerce' ), 2 );
	}
	return dpca_result( 'gateways', 'pass', $title, $detail, '', 2 );
}

/**
 * Test mode.
 */
function dpca_check_testmode() {
	$title = __( 'Test or sandbox mode', 'speedwright-checkout-auditor-for-woocommerce' );
	$bad   = array();
	foreach ( dpca_enabled_gateways() as $g ) {
		if ( ! method_exists( $g, 'get_option' ) ) {
			continue;
		}
		foreach ( array( 'testmode', 'sandbox', 'test_mode', 'sandbox_mode' ) as $key ) {
			if ( 'yes' === $g->get_option( $key ) ) {
				$bad[] = esc_html( wp_strip_all_tags( method_exists( $g, 'get_method_title' ) ? $g->get_method_title() : $g->id ) );
				break;
			}
		}
	}
	if ( ! empty( $bad ) ) {
		return dpca_result(
			'testmode',
			'fail',
			$title,
			/* translators: %s: gateway names */
			sprintf( __( 'Still in test mode: %s. Real customers cannot complete payment.', 'speedwright-checkout-auditor-for-woocommerce' ), implode( ', ', $bad ) ),
			__( 'Switch the gateway to live mode in <strong>WooCommerce &rarr; Settings &rarr; Payments</strong> once you have live keys.', 'speedwright-checkout-auditor-for-woocommerce' ),
			3
		);
	}
	return dpca_result( 'testmode', 'pass', $title, __( 'No enabled gateway reports test mode.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 3 );
}

/**
 * Guest checkout.
 */
function dpca_check_guest() {
	$title = __( 'Guest checkout', 'speedwright-checkout-auditor-for-woocommerce' );
	if ( 'yes' !== get_option( 'woocommerce_enable_guest_checkout' ) ) {
		return dpca_result( 'guest', 'warn', $title, __( 'Customers must create an account before they can buy.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Forced registration is a top reason for abandoned carts. Enable <strong>Allow customers to place orders without an account</strong> in <strong>WooCommerce &rarr; Settings &rarr; Accounts &amp; Privacy</strong> and offer account creation after purchase.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
	}
	return dpca_result( 'guest', 'pass', $title, __( 'Guests can buy without creating an account.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 3 );
}

/**
 * Speed of cart and checkout.
 */
function dpca_check_speed() {
	$title = __( 'Cart and checkout speed', 'speedwright-checkout-auditor-for-woocommerce' );
	$out   = array();
	foreach ( array(
		'cart'     => wc_get_cart_url(),
		'checkout' => wc_get_checkout_url(),
	) as $key => $url ) {
		if ( ! $url ) {
			continue;
		}
		$t   = microtime( true );
		$res = dpca_http( $url, array( 'timeout' => 20 ) );
		$ms  = (int) round( ( microtime( true ) - $t ) * 1000 );
		$lbl = 'cart' === $key ? __( 'Cart page', 'speedwright-checkout-auditor-for-woocommerce' ) : __( 'Checkout page', 'speedwright-checkout-auditor-for-woocommerce' );
		if ( is_wp_error( $res ) ) {
			$out[] = dpca_result( 'speed_' . $key, 'info', $lbl, __( 'The page could not be requested from the server.', 'speedwright-checkout-auditor-for-woocommerce' ) );
			continue;
		}
		$detail = sprintf(
			/* translators: %d: milliseconds */
			__( 'Built in %d ms (empty cart, measured from the server).', 'speedwright-checkout-auditor-for-woocommerce' ),
			$ms
		);
		if ( $ms > 2000 ) {
			$out[] = dpca_result( 'speed_' . $key, 'fail', $lbl, $detail, __( 'Slow checkout pages lose sales. Exclude cart and checkout from page caching correctly, check heavy plugins and use object caching.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
		} elseif ( $ms > 1000 ) {
			$out[] = dpca_result( 'speed_' . $key, 'warn', $lbl, $detail, __( 'Aim for under one second. Look at payment and shipping plugins and use a persistent object cache.', 'speedwright-checkout-auditor-for-woocommerce' ), 2 );
		} else {
			$out[] = dpca_result( 'speed_' . $key, 'pass', $lbl, $detail, '', 2 );
		}
	}
	return $out;
}

/**
 * Optional fields.
 */
function dpca_check_fields() {
	$title = __( 'Optional fields shown at checkout', 'speedwright-checkout-auditor-for-woocommerce' );
	$shown = array();
	$map   = array(
		'woocommerce_checkout_company_field'   => __( 'Company name', 'speedwright-checkout-auditor-for-woocommerce' ),
		'woocommerce_checkout_address_2_field' => __( 'Address line 2', 'speedwright-checkout-auditor-for-woocommerce' ),
		'woocommerce_checkout_phone_field'     => __( 'Phone', 'speedwright-checkout-auditor-for-woocommerce' ),
	);
	foreach ( $map as $opt => $label ) {
		$v = get_option( $opt, 'optional' );
		if ( 'hidden' !== $v ) {
			$shown[] = $label . ( 'required' === $v ? ' (' . __( 'required', 'speedwright-checkout-auditor-for-woocommerce' ) . ')' : '' );
		}
	}
	$n = count( $shown );
	if ( $n >= 3 ) {
		return dpca_result(
			'fields',
			'warn',
			$title,
			/* translators: %s: field names */
			sprintf( __( 'Shown: %s.', 'speedwright-checkout-auditor-for-woocommerce' ), esc_html( implode( ', ', $shown ) ) ),
			__( 'Every extra field lowers completion. Hide what you do not need in <strong>WooCommerce &rarr; Settings &rarr; Accounts &amp; Privacy</strong> / checkout field settings (company and address line 2 are rarely needed; keep phone only if couriers need it).', 'speedwright-checkout-auditor-for-woocommerce' ),
			1
		);
	}
	return dpca_result(
		'fields',
		'pass',
		$title,
		$n ? sprintf( /* translators: %s: field names */ __( 'Shown: %s.', 'speedwright-checkout-auditor-for-woocommerce' ), esc_html( implode( ', ', $shown ) ) ) : __( 'Optional fields are hidden.', 'speedwright-checkout-auditor-for-woocommerce' ),
		'',
		1
	);
}

/**
 * Shipping.
 */
function dpca_check_shipping() {
	$title = __( 'Shipping setup', 'speedwright-checkout-auditor-for-woocommerce' );
	if ( ! function_exists( 'wc_shipping_enabled' ) || ! wc_shipping_enabled() ) {
		return dpca_result( 'shipping', 'info', $title, __( 'Shipping is disabled (fine for digital-only stores).', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return dpca_result( 'shipping', 'info', $title, __( 'Shipping zones could not be read.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	$zones = WC_Shipping_Zones::get_zones();
	if ( empty( $zones ) ) {
		return dpca_result( 'shipping', 'warn', $title, __( 'No shipping zones are set up (only the "rest of the world" zone may apply).', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Add a zone for each region you serve in <strong>WooCommerce &rarr; Settings &rarr; Shipping</strong>. Customers outside a zone see "no shipping options".', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
	}
	$free = false;
	foreach ( $zones as $z ) {
		if ( empty( $z['shipping_methods'] ) ) {
			continue;
		}
		foreach ( $z['shipping_methods'] as $m ) {
			if ( is_object( $m ) && isset( $m->id, $m->enabled ) && 'free_shipping' === $m->id && 'yes' === $m->enabled ) {
				$free = true;
			}
		}
	}
	$detail = sprintf(
		/* translators: %d: zones */
		__( '%d shipping zone(s).', 'speedwright-checkout-auditor-for-woocommerce' ),
		count( $zones )
	);
	if ( ! $free ) {
		return dpca_result( 'shipping', 'info', $title, $detail . ' ' . __( 'No free shipping method. A free-shipping threshold often raises order value.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	return dpca_result( 'shipping', 'pass', $title, $detail . ' ' . __( 'Free shipping is offered.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 2 );
}

/**
 * Stock hold.
 */
function dpca_check_stock() {
	$title = __( 'Stock hold time', 'speedwright-checkout-auditor-for-woocommerce' );
	if ( 'yes' !== get_option( 'woocommerce_manage_stock' ) ) {
		return dpca_result( 'stock', 'info', $title, __( 'Stock management is off.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	$min = (int) get_option( 'woocommerce_hold_stock_minutes', 60 );
	if ( 0 === $min ) {
		return dpca_result( 'stock', 'info', $title, __( 'Unpaid orders keep stock reserved without a time limit.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Set <strong>Hold stock (minutes)</strong> in <strong>WooCommerce &rarr; Settings &rarr; Products &rarr; Inventory</strong> so abandoned orders release stock.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	if ( $min > 240 ) {
		return dpca_result(
			'stock',
			'warn',
			$title,
			/* translators: %d: minutes */
			sprintf( __( 'Unpaid orders reserve stock for %d minutes.', 'speedwright-checkout-auditor-for-woocommerce' ), $min ),
			__( 'Long holds can block real buyers on low-stock items. 60 minutes is a common choice.', 'speedwright-checkout-auditor-for-woocommerce' ),
			1
		);
	}
	/* translators: %d: minutes */
	return dpca_result( 'stock', 'pass', $title, sprintf( __( 'Unpaid orders reserve stock for %d minutes.', 'speedwright-checkout-auditor-for-woocommerce' ), $min ), '', 1 );
}

/**
 * Taxes.
 */
function dpca_check_tax() {
	$title = __( 'Taxes', 'speedwright-checkout-auditor-for-woocommerce' );
	if ( ! function_exists( 'wc_tax_enabled' ) || ! wc_tax_enabled() ) {
		return dpca_result( 'tax', 'info', $title, __( 'Tax calculation is off. If you must charge GST/VAT, enable it in WooCommerce settings and add rates.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	global $wpdb;
	$rates = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_tax_rates" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( 0 === $rates ) {
		return dpca_result( 'tax', 'warn', $title, __( 'Taxes are enabled but there are no tax rates.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Add rates in <strong>WooCommerce &rarr; Settings &rarr; Tax</strong>, or turn tax calculation off.', 'speedwright-checkout-auditor-for-woocommerce' ), 2 );
	}
	/* translators: %d: number of tax rates */
	return dpca_result( 'tax', 'pass', $title, sprintf( __( 'Taxes are enabled with %d rate(s).', 'speedwright-checkout-auditor-for-woocommerce' ), $rates ), '', 2 );
}

/**
 * New order email.
 */
function dpca_check_emails() {
	$title = __( 'New order email', 'speedwright-checkout-auditor-for-woocommerce' );
	$opt   = get_option( 'woocommerce_new_order_settings', array() );
	if ( is_array( $opt ) && isset( $opt['enabled'] ) && 'yes' !== $opt['enabled'] ) {
		return dpca_result( 'emails', 'fail', $title, __( 'The "New order" email to the admin is turned off, so you may miss orders.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Enable it in <strong>WooCommerce &rarr; Settings &rarr; Emails &rarr; New order</strong>.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
	}
	$rcp = ( is_array( $opt ) && ! empty( $opt['recipient'] ) ) ? (string) $opt['recipient'] : (string) get_option( 'admin_email' );
	foreach ( array_filter( array_map( 'trim', explode( ',', $rcp ) ) ) as $addr ) {
		if ( ! is_email( $addr ) ) {
			return dpca_result( 'emails', 'fail', $title, __( 'A recipient address is not a valid email.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Fix the recipient list in <strong>WooCommerce &rarr; Settings &rarr; Emails &rarr; New order</strong>.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
		}
	}
	return dpca_result(
		'emails',
		'pass',
		$title,
		/* translators: %s: email address(es) */
		sprintf( __( 'Order alerts go to %s. Send a test order and check that the email really arrives (SMTP is more reliable than the server default).', 'speedwright-checkout-auditor-for-woocommerce' ), esc_html( $rcp ) ),
		'',
		3
	);
}

/**
 * HTTPS.
 */
function dpca_check_https() {
	$title = __( 'HTTPS on the shop', 'speedwright-checkout-auditor-for-woocommerce' );
	if ( 0 !== strpos( wc_get_checkout_url(), 'https://' ) ) {
		return dpca_result( 'https', 'fail', $title, __( 'The checkout address does not use https.', 'speedwright-checkout-auditor-for-woocommerce' ), __( 'Install an SSL certificate and set the site addresses to https in <strong>Settings &rarr; General</strong>. Browsers warn buyers on insecure checkouts.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
	}
	return dpca_result( 'https', 'pass', $title, __( 'Checkout uses https.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 3 );
}

/**
 * Legal pages.
 */
function dpca_check_legal() {
	$title = __( 'Terms and privacy pages', 'speedwright-checkout-auditor-for-woocommerce' );
	$terms = function_exists( 'wc_terms_and_conditions_page_id' ) ? (int) wc_terms_and_conditions_page_id() : 0;
	$priv  = (int) get_option( 'wp_page_for_privacy_policy' );
	$miss  = array();
	if ( $terms <= 0 || 'publish' !== get_post_status( $terms ) ) {
		$miss[] = __( 'Terms and conditions', 'speedwright-checkout-auditor-for-woocommerce' );
	}
	if ( $priv <= 0 || 'publish' !== get_post_status( $priv ) ) {
		$miss[] = __( 'Privacy policy', 'speedwright-checkout-auditor-for-woocommerce' );
	}
	if ( ! empty( $miss ) ) {
		return dpca_result(
			'legal',
			'warn',
			$title,
			/* translators: %s: page names */
			sprintf( __( 'Missing or unpublished: %s.', 'speedwright-checkout-auditor-for-woocommerce' ), esc_html( implode( ', ', $miss ) ) ),
			__( 'Visible terms, refund and privacy pages build trust and are often required by payment providers and law. Set them in <strong>WooCommerce &rarr; Settings &rarr; Advanced</strong> and <strong>Settings &rarr; Privacy</strong>.', 'speedwright-checkout-auditor-for-woocommerce' ),
			2
		);
	}
	return dpca_result( 'legal', 'pass', $title, __( 'Both pages are published and linked.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 2 );
}

/**
 * Failed orders.
 */
function dpca_check_failed() {
	$title = __( 'Failed and cancelled orders (last 30 days)', 'speedwright-checkout-auditor-for-woocommerce' );
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return dpca_result( 'failed', 'info', $title, __( 'Orders could not be read.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	$since  = '>' . ( time() - 30 * DAY_IN_SECONDS );
	$count  = static function ( $statuses ) use ( $since ) {
		$r = wc_get_orders(
			array(
				'limit'        => 1,
				'paginate'     => true,
				'return'       => 'ids',
				'status'       => $statuses,
				'date_created' => $since,
			)
		);
		return is_object( $r ) && isset( $r->total ) ? (int) $r->total : 0;
	};
	$bad    = $count( array( 'wc-failed', 'wc-cancelled' ) );
	$good   = $count( array( 'wc-processing', 'wc-completed', 'wc-on-hold' ) );
	$all    = $bad + $good;
	$detail = sprintf(
		/* translators: 1: failed or cancelled, 2: successful */
		__( '%1$d failed or cancelled, %2$d successful.', 'speedwright-checkout-auditor-for-woocommerce' ),
		$bad,
		$good
	);
	if ( $all >= 10 && $bad / $all > 0.25 ) {
		return dpca_result( 'failed', 'fail', $title, $detail, __( 'A quarter or more of orders fail. Check payment gateway logs in <strong>WooCommerce &rarr; Status &rarr; Logs</strong>, test every payment method, and review fraud or 3-D Secure settings.', 'speedwright-checkout-auditor-for-woocommerce' ), 3 );
	}
	if ( $all >= 10 && $bad / $all > 0.1 ) {
		return dpca_result( 'failed', 'warn', $title, $detail, __( 'More than one in ten orders fail. Look at the gateway logs and test payments on mobile.', 'speedwright-checkout-auditor-for-woocommerce' ), 2 );
	}
	if ( 0 === $all ) {
		return dpca_result( 'failed', 'info', $title, __( 'No orders in the last 30 days, so there is nothing to compare.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	return dpca_result( 'failed', 'pass', $title, $detail, '', 2 );
}

/**
 * Products.
 */
function dpca_check_products() {
	$title = __( 'Product data quality', 'speedwright-checkout-auditor-for-woocommerce' );
	$base  = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => false,
	);
	$all   = new WP_Query( $base );
	$total = (int) $all->found_posts;
	if ( 0 === $total ) {
		return dpca_result( 'products', 'info', $title, __( 'There are no published products yet.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	$noprice = new WP_Query(
		array_merge(
			$base,
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => '_price',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_price',
						'value'   => '',
						'compare' => '=',
					),
				),
			)
		)
	);
	$noimg   = new WP_Query(
		array_merge(
			$base,
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		)
	);
	$p       = (int) $noprice->found_posts;
	$i       = (int) $noimg->found_posts;
	$detail  = sprintf(
		/* translators: 1: total products, 2: without price, 3: without image */
		__( '%1$d published products: %2$d without a price, %3$d without an image.', 'speedwright-checkout-auditor-for-woocommerce' ),
		$total,
		$p,
		$i
	);
	if ( $p > 0 ) {
		return dpca_result( 'products', 'warn', $title, $detail, __( 'Products without a price cannot be bought (variable products need priced variations). Fix them or set them to draft. Add a clear main image to every product.', 'speedwright-checkout-auditor-for-woocommerce' ), 2 );
	}
	if ( $i > 0 ) {
		return dpca_result( 'products', 'warn', $title, $detail, __( 'Products with a real photo convert much better. Add a main image to each product.', 'speedwright-checkout-auditor-for-woocommerce' ), 1 );
	}
	return dpca_result( 'products', 'pass', $title, $detail, '', 2 );
}

/**
 * Cart recovery.
 */
function dpca_check_recovery() {
	$title  = __( 'Abandoned cart recovery', 'speedwright-checkout-auditor-for-woocommerce' );
	$active = (array) get_option( 'active_plugins', array() );
	$known  = array( 'woo-cart-abandonment-recovery', 'woocommerce-abandoned-cart', 'cartflows', 'klaviyo', 'mailchimp-for-woocommerce', 'mailpoet', 'fluentcrm', 'abandoned-cart-lite-for-woocommerce', 'retainful', 'recapture' );
	foreach ( $active as $file ) {
		foreach ( $known as $slug ) {
			if ( false !== strpos( $file, $slug ) ) {
				return dpca_result( 'recovery', 'pass', $title, __( 'A cart recovery or email marketing plugin is active.', 'speedwright-checkout-auditor-for-woocommerce' ), '', 1 );
			}
		}
	}
	return dpca_result( 'recovery', 'info', $title, __( 'No cart recovery tool detected. A short reminder email (or WhatsApp message) sent after an abandoned checkout often recovers a noticeable share of lost orders.', 'speedwright-checkout-auditor-for-woocommerce' ) );
}
