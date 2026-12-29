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

	Foreign Language Learning quizzes (Learning PRD s8) take a different
	path through this file: instead of a flat list of prompt/answer items,
	build_learning_rounds() below builds a sequence of *rounds* (Word Match
	or Matching Board), and "questions" is resolved as a round count, not
	an item count. See render_quiz_shortcode()'s branch on $quiz_type.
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
 * Resolve the Matching Board word-count range for a Foreign Language
 * Learning attempt (Learning PRD s7.1): the shortcode's own "matching-min"/
 * "matching-max" attributes, falling back to the site-wide settings for
 * whichever one is missing or invalid - exactly the same override
 * relationship "questions" already has with "default-number-of-questions".
 *
 * A submitted value below the absolute floor is ignored (falls back to the
 * setting) rather than being clamped up, matching
 * sanitize_settings_from_post()'s treatment of the same floor.
 *
 * @return array( $min_words, $max_words )
 */
function resolve_matching_word_range( $atts, $settings ) {

	$min_words = $settings['matching-round-min-words'];
	if ( isset( $atts['matching-min'] ) && is_numeric( $atts['matching-min'] ) && (int) $atts['matching-min'] >= MATCHING_ROUND_MIN_WORDS_FLOOR ) {
		$min_words = (int) $atts['matching-min'];
	}

	$max_words = $settings['matching-round-max-words'];
	if ( isset( $atts['matching-max'] ) && is_numeric( $atts['matching-max'] ) && (int) $atts['matching-max'] >= MATCHING_ROUND_MIN_WORDS_FLOOR ) {
		$max_words = min( (int) $atts['matching-max'], MATCHING_ROUND_MAX_WORDS_CEILING );
	}

	// As with the site-wide settings, a shortcode ending up with min > max
	// (e.g. matching-min="10" matching-max="4") lowers the minimum to
	// match, rather than erroring the whole shortcode out.
	if ( $min_words > $max_words ) {
		$min_words = $max_words;
	}

	return array( $min_words, $max_words );
}

/**
 * Pick up to $count distractor texts for a Word Match round (Learning PRD
 * s9.4): drawn from the quiz's full item bank, from the same side ('q' or
 * 'a') as the correct answer, excluding the correct item itself (by index,
 * so a duplicate q/a pair elsewhere in the quiz isn't excluded by
 * accident) and de-duplicated against the correct text case-insensitively,
 * so the same word never appears twice among the four options.
 *
 * May return fewer than $count texts if the quiz doesn't have enough
 * distinct, non-matching text on that side - an edge case only reachable
 * with duplicate/near-duplicate content, not through normal use given the
 * upload-time minimum of LEARNING_TYPE_MINIMUM_ITEMS (s6.1).
 */
function comparison_key( $text ) {
	$text = trim( $text );
	if ( class_exists( '\Normalizer' ) ) {
		$text = \Normalizer::normalize( $text, \Normalizer::FORM_C ) ?: $text;
	}
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
}

function pick_distractors( $all_items, $exclude_index, $side, $correct_text, $count ) {
	$other = 'q' === $side ? 'a' : 'q';
	$prompt = comparison_key( $all_items[ $exclude_index ][ $other ] );
	$excluded = array( comparison_key( $correct_text ) => true );
	foreach ( $all_items as $item ) {
		if ( comparison_key( $item[ $other ] ) === $prompt ) {
			$excluded[ comparison_key( $item[ $side ] ) ] = true;
		}
	}
	$pool = array();
	foreach ( $all_items as $item ) {
		$key = comparison_key( $item[ $side ] );
		if ( ! isset( $excluded[ $key ] ) ) {
			$pool[ $key ] = $item[ $side ];
		}
	}
	return array_slice( shuffle_array( array_values( $pool ) ), 0, $count );
}

/**
 * Build one Matching Board round's payload (Learning PRD s9.2/s10): two
 * independently-shuffled columns, linked by a shared numeric id per pair,
 * so the front end never has to re-derive which cells belong together.
 */
function build_matching_round_payload( $pairs ) {

	$left  = array();
	$right = array();

	foreach ( array_values( $pairs ) as $pair_id => $pair ) {
		$left[]  = array(
			'id'   => $pair_id,
			'text' => $pair['q'],
		);
		$right[] = array(
			'id'   => $pair_id,
			'text' => $pair['a'],
		);
	}

	return array(
		'kind'  => 'matching-board',
		'left'  => shuffle_array( $left ),
		'right' => shuffle_array( $right ),
	);
}

