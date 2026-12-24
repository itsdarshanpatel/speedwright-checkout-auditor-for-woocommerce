<?php
/**
 * Shared admin scanner framework (prefix: dpca).
 *
 * @package Speedwright_Checkout_Auditor_for_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build one result row.
 *
 * @param string $id     Unique id.
 * @param string $status pass|warn|fail|info.
 * @param string $title  Short title.
 * @param string $detail What was found.
 * @param string $fix    How to fix it (limited HTML allowed).
 * @param int    $weight 1 (minor) to 3 (critical).
 * @return array
 */
function dpca_result( $id, $status, $title, $detail = '', $fix = '', $weight = 1 ) {
	return array(
		'id'     => (string) $id,
		'status' => in_array( $status, array( 'pass', 'warn', 'fail', 'info' ), true ) ? $status : 'info',
		'title'  => (string) $title,
		'detail' => (string) $detail,
		'fix'    => (string) $fix,
		'weight' => max( 1, min( 3, (int) $weight ) ),
	);
}

/**
 * Run one check callback safely, so a single failure never breaks the scan.
 *
 * @param callable $callback Check callback.
 * @param string   $id       Check id.
 * @param string   $title    Check title.
 * @return array List of result rows.
 */
function dpca_run_check( $callback, $id, $title ) {
	try {
		$out = call_user_func( $callback );
	} catch ( \Throwable $e ) {
		return array(
			dpca_result( $id, 'info', $title, __( 'This check could not run on your server, so it was skipped.', 'speedwright-checkout-auditor-for-woocommerce' ) ),
		);
	}
	if ( ! is_array( $out ) ) {
		return array();
	}
	if ( isset( $out['id'] ) ) {
		$out = array( $out );
	}
	return array_values( array_filter( $out, 'is_array' ) );
}

/**
 * Run every check and group the results by section.
 *
 * @return array Section title => rows.
 */
function dpca_run_all() {
	$sections = array();
	foreach ( dpca_checks() as $check ) {
		list( $section, $id, $title, $callback ) = $check;
		if ( ! isset( $sections[ $section ] ) ) {
			$sections[ $section ] = array();
		}
		$sections[ $section ] = array_merge( $sections[ $section ], dpca_run_check( $callback, $id, $title ) );
	}
	return $sections;
}

/**
 * Score 0-100 and counters.
 *
 * @param array $sections Results grouped by section.
 * @return array
 */
function dpca_score( $sections ) {
	$earned = 0.0;
	$total  = 0.0;
	$count  = array(
		'pass' => 0,
		'warn' => 0,
		'fail' => 0,
		'info' => 0,
	);
	foreach ( $sections as $rows ) {
		foreach ( $rows as $r ) {
			++$count[ $r['status'] ];
			if ( 'info' === $r['status'] ) {
				continue;
			}
			$total += $r['weight'];
			if ( 'pass' === $r['status'] ) {
				$earned += $r['weight'];
			} elseif ( 'warn' === $r['status'] ) {
				$earned += $r['weight'] * 0.5;
			}
		}
	}
	$score = $total > 0 ? (int) round( $earned / $total * 100 ) : 0;
	return array(
		'score'  => $score,
		'count'  => $count,
		'scored' => $total > 0,
	);
}

/**
 * Plain-text report for copying.
 *
 * @param array $sections Results.
 * @param array $sum      Score summary.
 * @return string
 */
function dpca_report_text( $sections, $sum ) {
	$lines   = array();
	$lines[] = 'Speedwright Checkout Auditor for WooCommerce - ' . home_url( '/' );
	/* translators: %d: score from 0 to 100 */
	$lines[] = sprintf( __( 'Score: %d/100', 'speedwright-checkout-auditor-for-woocommerce' ), $sum['score'] );
	foreach ( $sections as $name => $rows ) {
		$lines[] = '';
		$lines[] = '== ' . $name . ' ==';
		foreach ( $rows as $r ) {
			$lines[] = '[' . strtoupper( $r['status'] ) . '] ' . $r['title'] . ( '' !== $r['detail'] ? ' - ' . $r['detail'] : '' );
		}
	}
	return wp_strip_all_tags( implode( "\n", $lines ) );
}

/**
 * HTTP GET to this site (loopback) with sane defaults.
 *
 * @param string $url  URL.
 * @param array  $args Extra wp_remote_get args.
 * @return array|WP_Error
 */
function dpca_http( $url, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'timeout'     => 10,
			'redirection' => 3,
			'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			'user-agent'  => 'Speedwright Checkout Auditor for WooCommerce/' . DPCA_VERSION . '; ' . home_url( '/' ),
			'headers'     => array( 'Cache-Control' => 'no-cache' ),
		)
	);
	return wp_remote_get( $url, $args );
}

/**
 * Add the Tools menu entry.
 */
