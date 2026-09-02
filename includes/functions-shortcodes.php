<?php
/*
	[azrcrv-qe] shortcode - selects and randomises the item set for one
	attempt (PRD s8.1/s8.2), then emits a container plus an inline JSON
	payload for assets/js/quiz.js to run entirely client-side (PRD s8.3).

	Grading happens in the browser, so - as called out explicitly in the PRD
	(s8.2) and in the Instructions tab - the correct answers for the
	selected items are necessarily present in the page source while an
	attempt is in progress. This is an accepted trade-off for a simple,
	dependency-free front end and is not intended for anti-cheat/high-stakes
	assessment use.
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

add_shortcode( PLUGIN_HYPHEN, __NAMESPACE__ . '\\render_quiz_shortcode' );

/**
 * Fisher-Yates shuffle using wp_rand(), rather than PHP's seedable
 * shuffle(), for parity with the rest of the azurecurve family's avoidance
 * of non-cryptographic RNG where a WP-native equivalent exists (PRD s8.2).
 */
function shuffle_array( array $items ) {

	for ( $i = count( $items ) - 1; $i > 0; $i-- ) {
		$j = wp_rand( 0, $i );

		$temp        = $items[ $i ];
		$items[ $i ] = $items[ $j ];
		$items[ $j ] = $temp;
	}

	return $items;
}

/**
 * Resolve the "questions" shortcode parameter against the site default
 * (PRD s7.5/s8.1). A missing, non-numeric, or zero value falls back to the
 * default; a value larger than the quiz's own item count is left as-is
 * here and capped later, once the quiz's total is known.
 */
function resolve_requested_question_count( $atts ) {

	if ( isset( $atts['questions'] ) && is_numeric( $atts['questions'] ) && (int) $atts['questions'] > 0 ) {
		return (int) $atts['questions'];
	}

	$settings = get_settings();

	return (int) $settings['default-number-of-questions'];
}

/**
 * Build the finalised, ordered, per-item-directioned item set for one
 * attempt (PRD s8.2): shuffle, take the first N, and - for vocabulary
 * quizzes - randomise each selected item's direction independently.
 */
function build_attempt_items( $all_items, $quiz_type, $requested_count ) {

	$count = min( $requested_count, count( $all_items ) );

	$selected = array_slice( shuffle_array( $all_items ), 0, $count );

	$attempt_items = array();

	foreach ( $selected as $item ) {

		$reversed = false;

		if ( 'vocabulary' === $quiz_type ) {
			$reversed = ( 1 === wp_rand( 0, 1 ) );
		}

		$attempt_items[] = array(
			'prompt' => $reversed ? $item['a'] : $item['q'],
			'answer' => $reversed ? $item['q'] : $item['a'],
		);
	}

	return $attempt_items;
}

/**
 * Build the "Quiz not found." front-end notice (PRD s8.6). Administrators
 * additionally see the looked-up name, to ease debugging a typo'd
 * shortcode; visitors without that capability see the bare notice only -
 * deliberately, so no existing quiz names are ever enumerated for them
 * (PRD s12.3).
 */
function render_quiz_not_found_notice( $looked_up_name ) {

	if ( current_user_can( 'manage_options' ) ) {
		return '<p class="azrcrv-qe-notice">' .
			sprintf(
				/* translators: %s: the quiz name that was looked up. */
				esc_html__( 'Quiz not found: "%s".', 'azrcrv-qe' ),
				esc_html( $looked_up_name )
			) .
			'</p>';
	}

	return '<p class="azrcrv-qe-notice">' . esc_html__( 'Quiz not found.', 'azrcrv-qe' ) . '</p>';
}

/**
 * Render the [azrcrv-qe name="..." questions="..."] shortcode.
 */
function render_quiz_shortcode( $atts ) {

	$atts = shortcode_atts(
		array(
			'name'      => '',
			'questions' => '',
		),
		$atts,
		PLUGIN_HYPHEN
	);

	$quiz = get_quiz_by_name( $atts['name'] );

	if ( null === $quiz ) {
		return render_quiz_not_found_notice( $atts['name'] );
	}

	$quiz_type = get_quiz_type( $quiz->ID );
	$all_items = get_quiz_items( $quiz->ID );

	// Guarded even though upload validation (PRD s6) should make this
	// unreachable in practice, e.g. if a quiz's postmeta was hand-edited or
	// corrupted directly in the database.
	if ( empty( $all_items ) ) {
		return render_quiz_not_found_notice( $atts['name'] );
	}

	$requested_count = resolve_requested_question_count( $atts );
	$attempt_items   = build_attempt_items( $all_items, $quiz_type, $requested_count );

	// The quiz's own language setting (PRD-language-character-buttons s5) -
	// not a shortcode parameter - is the sole source of which characters,
	// if any, are offered; applies identically to both quiz types.
	$quiz_language   = get_quiz_language( $quiz->ID );
	$character_pairs = '' !== $quiz_language ? get_language_pairs( $quiz_language ) : array();

	// Flag that the front-end assets are needed on this page load, so
	// enqueue_frontend_assets() (functions-scripts.php) only loads
	// quiz.css/quiz.js when a shortcode is actually present, rather than on
	// every page site-wide.
	mark_frontend_assets_needed();

	$attempt_id = 'azrcrv-qe-' . wp_unique_id();

	$payload = array(
		'type'            => $quiz_type,
		'items'           => $attempt_items,
		'characterPairs'  => $character_pairs,
		'i18n'            => array(
			'submit'        => __( 'Submit', 'azrcrv-qe' ),
			'next'          => __( 'Next', 'azrcrv-qe' ),
			/* translators: 1: number correct, 2: number of questions asked. */
			'scoreLine'     => __( 'You scored %1$d / %2$d.', 'azrcrv-qe' ),
			'yourAnswer'    => __( 'Your answer', 'azrcrv-qe' ),
			'correctAnswer' => __( 'Correct answer', 'azrcrv-qe' ),
			/* translators: %s: the character that will be inserted. */
			'insertChar'    => __( 'Insert %s', 'azrcrv-qe' ),
			'shift'         => __( 'Shift', 'azrcrv-qe' ),
			'tryAgain'      => __( 'Try Again', 'azrcrv-qe' ),
			'newQuiz'       => __( 'New Quiz', 'azrcrv-qe' ),
		),
	);

	ob_start();
	?>
	<div id="<?php echo esc_attr( $attempt_id ); ?>" class="azrcrv-qe-quiz" data-azrcrv-qe-quiz="1">
		<script type="application/json" class="azrcrv-qe-quiz-data">
			<?php echo wp_json_encode( $payload ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode() output placed inside a script tag, not HTML attribute/body context. ?>
		</script>
		<div class="azrcrv-qe-quiz-body"></div>
	</div>
	<?php
	return ob_get_clean();
}
