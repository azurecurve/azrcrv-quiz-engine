<?php
/*
	script/style enqueue functions.

	Admin CSS/JS load only on this plugin's own admin screen (or the shared
	azurecurve cross-plugin menu page), exactly as in the rest of the
	azurecurve plugin family.

	Front-end quiz.css/quiz.js load only on pages/posts where the
	[azrcrv-qe] shortcode is actually rendered (PRD s8.3): the assets are
	registered (but not enqueued) up front on 'wp_enqueue_scripts', and
	mark_frontend_assets_needed() - called from
	render_quiz_shortcode() in functions-shortcodes.php, i.e. at the point
	the shortcode is actually expanded - enqueues them by handle. Because
	shortcodes expand during content rendering, which happens before
	'wp_footer' fires, this reaches scripts registered to print in the
	footer without needing a blanket is_singular()/has_shortcode() prescan
	of post content.
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\QuizEngine;

/**
 * Prevent direct access.
 */
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Enqueue admin CSS/JS, only on this plugin's own admin page or the shared
 * azurecurve cross-plugin menu page.
 */
function enqueue_admin_assets( $hook ) {

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page identifier, not a state-changing action.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( PLUGIN_HYPHEN !== $page && 'azrcrv-plugin-menu' !== $page ) {
		return;
	}

	wp_enqueue_style(
		PLUGIN_HYPHEN . '-admin-standard',
		plugins_url( 'assets/css/admin-standard.css', PLUGIN_FILE ),
		array(),
		PLUGIN_VERSION
	);

	wp_enqueue_style(
		PLUGIN_HYPHEN . '-admin-pluginmenu',
		plugins_url( 'assets/css/admin-pluginmenu.css', PLUGIN_FILE ),
		array(),
		PLUGIN_VERSION
	);

	wp_enqueue_style(
		PLUGIN_HYPHEN . '-admin',
		plugins_url( 'assets/css/admin.css', PLUGIN_FILE ),
		array( PLUGIN_HYPHEN . '-admin-standard' ),
		PLUGIN_VERSION
	);

	wp_enqueue_script(
		PLUGIN_HYPHEN . '-admin-standard',
		plugins_url( 'assets/js/admin-standard.js', PLUGIN_FILE ),
		array(),
		PLUGIN_VERSION,
		true
	);

	wp_enqueue_script(
		PLUGIN_HYPHEN . '-admin',
		plugins_url( 'assets/js/admin.js', PLUGIN_FILE ),
		array( PLUGIN_HYPHEN . '-admin-standard' ),
		PLUGIN_VERSION,
		true
	);
}

/**
 * Register (but do not enqueue) the front-end quiz assets, so their handles
 * exist and are ready for mark_frontend_assets_needed() to enqueue on
 * demand.
 */
function register_frontend_assets() {

	wp_register_style(
		PLUGIN_HYPHEN . '-quiz',
		plugins_url( 'assets/css/quiz.css', PLUGIN_FILE ),
		array(),
		PLUGIN_VERSION
	);

	wp_register_script(
		PLUGIN_HYPHEN . '-quiz',
		plugins_url( 'assets/js/quiz.js', PLUGIN_FILE ),
		array(),
		PLUGIN_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\register_frontend_assets' );

/**
 * Enqueue the front-end quiz assets - called from render_quiz_shortcode()
 * the moment a [azrcrv-qe] shortcode is actually expanded (see
 * functions-shortcodes.php), rather than unconditionally.
 */
function mark_frontend_assets_needed() {
	wp_enqueue_style( PLUGIN_HYPHEN . '-quiz' );
	wp_enqueue_script( PLUGIN_HYPHEN . '-quiz' );
}
