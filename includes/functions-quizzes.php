<?php
/*
	quiz storage functions - each uploaded quiz is stored as a private,
	non-public custom post (QUIZ_POST_TYPE): the quiz name in post_title, the
	quiz type and parsed question/answer items in post meta (PRD s5). The
	text file is parsed once, at upload time; the raw file is never kept on
	disk.

	This file also owns the two admin_post handlers behind the Quizzes tab
	(upload and delete), alongside the functions they call, matching the
	rest of the azurecurve plugin family's habit of keeping a handler next
	to the storage it manipulates rather than in a separate "controller"
	file.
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
 * The two supported quiz types (PRD s2/s6). Kept as a single source of
 * truth so the upload form's <select>, the validation, and the shortcode
 * rendering logic can never drift out of step with one another.
 */
function get_quiz_types() {
	return array(
		'standard'   => __( 'Standard', 'azrcrv-qe' ),
		'vocabulary' => __( 'Foreign Language Vocabulary', 'azrcrv-qe' ),
	);
}

/**
 * Register the private custom post type used to store uploaded quizzes.
 * Not public, no UI of its own, no REST support - reachable only through
 * this plugin's own Quizzes tab (PRD s5).
 */
function register_quiz_post_type() {

	register_post_type(
		QUIZ_POST_TYPE,
		array(
			'labels'          => array(
				'name'          => __( 'Quizzes', 'azrcrv-qe' ),
				'singular_name' => __( 'Quiz', 'azrcrv-qe' ),
			),
			'public'          => false,
			'show_ui'         => false,
			'show_in_menu'    => false,
			'show_in_rest'    => false,
			'query_var'       => false,
			'rewrite'         => false,
			'capability_type' => 'page',
			'hierarchical'    => false,
			'supports'        => array( 'title' ),
		)
	);
}

/**
 * Get every uploaded quiz, ordered by name, for the Quizzes tab list table.
 *
 * @return \WP_Post[]
 */