/**
 * Build one Word Match round's payload (Learning PRD s9.1/s9.4): a random
 * direction for the prompt (exactly like a Vocabulary item's direction),
 * plus 3 distractors alongside the correct answer, all four in random
 * order.
 */
function build_word_match_round_payload( $all_items, $item_index ) {

	$item = $all_items[ $item_index ];

	foreach ( shuffle_array( array( true, false ) ) as $reversed ) {
		$prompt = $reversed ? $item['a'] : $item['q'];
		$correct = $reversed ? $item['q'] : $item['a'];
		$side = $reversed ? 'q' : 'a';
		$distractors = pick_distractors( $all_items, $item_index, $side, $correct, 3 );
		if ( count( $distractors ) === 3 ) { break; }
	}
	if ( count( $distractors ) !== 3 ) { return null; }

	$options = shuffle_array( array_merge( array( $correct ), $distractors ) );

	return array(
		'kind'    => 'word-match',
		'prompt'  => $prompt,
		'correct' => $correct,
		'options' => $options,
	);
}

/**
 * Build the sequence of rounds for a Foreign Language Learning attempt
 * (Learning PRD s8.3): each of up to $requested_rounds rounds is
 * independently, randomly either a Word Match (consumes 1 word) or a
 * Matching Board (consumes a random count between $min_words and
 * $max_words, capped to whatever's left). Words are drawn without
 * replacement across the whole attempt (s8.2); if the pool runs out
 * before $requested_rounds rounds have been built, the attempt simply
 * ends there with fewer rounds than requested (s8.4) - not an error.
 *
 * @return array List of round payloads, each already in the shape
 *               assets/js/quiz.js expects (see build_word_match_round_payload()
 *               / build_matching_round_payload()).
 */
