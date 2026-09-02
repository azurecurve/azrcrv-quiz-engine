<?php
/*
	settings functions - the site-wide default number of questions per
	attempt is stored as a single option, shaped as:

	array(
		'default-number-of-questions' => 10,
	)

	This is used whenever a [azrcrv-qe] shortcode omits its "questions"
	parameter (see PRD s7.5 / s8.1).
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
 * The plugin's built-in default values.
 */
function get_builtin_settings() {
	return array(
		'default-number-of-questions' => 10,
	);
}

/**
 * Get the saved settings, merged over the built-in defaults so every key is
 * always present even for a fresh install.
 */
function get_settings() {
	$stored = get_option( SETTINGS_OPTION_NAME, array() );

	if ( ! is_array( $stored ) ) {
		$stored = array();
	}

	return wp_parse_args( $stored, get_builtin_settings() );
}

/**
 * Persist the settings.
 */
function save_settings( $settings ) {
	update_option( SETTINGS_OPTION_NAME, $settings );
}

/**
 * Build a sanitized settings array from a submitted settings form ($_POST).
 * A non-numeric, missing, or zero-or-less submitted value falls back to the
 * built-in default rather than being saved as-is, since 0 or fewer questions
 * per attempt would make every shortcode on the site non-functional.
 */
function sanitize_settings_from_post( $post_data ) {

	$builtin = get_builtin_settings();

	$default_number_of_questions = $builtin['default-number-of-questions'];
	if ( isset( $post_data['default-number-of-questions'] ) ) {
		$submitted = absint( $post_data['default-number-of-questions'] );
		if ( $submitted > 0 ) {
			$default_number_of_questions = $submitted;
		}
	}

	return array(
		'default-number-of-questions' => $default_number_of_questions,
	);
}

/**
 * Handle the "Save Settings" form on the Settings tab.
 */
function handle_save_settings() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-qe' ) );
	}

	if ( ! isset( $_POST[ PLUGIN_HYPHEN . '-nonce' ] ) || ! check_admin_referer( PLUGIN_HYPHEN . '-save-settings', PLUGIN_HYPHEN . '-nonce' ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above.
	$settings = sanitize_settings_from_post( wp_unslash( $_POST ) );

	save_settings( $settings );

	redirect_with_message( 'settings-saved' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_save_settings', __NAMESPACE__ . '\\handle_save_settings' );