function get_all_quizzes() {
	return get_posts(
		array(
			'post_type'      => QUIZ_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/**
 * Look up a quiz by name, case-insensitively, as used by the [azrcrv-qe]
 * shortcode's "name" parameter (PRD s8.1) and by the upload
 * uniqueness check (PRD s7.3).
 *
 * @return \WP_Post|null
 */
function get_quiz_by_name( $name ) {

	$name = trim( (string) $name );

	if ( '' === $name ) {
		return null;
	}

	foreach ( get_all_quizzes() as $quiz ) {
		if ( 0 === strcasecmp( $quiz->post_title, $name ) ) {
			return $quiz;
		}
	}

	return null;
}

/**
 * Whether a quiz name is already in use by a different quiz, case
 * insensitively (PRD s7.3/s12.1 - names are globally unique per site).
 */
function quiz_name_exists( $name, $exclude_post_id = 0 ) {

	$existing = get_quiz_by_name( $name );

	if ( null === $existing ) {
		return false;
	}

	return (int) $existing->ID !== (int) $exclude_post_id;
}

/**
 * Get a quiz's quiz type ('standard' or 'vocabulary').
 */
function get_quiz_type( $post_id ) {
	$type = get_post_meta( $post_id, '_azrcrv_qe_type', true );
	return isset( get_quiz_types()[ $type ] ) ? $type : 'standard';
}

/**
 * Get a quiz's selected language key (e.g. 'german'), or an empty string
 * if none is set - either because it predates this feature (base install
 * had no _azrcrv_qe_language meta at all) or because "- None -" was chosen
 * at upload time. Both cases are treated identically: no character button
 * row is shown (see functions-shortcodes.php).
 */
function get_quiz_language( $post_id ) {

	$language = get_post_meta( $post_id, '_azrcrv_qe_language', true );

	// Guard against a stale/unrecognised value (e.g. the language table
	// changing between versions) the same defensive way get_quiz_type()
	// guards against an invalid stored type, just above.
	return isset( get_languages()[ $language ] ) ? $language : '';
}

/**
 * Get a quiz's parsed items, as an array of array( 'q' => ..., 'a' => ... )
 * pairs, decoded from the JSON blob saved at upload time.
 */
function get_quiz_items( $post_id ) {

	$raw = get_post_meta( $post_id, '_azrcrv_qe_items', true );

	if ( empty( $raw ) ) {
		return array();
	}

	$items = json_decode( $raw, true );

	return is_array( $items ) ? $items : array();
}

/**
 * Parse raw text-file quiz content into an array of item pairs (PRD s6).
 *
 * Each non-blank line must contain exactly one circumflex ("^"), separating
 * a non-empty question from a non-empty answer. Returns either:
 *   array( 'items' => array( array( 'q' => ..., 'a' => ... ), ... ) )
 * or, on validation failure:
 *   array( 'error' => <message key for render_admin_notice()>, 'line_number' => ... )
 *
 * Two distinct error keys are used for the two distinct ways a line can be
 * invalid, rather than one generic "bad line" message for both: a line
 * with the wrong number of circumflexes altogether ('quiz-file-wrong-
 * caret-count') is a different, more obvious mistake than a line that has
 * exactly one circumflex but is missing the question or the answer on one
 * side of it ('quiz-file-empty-field') - the latter is easy to miss when
 * manually checking a file (e.g. counting circumflexes, which will match
 * the line count even when a translation was simply never typed in), so
 * conflating the two into one message ("must contain exactly one ^") reads
 * as wrong/confusing when the actual problem is an empty field next to an
 * otherwise-correctly-placed circumflex.
 *
 * @return array
 */
function parse_quiz_csv( $raw_content ) {

	if ( ! mb_check_encoding( $raw_content, 'UTF-8' ) ) {
		return array( 'error' => 'quiz-file-not-utf8' );
	}

	// Normalise line endings so Windows/Mac-authored files split correctly.
	$normalised = str_replace( array( "\r\n", "\r" ), "\n", $raw_content );
	$lines      = explode( "\n", $normalised );

	$items = array();

	foreach ( $lines as $line_number => $line ) {

		$line = trim( $line );

		if ( '' === $line ) {
			continue;
		}

		if ( 1 !== substr_count( $line, '^' ) ) {
			return array(
				'error'       => 'quiz-file-wrong-caret-count',
				'line_number' => $line_number + 1,
			);
		}

		list( $question, $answer ) = explode( '^', $line, 2 );

		$question = trim( $question );
		$answer   = trim( $answer );

		if ( '' === $question || '' === $answer ) {
			return array(
				'error'       => 'quiz-file-empty-field',
				'line_number' => $line_number + 1,
			);
		}

		$items[] = array(
			'q' => $question,
			'a' => $answer,
		);
	}

	if ( empty( $items ) ) {
		return array( 'error' => 'quiz-file-empty' );
	}

	return array( 'items' => $items );
}

/**
 * The upload form's fields are re-populated after a failed upload (PRD-
 * equivalent addition, not in the original PRD: on any validation failure,
 * everything except the file itself - which browsers never allow a page to
 * refill for security reasons - is carried across the redirect via a
 * short-lived, per-user transient, so the admin doesn't have to retype the
 * name/type/language after fixing whatever caused the failure.
 */
function get_quiz_upload_retry_transient_key() {
	return PLUGIN_UNDERSCORE . '_upload_retry_' . get_current_user_id();
}

/**
 * Save the submitted name/type/language ahead of a failure redirect.
 */
function save_quiz_upload_retry_data( $name, $type, $language ) {
	set_transient(
		get_quiz_upload_retry_transient_key(),
		array(
			'name'     => $name,
			'type'     => $type,
			'language' => $language,
		),
		MINUTE_IN_SECONDS
	);
}

/**
 * Read back (and clear) the retry data for the upload form to pre-fill
 * itself with (includes/tab-quizzes.php). Cleared immediately on read so a
 * simple page refresh afterwards doesn't keep re-populating stale values.
 */
function get_and_clear_quiz_upload_retry_data() {

	$key  = get_quiz_upload_retry_transient_key();
	$data = get_transient( $key );

	delete_transient( $key );

	if ( ! is_array( $data ) ) {
		$data = array();
	}

	return wp_parse_args(
		$data,
		array(
			'name'     => '',
			'type'     => '',
			'language' => '',
		)
	);
}

/**
 * Handle the "Upload Quiz" form on the Quizzes tab.
 */
function handle_upload_quiz() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-qe' ) );
	}

	// Parsed ahead of the nonce check (which merely protects the action
	// itself, not read access to $_POST) so that even a failed/expired
	// nonce can still have the submitted values carried back to the form -
	// see save_quiz_upload_retry_data() above.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified immediately below; these are read-only until then.
	$name = isset( $_POST['quiz-name'] ) ? sanitize_text_field( wp_unslash( $_POST['quiz-name'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified immediately below; these are read-only until then.
	$type = isset( $_POST['quiz-type'] ) ? sanitize_key( wp_unslash( $_POST['quiz-type'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified immediately below; these are read-only until then.
	$language = isset( $_POST['quiz-language'] ) ? sanitize_key( wp_unslash( $_POST['quiz-language'] ) ) : '';

	// An unrecognised value (including the "- None -" option's empty
	// value) is silently treated as "no language selected" - the same
	// defensive posture already used for quiz-type below, rather than a
	// hard validation error, since "no language" is itself a valid choice
	// (PRD-language-character-buttons s6.1).
	if ( ! isset( get_languages()[ $language ] ) ) {
		$language = '';
	}

	// Every failure exit from here on carries the submitted name/type/
	// language back to the form (PRD-equivalent addition, see above) before
	// redirecting - only the file itself is never carried back, since no
	// browser allows a page to programmatically pre-fill a file input. An
	// optional $extra_args is passed straight through to
	// redirect_with_message() - used for the two file-parsing errors that
	// include a line number.
	$fail = function ( $message_key, $extra_args = array() ) use ( $name, $type, $language ) {
		save_quiz_upload_retry_data( $name, $type, $language );
		redirect_with_message( $message_key, $extra_args );
	};

	if ( ! isset( $_POST[ PLUGIN_HYPHEN . '-nonce' ] ) || ! check_admin_referer( PLUGIN_HYPHEN . '-upload-quiz', PLUGIN_HYPHEN . '-nonce' ) ) {
		$fail( 'invalid-nonce' );
	}

	if ( '' === $name ) {
		$fail( 'quiz-name-missing' );
	}

	if ( ! isset( get_quiz_types()[ $type ] ) ) {
		$fail( 'quiz-type-invalid' );
	}

	if ( quiz_name_exists( $name ) ) {
		$fail( 'quiz-name-in-use' );
	}

	if ( empty( $_FILES['quiz-file']['name'] ) ) {
		$fail( 'quiz-file-missing' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above; $_FILES has no equivalent unslash helper.
	$file = $_FILES['quiz-file'];

	if ( UPLOAD_ERR_OK !== $file['error'] ) {
		$fail( 'quiz-file-upload-error' );
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_file_get_contents -- reading the PHP upload temp file directly; the file is never moved into the uploads directory (PRD s7.3 step 3), so WP_Filesystem's remote-stream abstraction buys nothing here.
	$raw_content = file_get_contents( $file['tmp_name'] );

	if ( false === $raw_content ) {
		$fail( 'quiz-file-upload-error' );
	}

	$parsed = parse_quiz_csv( $raw_content );

	if ( isset( $parsed['error'] ) ) {
		$extra_args = isset( $parsed['line_number'] ) ? array( PLUGIN_HYPHEN . '-line' => $parsed['line_number'] ) : array();
		$fail( $parsed['error'], $extra_args );
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => QUIZ_POST_TYPE,
			'post_status' => 'publish',
			'post_title'  => $name,
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		$fail( 'quiz-file-upload-error' );
	}

	// WordPress's update_post_meta() (via update_metadata() in WP core)
	// unconditionally calls wp_unslash() on the value it's given, since its
	// API contract assumes the value is already "slashed" the way raw
	// $_POST data is. Every value below is data we computed ourselves, not
	// slashed $_POST data, so each is wrapped in wp_slash() first, to
	// exactly cancel out that internal unslash. Without this, any literal
	// backslash in the value - such as the \uXXXX escape sequences
	// wp_json_encode() produces for non-ASCII characters - gets silently
	// stripped, corrupting stored answers (e.g. "hören" becoming
	// "hu00f6ren"). This is why items in particular must be wrapped: type
	// and language are plain slugs that never contain a backslash, so
	// wrapping them is a defensive no-op rather than a fix for an observed
	// problem, but doing it uniformly matches WordPress's own documented
	// API contract for update_post_meta() rather than relying on today's
	// values happening not to need it.
	update_post_meta( $post_id, '_azrcrv_qe_type', wp_slash( $type ) );
	update_post_meta( $post_id, '_azrcrv_qe_language', wp_slash( $language ) );
	update_post_meta( $post_id, '_azrcrv_qe_items', wp_slash( wp_json_encode( $parsed['items'] ) ) );
	update_post_meta( $post_id, '_azrcrv_qe_source_filename', wp_slash( sanitize_file_name( $file['name'] ) ) );

	// Clear any leftover retry data from a previous failed attempt, so a
	// subsequent upload doesn't get pre-filled with stale values.
	delete_transient( get_quiz_upload_retry_transient_key() );

	redirect_with_message( 'quiz-uploaded' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_upload_quiz', __NAMESPACE__ . '\\handle_upload_quiz' );

/**
 * Handle the "Delete" action on the Quizzes tab's list table.
 */
function handle_delete_quiz() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-qe' ) );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified immediately below via check_admin_referer().
	$post_id = isset( $_GET['quiz_id'] ) ? absint( wp_unslash( $_GET['quiz_id'] ) ) : 0;

	if ( ! isset( $_GET[ PLUGIN_HYPHEN . '-nonce' ] ) || ! check_admin_referer( PLUGIN_HYPHEN . '-delete-quiz-' . $post_id, PLUGIN_HYPHEN . '-nonce' ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	$quiz = get_post( $post_id );

	if ( ! $quiz || QUIZ_POST_TYPE !== $quiz->post_type ) {
		redirect_with_message( 'quiz-not-found' );
	}

	// Force-delete, no trash - a deleted quiz's content has no reason to
	// linger (PRD s7.4).
	wp_delete_post( $post_id, true );

	redirect_with_message( 'quiz-deleted' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_delete_quiz', __NAMESPACE__ . '\\handle_delete_quiz' );
