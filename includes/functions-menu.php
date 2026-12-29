<?php
/*
	menu functions - admin menu registration, admin page rendering, and the
	shared notice/redirect helpers used by every admin_post handler in this
	plugin (quiz upload, quiz delete, settings save - see
	functions-quizzes.php and functions-settings.php).

	Like Shortcodes in Comments, this plugin is deliberately reachable only
	via the shared azurecurve cross-plugin menu (registered in
	azurecurve-menu-display.php), not its own top-level ClassicPress admin
	menu page.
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
 * Add settings link on the Plugins list page.
 */
function add_plugin_action_link( $links, $file ) {

	$this_plugin = PLUGIN_SLUG . '/' . PLUGIN_SLUG . '.php';

	if ( $file === $this_plugin ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=' . PLUGIN_HYPHEN ) ) . '"><img src="' . esc_url( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-top: 2px; margin-right: -5px; height: 16px; width: 16px;" alt="azurecurve" />' . esc_html__( 'Settings', 'azrcrv-qe' ) . '</a>';
		array_unshift( $links, $settings_link );
	}

	return $links;
}

/**
 * Add this plugin's entry under the shared azurecurve cross-plugin menu.
 */
function create_admin_menu() {

	add_submenu_page(
		'azrcrv-plugin-menu',
		esc_html__( 'Quiz Engine', 'azrcrv-qe' ),
		esc_html__( 'Quiz Engine', 'azrcrv-qe' ),
		'manage_options',
		PLUGIN_HYPHEN,
		__NAMESPACE__ . '\\display_admin_page'
	);
}

/**
 * Render the admin page (Quizzes/Settings/Instructions/Other Plugins, in
 * tabs - see tabs-output.php).
 */