function dpca_menu() {
	$hook = add_management_page(
		'Speedwright Checkout Auditor for WooCommerce',
		'Checkout Auditor',
		'manage_options',
		'speedwright-checkout-auditor-for-woocommerce',
		'dpca_page'
	);
	if ( $hook ) {
		add_action( 'admin_print_styles-' . $hook, 'dpca_assets' );
	}
}
add_action( 'admin_menu', 'dpca_menu' );

/**
 * Plugin list shortcut link.
 *
 * @param array $links Existing links.
 * @return array
 */
function dpca_action_links( $links ) {
	array_unshift(
		$links,
		'<a href="' . esc_url( admin_url( 'tools.php?page=speedwright-checkout-auditor-for-woocommerce' ) ) . '">' . esc_html__( 'Open scanner', 'speedwright-checkout-auditor-for-woocommerce' ) . '</a>'
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( DPCA_FILE ), 'dpca_action_links' );

/**
 * Admin CSS and JS (only on our page).
 */
function dpca_assets() {
	wp_register_style( 'speedwright-checkout-auditor-for-woocommerce', false, array(), DPCA_VERSION );
	wp_enqueue_style( 'speedwright-checkout-auditor-for-woocommerce' );
	$css = '.dpca .dpca-card{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px 22px;margin:16px 0;max-width:980px}'
		. '.dpca .dpca-head{display:flex;gap:22px;align-items:center;flex-wrap:wrap}'
		. '.dpca .dpca-score{width:96px;height:96px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;color:#fff}'
		. '.dpca .dpca-good{background:#1a7f4b}.dpca .dpca-ok{background:#b26200}.dpca .dpca-bad{background:#b32d2e}'
		. '.dpca .dpca-counts span{display:inline-block;margin-right:14px;font-weight:600}'
		. '.dpca h2.dpca-sec{margin:26px 0 8px;font-size:17px}'
		. '.dpca .dpca-row{background:#fff;border:1px solid #dcdcde;border-left-width:5px;border-radius:6px;padding:10px 14px;margin:8px 0;max-width:980px}'
		. '.dpca .dpca-row.s-pass{border-left-color:#1a7f4b}.dpca .dpca-row.s-warn{border-left-color:#dba617}.dpca .dpca-row.s-fail{border-left-color:#b32d2e}.dpca .dpca-row.s-info{border-left-color:#8c8f94}'
		. '.dpca .dpca-badge{display:inline-block;min-width:54px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;border-radius:4px;padding:2px 6px;margin-right:8px;color:#fff}'
		. '.dpca .b-pass{background:#1a7f4b}.dpca .b-warn{background:#8a5a00}.dpca .b-fail{background:#b32d2e}.dpca .b-info{background:#50575e}'
		. '.dpca .dpca-detail{margin:6px 0 0;color:#3c434a}.dpca .dpca-fix{margin:6px 0 0;color:#1d2327;background:#f6f7f7;border-radius:4px;padding:6px 10px}'
		. '.dpca .dpca-hide-ok .s-pass,.dpca .dpca-hide-ok .s-info{display:none}'
		. '.dpca .dpca-tools{margin:12px 0}.dpca .dpca-tools label{margin-left:14px}'
		. '.dpca table.dpca-table{border-collapse:collapse;max-width:980px;width:100%;background:#fff}.dpca table.dpca-table td,.dpca table.dpca-table th{border:1px solid #dcdcde;padding:6px 10px;text-align:left}';
	wp_add_inline_style( 'speedwright-checkout-auditor-for-woocommerce', $css );
	wp_register_script( 'speedwright-checkout-auditor-for-woocommerce', false, array(), DPCA_VERSION, true );
	wp_enqueue_script( 'speedwright-checkout-auditor-for-woocommerce' );
	$js = "document.addEventListener('DOMContentLoaded',function(){"
		. "var w=document.querySelector('.dpca');if(!w){return;}"
		. "var t=w.querySelector('#dpca-onlyp');if(t){t.addEventListener('change',function(){w.classList.toggle('dpca-hide-ok',t.checked);});}"
		. "var b=w.querySelector('#dpca-copy');if(b){b.addEventListener('click',function(){var a=w.querySelector('#dpca-report');if(!a){return;}a.select();"
		. "try{if(navigator.clipboard){navigator.clipboard.writeText(a.value);}else{document.execCommand('copy');}b.textContent=b.getAttribute('data-done');}catch(e){}});}"
		. '});';
	wp_add_inline_script( 'speedwright-checkout-auditor-for-woocommerce', $js );
}

/**
 * Render the page.
 */
function dpca_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'speedwright-checkout-auditor-for-woocommerce' ) );
	}
	$ran      = false;
	$sections = array();
	$sum      = array();
	if ( isset( $_POST['dpca_run'] ) ) {
		check_admin_referer( 'dpca_run', 'dpca_nonce' );
		$sections = dpca_run_all();
		$sum      = dpca_score( $sections );
		$ran      = true;
	}
	$allowed = array(
		'code'   => array(),
		'strong' => array(),
		'em'     => array(),
		'a'      => array(
			'href'   => array(),
			'target' => array(),
			'rel'    => array(),
		),
	);
	echo '<div class="wrap dpca"><h1>Speedwright Checkout Auditor for WooCommerce</h1>';
	echo '<p>A read-only audit of your WooCommerce payment, checkout and shipping setup, to find what loses sales. It changes nothing.</p>';
	echo '<form method="post" action="">';
	wp_nonce_field( 'dpca_run', 'dpca_nonce' );
	echo '<p><button type="submit" name="dpca_run" value="1" class="button button-primary button-hero">' . esc_html( $ran ? __( 'Run the scan again', 'speedwright-checkout-auditor-for-woocommerce' ) : __( 'Run the scan', 'speedwright-checkout-auditor-for-woocommerce' ) ) . '</button></p>';
	echo '</form>';
	if ( ! $ran ) {
		echo '<p class="description">' . esc_html__( 'The scan only reads information. It does not change your site or settings.', 'speedwright-checkout-auditor-for-woocommerce' ) . '</p></div>';
		return;
	}
	$scored = ! empty( $sum['scored'] );
	$cls    = ! $scored ? 'dpca-ok' : ( $sum['score'] >= 80 ? 'dpca-good' : ( $sum['score'] >= 55 ? 'dpca-ok' : 'dpca-bad' ) );
	echo '<div class="dpca-card"><div class="dpca-head"><div class="dpca-score ' . esc_attr( $cls ) . '" role="img" aria-label="' . esc_attr( sprintf( /* translators: %d: score */ __( 'Score %d out of 100', 'speedwright-checkout-auditor-for-woocommerce' ), $sum['score'] ) ) . '">' . ( $scored ? (int) $sum['score'] : '&ndash;' ) . '</div><div>';
	echo '<div class="dpca-counts"><span>' . esc_html( sprintf( /* translators: %d: number */ __( 'Problems: %d', 'speedwright-checkout-auditor-for-woocommerce' ), $sum['count']['fail'] ) ) . '</span><span>' . esc_html( sprintf( /* translators: %d: number */ __( 'Warnings: %d', 'speedwright-checkout-auditor-for-woocommerce' ), $sum['count']['warn'] ) ) . '</span><span>' . esc_html( sprintf( /* translators: %d: number */ __( 'Passed: %d', 'speedwright-checkout-auditor-for-woocommerce' ), $sum['count']['pass'] ) ) . '</span></div>';
	echo '<div class="dpca-tools"><label><input type="checkbox" id="dpca-onlyp"> ' . esc_html__( 'Show only problems and warnings', 'speedwright-checkout-auditor-for-woocommerce' ) . '</label> ';
	echo '<button type="button" class="button" id="dpca-copy" data-done="' . esc_attr__( 'Copied', 'speedwright-checkout-auditor-for-woocommerce' ) . '">' . esc_html__( 'Copy report', 'speedwright-checkout-auditor-for-woocommerce' ) . '</button></div>';
	echo '</div></div></div>';
	echo '<textarea id="dpca-report" readonly style="position:absolute;left:-9999px;top:0;width:1px;height:1px" aria-hidden="true" tabindex="-1">' . esc_textarea( dpca_report_text( $sections, $sum ) ) . '</textarea>';
	foreach ( $sections as $name => $rows ) {
		if ( empty( $rows ) ) {
			continue;
		}
		echo '<h2 class="dpca-sec">' . esc_html( $name ) . '</h2>';
		foreach ( $rows as $r ) {
			$labels = array(
				'pass' => __( 'Good', 'speedwright-checkout-auditor-for-woocommerce' ),
				'warn' => __( 'Warning', 'speedwright-checkout-auditor-for-woocommerce' ),
				'fail' => __( 'Problem', 'speedwright-checkout-auditor-for-woocommerce' ),
				'info' => __( 'Info', 'speedwright-checkout-auditor-for-woocommerce' ),
			);
			echo '<div class="dpca-row s-' . esc_attr( $r['status'] ) . '"><span class="dpca-badge b-' . esc_attr( $r['status'] ) . '">' . esc_html( $labels[ $r['status'] ] ) . '</span><strong>' . esc_html( $r['title'] ) . '</strong>';
			if ( '' !== $r['detail'] ) {
				echo '<p class="dpca-detail">' . wp_kses( $r['detail'], $allowed ) . '</p>';
			}
			if ( '' !== $r['fix'] && in_array( $r['status'], array( 'warn', 'fail' ), true ) ) {
				echo '<p class="dpca-fix"><strong>' . esc_html__( 'How to fix:', 'speedwright-checkout-auditor-for-woocommerce' ) . '</strong> ' . wp_kses( $r['fix'], $allowed ) . '</p>';
			}
			echo '</div>';
		}
	}
	echo '<p style="margin-top:26px;color:#646970">' . wp_kses( sprintf( /* translators: %s: link to author */ __( 'Made by %s. Free and open source.', 'speedwright-checkout-auditor-for-woocommerce' ), '<a href="https://itsdarshanpatel.com" target="_blank" rel="noopener">Darshan Patel</a>' ), $allowed ) . '</p></div>';
}
