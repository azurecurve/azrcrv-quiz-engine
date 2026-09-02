/**
 * Front-end quiz attempt runner (PRD s8.3).
 *
 * Each [azrcrv-qe] shortcode renders one .azrcrv-qe-quiz container with an
 * embedded JSON payload (the finalised, already-randomised item set for
 * this attempt - selection/direction randomisation both happen server-side
 * in functions-shortcodes.php). This script asks each item in turn, then
 * grades and renders the results screen entirely in the browser: no data
 * is sent back to the server (see the PRD's note on this trade-off).
 *
 * Deliberately vanilla JS, no build step, no dependencies - matching the
 * rest of the azurecurve plugin family's admin-standard.js.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	'use strict';

	var quizzes = document.querySelectorAll( '.azrcrv-qe-quiz[data-azrcrv-qe-quiz]' );

	quizzes.forEach( initQuiz );

	/**
	 * Normalise a typed/model answer for comparison: trimmed, lower-cased.
	 * Exact-match grading only (PRD s8.3) - no accent-insensitivity or
	 * fuzzy matching in v1.0.0.
	 */
	function normalise( value ) {
		return String( value || '' ).trim().toLowerCase();
	}

	/**
	 * Boot one quiz container: parse its embedded JSON payload and start
	 * asking its first item.
	 */
	function initQuiz( container ) {

		var dataScript = container.querySelector( '.azrcrv-qe-quiz-data' );
		var body        = container.querySelector( '.azrcrv-qe-quiz-body' );

		if ( ! dataScript || ! body ) {
			return;
		}

		var payload;
		try {
			payload = JSON.parse( dataScript.textContent );
		} catch ( e ) {
			return;
		}

		if ( ! payload || ! Array.isArray( payload.items ) || 0 === payload.items.length ) {
			return;
		}

		var state = {
			type:            payload.type,
			items:           payload.items,
			characterPairs:  Array.isArray( payload.characterPairs ) ? payload.characterPairs : [],
			i18n:            payload.i18n || {},
			index:           0,
			responses:       [],
		};

		renderQuestion( body, state );
	}

	/**
	 * Insert a character into a text input at its current cursor position,
	 * replacing any current selection - exactly as typing that character
	 * would behave. Assumes the input still has focus and a valid
	 * selection range, which the caller is responsible for preserving (see
	 * the mousedown handler in renderCharacterRow()).
	 */
	function insertAtCursor( input, character ) {

		var start = null !== input.selectionStart ? input.selectionStart : input.value.length;
		var end   = null !== input.selectionEnd ? input.selectionEnd : input.value.length;

		input.value = input.value.slice( 0, start ) + character + input.value.slice( end );

		var newPosition = start + character.length;
		input.focus();
		input.setSelectionRange( newPosition, newPosition );
	}

	/**
	 * Build the special-character button row for the given language pairs
	 * (PRD-language-character-buttons s6/s7): one button per pair, plus a
	 * one-shot Shift toggle that switches the whole row between each
	 * pair's lower and upper form for the next character clicked.
	 *
	 * Returns null (renders nothing) if there are no pairs to show, so the
	 * caller can skip appending an empty row.
	 */
	function renderCharacterRow( input, state ) {

		if ( 0 === state.characterPairs.length ) {
			return null;
		}

		var row = document.createElement( 'div' );
		row.className = 'azrcrv-qe-charmap';

		var shiftActive = false;

		var shiftButton = document.createElement( 'button' );
		shiftButton.type = 'button';
		shiftButton.className = 'azrcrv-qe-charmap-shift';
		shiftButton.textContent = '\u21e7';
		shiftButton.setAttribute( 'aria-label', state.i18n.shift || 'Shift' );
		shiftButton.setAttribute( 'aria-pressed', 'false' );
		row.appendChild( shiftButton );

		var charButtons = state.characterPairs.map( function ( pair ) {

			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'azrcrv-qe-charmap-char';
			button.textContent = pair.lower;

			var label = ( state.i18n.insertChar || 'Insert %s' ).replace( '%s', pair.lower );
			button.setAttribute( 'aria-label', label );

			// Prevent the input losing focus (and therefore its
			// selection range) when a character button is clicked -
			// the central implementation risk called out in the PRD.
			// Insertion itself happens on 'click', by which point
			// input.selectionStart/selectionEnd are still valid because
			// focus never left the input.
			button.addEventListener( 'mousedown', function ( event ) {
				event.preventDefault();
			} );

			button.addEventListener( 'click', function () {

				var useUpper = shiftActive && null !== pair.upper;
				var character = useUpper ? pair.upper : pair.lower;

				insertAtCursor( input, character );

				if ( shiftActive ) {
					setShift( false );
				}
			} );

			row.appendChild( button );

			return button;
		} );

		function setShift( active ) {

			shiftActive = active;

			shiftButton.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			shiftButton.classList.toggle( 'is-active', active );

			charButtons.forEach( function ( button, i ) {
				var pair = state.characterPairs[ i ];
				var showUpper = active && null !== pair.upper;
				button.textContent = showUpper ? pair.upper : pair.lower;
			} );
		}

		shiftButton.addEventListener( 'mousedown', function ( event ) {
			// Also preserve the input's focus/selection when toggling
			// Shift itself, not just when inserting a character.
			event.preventDefault();
		} );

		shiftButton.addEventListener( 'click', function () {
			setShift( ! shiftActive );
		} );

		return row;
	}

	/**
	 * Render the prompt/input/submit for the current item.
	 */
	function renderQuestion( body, state ) {

		var item = state.items[ state.index ];

		body.textContent = '';

		var progress = document.createElement( 'p' );
		progress.className = 'azrcrv-qe-progress';
		progress.textContent = ( state.index + 1 ) + ' / ' + state.items.length;
		body.appendChild( progress );

		var prompt = document.createElement( 'p' );
		prompt.className = 'azrcrv-qe-prompt';
		prompt.textContent = item.prompt;
		body.appendChild( prompt );

		var row = document.createElement( 'div' );
		row.className = 'azrcrv-qe-answer-row';

		var input = document.createElement( 'input' );
		input.type = 'text';
		input.className = 'azrcrv-qe-answer-input';
		input.setAttribute( 'autocomplete', 'off' );
		input.setAttribute( 'autocapitalize', 'off' );
		input.setAttribute( 'spellcheck', 'false' );

		var submit = document.createElement( 'button' );
		submit.type = 'button';
		submit.className = 'azrcrv-qe-submit';
		submit.textContent = state.i18n.submit || 'Submit';

		row.appendChild( input );
		row.appendChild( submit );
		body.appendChild( row );

		var charRow = renderCharacterRow( input, state );
		if ( charRow ) {
			body.appendChild( charRow );
		}

		input.focus();

		function advance() {
			state.responses.push( input.value );
			state.index++;

			if ( state.index < state.items.length ) {
				renderQuestion( body, state );
			} else {
				renderResults( body, state );
			}
		}

		submit.addEventListener( 'click', advance );
		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				advance();
			}
		} );
	}

	/**
	 * Grade every response and render the final results screen (PRD
	 * s8.4/s8.5): a score line for every quiz type, plus a full per-item
	 * review with tick/cross marks for vocabulary quizzes only.
	 */
	function renderResults( body, state ) {

		var correctCount = 0;
		var results      = state.items.map( function ( item, i ) {
			var response  = state.responses[ i ] || '';
			var isCorrect = normalise( response ) === normalise( item.answer );

			if ( isCorrect ) {
				correctCount++;
			}

			return {
				prompt:    item.prompt,
				answer:    item.answer,
				response:  response,
				isCorrect: isCorrect,
			};
		} );

		body.textContent = '';

		var scoreLineTemplate = state.i18n.scoreLine || 'You scored %1$d / %2$d.';
		var scoreText = scoreLineTemplate
			.replace( '%1$d', correctCount )
			.replace( '%2$d', state.items.length );

		var score = document.createElement( 'p' );
		score.className = 'azrcrv-qe-score';
		score.textContent = scoreText;
		body.appendChild( score );

		var newQuiz = document.createElement( 'button' );
		newQuiz.type = 'button';
		newQuiz.className = 'azrcrv-qe-new-quiz';
		newQuiz.textContent = state.i18n.newQuiz || 'New Quiz';
		newQuiz.addEventListener( 'click', function () {
			// A full page reload, so the shortcode is rendered again from
			// scratch server-side - a freshly randomised selection and
			// (for vocabulary quizzes) freshly randomised directions,
			// exactly as a normal page load would produce.
			window.location.reload();
		} );
		body.appendChild( newQuiz );

		if ( 'vocabulary' !== state.type ) {
			return;
		}

		var list = document.createElement( 'ul' );
		list.className = 'azrcrv-qe-review-list';

		results.forEach( function ( result ) {

			var li = document.createElement( 'li' );
			li.className = 'azrcrv-qe-review-item';

			var mark = document.createElement( 'span' );
			mark.className = 'azrcrv-qe-review-mark ' + ( result.isCorrect ? 'is-correct' : 'is-incorrect' );
			mark.textContent = result.isCorrect ? '\u2713' : '\u2717';
			mark.setAttribute( 'aria-hidden', 'true' );

			var details = document.createElement( 'div' );
			details.className = 'azrcrv-qe-review-details';

			var promptLine = document.createElement( 'div' );
			promptLine.className = 'azrcrv-qe-review-prompt';
			promptLine.textContent = result.prompt;

			var yourAnswerLine = document.createElement( 'div' );
			yourAnswerLine.className = 'azrcrv-qe-review-answer-line';
			yourAnswerLine.textContent = ( state.i18n.yourAnswer || 'Your answer' ) + ': ' + ( result.response || '\u2014' );

			var correctAnswerLine = document.createElement( 'div' );
			correctAnswerLine.className = 'azrcrv-qe-review-answer-line';
			correctAnswerLine.textContent = ( state.i18n.correctAnswer || 'Correct answer' ) + ': ' + result.answer;

			details.appendChild( promptLine );
			details.appendChild( yourAnswerLine );
			details.appendChild( correctAnswerLine );

			li.appendChild( mark );
			li.appendChild( details );

			list.appendChild( li );
		} );

		body.appendChild( list );

		var wrongItems = results
			.filter( function ( result ) {
				return ! result.isCorrect;
			} )
			.map( function ( result ) {
				return { prompt: result.prompt, answer: result.answer };
			} );

		// Only shown when there's something to retry, and placed after the
		// answer review rather than alongside the score, so the visitor
		// sees what they got wrong before being offered a way to focus on
		// just those.
		if ( 0 === wrongItems.length ) {
			return;
		}

		var tryAgain = document.createElement( 'button' );
		tryAgain.type = 'button';
		tryAgain.className = 'azrcrv-qe-try-again';
		tryAgain.textContent = state.i18n.tryAgain || 'Try Again';
		tryAgain.addEventListener( 'click', function () {
			// Narrows the attempt to only the items just missed, rather
			// than restarting the full set - each further Try Again (if
			// any of those are wrong again too) narrows further still,
			// until either everything's answered correctly or the visitor
			// stops. Uses a full page reload instead (the New Quiz button
			// above) to get a freshly randomised full-size attempt.
			state.items = wrongItems;
			state.index = 0;
			state.responses = [];
			renderQuestion( body, state );
		} );
		body.appendChild( tryAgain );
	}
} );
