<?php
/*
	settings functions - the site-wide default number of questions per
	attempt, plus (for Foreign Language Learning quizzes - Learning PRD
	s7) the default Matching Board word-count range, is stored as a
	single option, shaped as:

	array(
		'default-number-of-questions' => 10,
		'matching-round-min-words'    => 4,
		'matching-round-max-words'    => 10,
	)

	'default-number-of-questions' is used whenever a [azrcrv-qe] shortcode
	omits its "questions" parameter (see PRD s7.5 / s8.1); for Foreign
	Language Learning quizzes this is the number of rounds, not items
	(Learning PRD s8.1). The two 'matching-round-*-words' values are used
	whenever a [azrcrv-qe] shortcode omits its "matching-min"/"matching-max"
	parameters (Learning PRD s7.1).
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
 * Absolute floor/ceiling for the Matching Board word-count range (Learning
 * PRD s7): at least 2 words are needed to form a match, and 12 is the
 * largest set of matched pairs we commit to a visually-distinct
 * colour/number badge for (Learning PRD s9.2).
 */
const MATCHING_ROUND_MIN_WORDS_FLOOR   = 2;
const MATCHING_ROUND_MAX_WORDS_CEILING = 12;

/**
 * The plugin's built-in default values.
 */
function get_builtin_settings() {
	return array(
		'default-number-of-questions' => 10,
		'matching-round-min-words'    => 4,
		'matching-round-max-words'    => 10,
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

	// Matching Board word-count range (Learning PRD s7). A submitted value
	// below the absolute floor is treated the same as "not submitted" -
	// falls back to the built-in default - rather than being silently
	// clamped up, since a bad max in particular should not be able to
	// disable a stricter floor check the admin may not realise ran.
	$matching_round_min_words = $builtin['matching-round-min-words'];
	if ( isset( $post_data['matching-round-min-words'] ) ) {
		$submitted = absint( $post_data['matching-round-min-words'] );
		if ( $submitted >= MATCHING_ROUND_MIN_WORDS_FLOOR ) {
			$matching_round_min_words = $submitted;
		}
	}

	$matching_round_max_words = $builtin['matching-round-max-words'];
	if ( isset( $post_data['matching-round-max-words'] ) ) {
		$submitted = absint( $post_data['matching-round-max-words'] );
		if ( $submitted >= MATCHING_ROUND_MIN_WORDS_FLOOR ) {
			$matching_round_max_words = min( $submitted, MATCHING_ROUND_MAX_WORDS_CEILING );
		}
	}

	// If the two ended up the wrong way round (e.g. the admin raised the
	// minimum above the current maximum), lower the minimum to match
	// rather than rejecting the whole save (Learning PRD s7).
	if ( $matching_round_min_words > $matching_round_max_words ) {
		$matching_round_min_words = $matching_round_max_words;
	}

	return array(
		'default-number-of-questions' => $default_number_of_questions,
		'matching-round-min-words'    => $matching_round_min_words,
		'matching-round-max-words'    => $matching_round_max_words,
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
