<?php
/**
 * Plugin Name: HSC Bed Tracker demo helper
 * Description: Only for the online demo in WordPress Playground. Adds a "Try the demo" page where anyone can log in as a demo person with one press. NEVER install this on a real site.
 * Version: 1.0.0
 *
 * The demo blueprint copies this file into wp-content/mu-plugins. It does nothing unless
 * the HSC_DEMO constant is true, which the blueprint also sets.
 *
 * @package HSC_Bed_Tracker
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'HSC_DEMO' ) || ! HSC_DEMO ) {
	return;
}

/** Demo logins: user name => [ who, what they do ]. Users come from HSC_BT_Demo::seed(). */
function hsc_demo_people(): array {
	return array(
		'navigator' => array( 'Navigator', 'Nina, HSC coordinated entry. Finds an open bed, holds it, or adds a household to a shelter\'s referral list.' ),
		'outreach'  => array( 'Outreach', 'Omar, street outreach. Everything a navigator can do, plus "Place today": takes an open bed at once for someone he will drive to shelter today.' ),
		'viewer'    => array( 'Viewer', 'Val, a case worker. Looks only: the bed board, drop-in status and shelter pages. No referral lists, and can\'t hold, place or update.' ),
		'shelter'   => array( 'Shelter staff: Kitsap Rescue Mission', 'Sam. Updates the men\'s, women\'s and family pods and works their referral lists.' ),
		'women'     => array( 'Shelter staff: Women and Children\'s Shelter', 'Wren. Flexible rooms that take a family or are shared by single women.' ),
		'oasis'     => array( 'Shelter staff: Coffee Oasis', 'Olivia. Youth Shelter, ages 16 to 20, updated weekly.' ),
		'salvation' => array( 'Shelter staff: Salvation Army', 'Sal. Drop-in shelter: sets tonight\'s status for the public page.' ),
		'lead'      => array( 'HSC lead', 'Lee. Everything a navigator can do, plus list order and bed types for any shelter.' ),
	);
}

function hsc_demo_picker_url(): string {
	$page = get_page_by_path( 'try-the-demo' );
	return $page ? get_permalink( $page ) : home_url( '/' );
}

/* One-press login and log out: ?hsc_demo_as=<user> or ?hsc_demo_as=out. */
add_action(
	'init',
	static function () {
		if ( empty( $_GET['hsc_demo_as'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$as = sanitize_key( wp_unslash( $_GET['hsc_demo_as'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		wp_logout();
		if ( 'out' === $as ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		if ( ! isset( hsc_demo_people()[ $as ] ) ) {
			wp_safe_redirect( hsc_demo_picker_url() );
			exit;
		}
		$user = get_user_by( 'login', $as );
		if ( ! $user ) {
			wp_safe_redirect( hsc_demo_picker_url() );
			exit;
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );
		wp_safe_redirect( apply_filters( 'login_redirect', home_url( '/' ), '', $user ) );
		exit;
	},
	1
);

/* [hsc_demo_picker]: the "Try the demo" page. */
add_shortcode(
	'hsc_demo_picker',
	static function () {
		$out  = '<div class="hsc-app">';
		$out .= '<p class="hsc-lead">This is a demo of the new HSC Bed Tracker with made-up shelters and households. Pick a person to see the site as they would. Nothing here is real, and nothing you change leaves this browser.</p>';
		$out .= '<div class="hsc-grid">';
		foreach ( hsc_demo_people() as $login => $p ) {
			$out .= sprintf(
				'<a class="hsc-tile" href="%s"><span class="hsc-tile__title">%s</span><span class="hsc-tile__text">%s</span></a>',
				esc_url( add_query_arg( 'hsc_demo_as', $login, home_url( '/' ) ) ),
				esc_html( $p[0] ),
				esc_html( $p[1] )
			);
		}
		$out .= sprintf(
			'<a class="hsc-tile" href="%s"><span class="hsc-tile__title">%s</span><span class="hsc-tile__text">%s</span></a>',
			esc_url( add_query_arg( 'hsc_demo_as', 'out', home_url( '/' ) ) ),
			'The public',
			'Not logged in: the drop-in and severe weather status page anyone can see.'
		);
		$out .= '</div>';
		$out .= '<p>To start over with fresh demo data, open the demo link again. To log in the usual way, use any user name above (navigator, outreach, viewer, shelter, women, oasis, salvation, lead) with the password <strong>try-the-tracker</strong>.</p>';
		return $out . '</div>';
	}
);

/* A slim bar on every front-end page: who you are, and a way to switch. */
add_action(
	'wp_body_open',
	static function () {
		$user = wp_get_current_user();
		$who  = $user->exists() ? $user->display_name : 'the public';
		printf(
			'<div class="hsc-demo-bar"><span>Demo. Viewing as <strong>%s</strong>.</span> <a href="%s">Switch person</a></div>',
			esc_html( $who ),
			esc_url( hsc_demo_picker_url() )
		);
	}
);

add_action(
	'wp_head',
	static function () {
		echo '<style>.hsc-demo-bar{background:#1b1b1b;color:#fff;padding:.5rem 1rem;font-size:.9375rem;display:flex;flex-wrap:wrap;gap:.25rem 1rem;align-items:center;justify-content:center}.hsc-demo-bar a{color:#fff;font-weight:700;display:inline-block;padding:.25rem 0;min-height:24px}.hsc-demo-bar a:focus-visible{outline:3px solid #fff;outline-offset:2px}</style>' . "\n";
	}
);

/* The WordPress login screen points back to the picker. */
add_filter(
	'login_message',
	static function ( $message ) {
		return $message . sprintf( '<p class="message">Demo site: <a href="%s">pick a demo person</a> instead of typing a password.</p>', esc_url( hsc_demo_picker_url() ) );
	}
);