function build_learning_rounds( $all_items, $requested_rounds, $min_words, $max_words ) {

	$queue  = shuffle_array( array_keys( $all_items ) );
	$rounds = array();
	$links = $reverse_links = array();
	foreach ( $all_items as $item ) {
		$q = comparison_key( $item['q'] ); $a = comparison_key( $item['a'] );
		$links[$q][$a] = true; $reverse_links[$a][$q] = true;
	}

	while ( $queue && count( $rounds ) < $requested_rounds ) {
		$picked = array();
		$left = $right = array();
		$target = wp_rand( $min_words, $max_words );
		foreach ( $queue as $index ) {
			$item = $all_items[ $index ];
			$q = comparison_key( $item['q'] );
			$a = comparison_key( $item['a'] );
			if ( isset( $left[$q] ) || isset( $right[$a] ) ) { continue; }
			// Exclude cross-pairs that would also be valid translations.
			if ( array_intersect_key( $links[$q], $right ) || array_intersect_key( $reverse_links[$a], $left ) ) { continue; }
			$picked[] = $index;
			$left[$q] = $right[$a] = true;
			if ( count( $picked ) >= $target ) { break; }
		}
		$board = count( $picked ) >= $min_words;
		$word = null;
		if ( ! $board || wp_rand( 0, 1 ) === 0 ) {
			foreach ( $queue as $index ) {
				$word = build_word_match_round_payload( $all_items, $index );
				if ( $word ) { break; }
			}
		}
		if ( $word ) {
			$rounds[] = $word;
			$queue = array_values( array_diff( $queue, array( $index ) ) );
		} elseif ( $board ) {
			$rounds[] = build_matching_round_payload( array_map( function ( $i ) use ( $all_items ) { return $all_items[$i]; }, $picked ) );
			$queue = array_values( array_diff( $queue, $picked ) );
		} else { break; }
	}

	return $rounds;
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
 * Render the shared front-end container markup - an empty body plus an
 * embedded JSON payload - for any quiz type. Also marks the front-end
 * assets as needed on this page load (functions-scripts.php).
 */
function render_quiz_container( $payload, $atts ) {
	$config = base64_encode( wp_json_encode( $atts ) );
	$signature = hash_hmac( 'sha256', $config, wp_salt( 'auth' ) );

	mark_frontend_assets_needed();

	$attempt_id = 'azrcrv-qe-' . wp_unique_id();

	ob_start();
	?>
	<div id="<?php echo esc_attr( $attempt_id ); ?>" class="azrcrv-qe-quiz" data-azrcrv-qe-quiz="1" data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-config="<?php echo esc_attr( $config ); ?>" data-signature="<?php echo esc_attr( $signature ); ?>">
		<script type="application/json" class="azrcrv-qe-quiz-data">
			<?php echo wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode() output placed inside a script tag, not HTML attribute/body context. ?>
		</script>
		<div class="azrcrv-qe-quiz-body"></div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Render the [azrcrv-qe name="..." questions="..."] shortcode for a
 * Standard or Vocabulary quiz - the original, typed-answer item flow (PRD
 * s8.1-s8.5).
 */
function render_typed_answer_quiz( $quiz, $quiz_type, $all_items, $atts ) {

	$requested_count = resolve_requested_question_count( $atts );
	$attempt_items   = build_attempt_items( $all_items, $quiz_type, $requested_count );

	// The quiz's own language setting (PRD-language-character-buttons s5) -
	// not a shortcode parameter - is the sole source of which characters,
	// if any, are offered; applies identically to both typed-answer quiz
	// types (Learning quizzes never reach this function - see
	// render_quiz_shortcode()).
	$quiz_language   = get_quiz_language( $quiz->ID );
	$character_pairs = '' !== $quiz_language ? get_language_pairs( $quiz_language ) : array();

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

	return render_quiz_container( $payload, $atts );
}

/**
 * Render the [azrcrv-qe name="..." questions="..." matching-min="..."
 * matching-max="..."] shortcode for a Foreign Language Learning quiz
 * (Learning PRD s8): builds a sequence of rounds instead of a flat item
 * list, and never offers the typed-answer character row (Learning PRD s5).
 */
function render_learning_quiz( $all_items, $atts ) {

	$requested_rounds        = resolve_requested_question_count( $atts );
	$settings                = get_settings();
	list( $min_words, $max_words ) = resolve_matching_word_range( $atts, $settings );

	$rounds = build_learning_rounds( $all_items, $requested_rounds, $min_words, $max_words );

	// Guarded even though the upload-time minimum-item check (Learning PRD
	// s6.1) should make an entirely-empty round list unreachable in
	// practice.
	if ( empty( $rounds ) ) {
		return render_quiz_not_found_notice( $atts['name'] );
	}

	$payload = array(
		'type'           => 'learning',
		'rounds'         => $rounds,
		'characterPairs' => array(),
		'i18n'           => array(
			'newQuiz'         => __( 'New Quiz', 'azrcrv-qe' ),
			'correct' => __( 'Correct', 'azrcrv-qe' ),
			'incorrect' => __( 'Incorrect', 'azrcrv-qe' ),
			'completeMessage' => __( "Nice work - you've completed this quiz!", 'azrcrv-qe' ),
		),
	);

	return render_quiz_container( $payload, $atts );
}

/**
 * Render the [azrcrv-qe name="..." questions="..."] shortcode. "questions"
 * means total items for Standard/Vocabulary quizzes, but total *rounds*
 * for Foreign Language Learning quizzes (Learning PRD s8.1) - the two
 * "matching-*" attributes only apply to, and are only read for, the
 * latter.
 */
function render_quiz_shortcode( $atts ) {

	$atts = shortcode_atts(
		array(
			'name'         => '',
			'questions'    => '',
			'matching-min' => '',
			'matching-max' => '',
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

	if ( 'learning' === $quiz_type ) {
		return render_learning_quiz( $all_items, $atts );
	}

	return render_typed_answer_quiz( $quiz, $quiz_type, $all_items, $atts );
}

/** Generate a fresh attempt from a signed shortcode configuration. */
function fresh_quiz_attempt() {
	$config = isset( $_POST['config'] ) && is_string( $_POST['config'] ) ? wp_unslash( $_POST['config'] ) : '';
	$signature = isset( $_POST['signature'] ) && is_string( $_POST['signature'] ) ? wp_unslash( $_POST['signature'] ) : '';
	if ( strlen( $config ) > 8192 || ! hash_equals( hash_hmac( 'sha256', $config, wp_salt( 'auth' ) ), $signature ) ) {
		wp_send_json_error( null, 403 );
	}
	$atts = json_decode( base64_decode( $config, true ), true );
	if ( ! is_array( $atts ) ) { wp_send_json_error( null, 400 ); }
	nocache_headers();
	wp_send_json_success( render_quiz_shortcode( $atts ) );
}
add_action( 'wp_ajax_azrcrv_qe_attempt', __NAMESPACE__ . '\\fresh_quiz_attempt' );
add_action( 'wp_ajax_nopriv_azrcrv_qe_attempt', __NAMESPACE__ . '\\fresh_quiz_attempt' );