function display_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'azrcrv-qe' ) );
	}

	echo '<div class="wrap ' . esc_attr( PLUGIN_HYPHEN ) . '-wrap">';
	echo '<h1>';
		echo '<a href="' . esc_url_raw( DEVELOPER_RAW_LINK ) . esc_attr( PLUGIN_SHORT_SLUG ) . '/"><img src="' . esc_url_raw( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-right: 6px; height: 20px; width: 20px;" alt="' . esc_attr( DEVELOPER_NAME ) . '" /></a>';
		echo esc_html( get_admin_page_title() );
	echo '</h1>';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag, not a state-changing action.
	if ( isset( $_GET[ PLUGIN_HYPHEN . '-message' ] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$message_key = sanitize_key( wp_unslash( $_GET[ PLUGIN_HYPHEN . '-message' ] ) );
		render_admin_notice( $message_key );
	}

	require_once __DIR__ . '/tabs-output.php';

	echo '</div>';
}

/**
 * Show a dismissible admin notice for a given message key, set via a
 * redirect query arg after an upload/delete/save action.
 */
function render_admin_notice( $message_key ) {

	$messages = array(
		'settings-saved'            => array( 'success', __( 'Settings saved.', 'azrcrv-qe' ) ),
		'quiz-uploaded'              => array( 'success', __( 'Quiz uploaded.', 'azrcrv-qe' ) ),
		'quiz-deleted'               => array( 'success', __( 'Quiz deleted.', 'azrcrv-qe' ) ),
		'invalid-nonce'              => array( 'error', __( 'Security check failed - please try again.', 'azrcrv-qe' ) ),
		'quiz-name-missing'          => array( 'error', __( 'Please enter a name for the quiz.', 'azrcrv-qe' ) ),
		'quiz-name-in-use'           => array( 'error', __( 'A quiz with that name already exists - please choose a different name.', 'azrcrv-qe' ) ),
		'quiz-type-invalid'          => array( 'error', __( 'Please choose a valid quiz type.', 'azrcrv-qe' ) ),
		'quiz-replaced' => array( 'success', __( 'Quiz replaced.', 'azrcrv-qe' ) ),
		'quiz-file-insufficient-distinct-items' => array( 'error', __( 'The quiz has insufficient distinct pairs for a learning round.', 'azrcrv-qe' ) ),
		'quiz-storage-error' => array( 'error', __( 'The quiz could not be saved or deleted.', 'azrcrv-qe' ) ),
		'quiz-file-invalid-content' => array( 'error', __( 'The file contains invalid control characters.', 'azrcrv-qe' ) ),
		'quiz-file-invalid-upload' => array( 'error', __( 'Choose a TXT or CSV file no larger than 2 MiB.', 'azrcrv-qe' ) ),
		'quiz-file-missing'          => array( 'error', __( 'Please choose a text file to upload.', 'azrcrv-qe' ) ),
		'quiz-file-upload-error'     => array( 'error', __( 'The file could not be uploaded - please try again.', 'azrcrv-qe' ) ),
		'quiz-file-not-utf8'         => array( 'error', __( 'The uploaded file is not valid UTF-8 text.', 'azrcrv-qe' ) ),
		'quiz-file-empty'            => array( 'error', __( 'The uploaded file contains no items.', 'azrcrv-qe' ) ),
		// These two are deliberately separate messages, not one generic
		// "bad line" message, since they're different mistakes: the first
		// is a genuinely missing or doubled-up separator, the second is a
		// line with exactly one separator but a blank question or answer
		// on one side of it - easy to miss when checking a file by eye or
		// by counting separators, since the separator itself is present
		// and correctly placed.
		'quiz-file-wrong-caret-count' => array( 'error', __( 'The uploaded file could not be parsed.', 'azrcrv-qe' ) ),
		'quiz-file-empty-field'       => array( 'error', __( 'The uploaded file could not be parsed.', 'azrcrv-qe' ) ),
		// Learning PRD s6.1 - a separate message from 'quiz-file-empty',
		// since the file did parse successfully; it simply doesn't have
		// enough items for this specific quiz type's Word Match round.
		'quiz-file-insufficient-items-for-learning-type' => array(
			'error',
			sprintf(
				/* translators: %d: the minimum number of items required. */
				__( 'A Foreign Language Learning quiz needs at least %d question/answer pairs.', 'azrcrv-qe' ),
				LEARNING_TYPE_MINIMUM_ITEMS
			),
		),
		'quiz-not-found'             => array( 'error', __( 'That quiz could not be found - it may already have been deleted.', 'azrcrv-qe' ) ),
	);

	if ( ! isset( $messages[ $message_key ] ) ) {
		return;
	}

	list( $type, $text ) = $messages[ $message_key ];

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag, not a state-changing action.
	$line_number = isset( $_GET[ PLUGIN_HYPHEN . '-line' ] ) ? absint( wp_unslash( $_GET[ PLUGIN_HYPHEN . '-line' ] ) ) : 0;

	if ( $line_number > 0 && 'quiz-file-wrong-caret-count' === $message_key ) {
		$text = sprintf(
			/* translators: %d: the line number in the uploaded file. */
			__( 'Line %d does not contain exactly one ^ separating a question from an answer.', 'azrcrv-qe' ),
			$line_number
		);
	} elseif ( $line_number > 0 && 'quiz-file-empty-field' === $message_key ) {
		$text = sprintf(
			/* translators: %d: the line number in the uploaded file. */
			__( 'Line %d has a ^ in the right place, but the question or the answer on one side of it is blank.', 'azrcrv-qe' ),
			$line_number
		);
	}

	$css_class = 'success' === $type ? 'notice-success' : 'notice-error';

	echo '<div class="notice ' . esc_attr( $css_class ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
}

/**
 * Build a redirect URL back to the admin page with a status message.
 */
function redirect_with_message( $message_key, $extra_args = array() ) {
	$args = array_merge(
		array(
			'page'                      => PLUGIN_HYPHEN,
			PLUGIN_HYPHEN . '-message' => $message_key,
		),
		$extra_args
	);
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}
