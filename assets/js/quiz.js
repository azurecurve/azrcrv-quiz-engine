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
 * Foreign Language Learning quizzes (payload.type === 'learning') use a
 * different payload shape - payload.rounds instead of payload.items - and
 * a different runner (see initQuiz()'s branch, and renderLearningRound()
 * onwards): no typed input, no scoring, just click-based Word Match and
 * Matching Board rounds (Learning PRD s9).
 *
 * Deliberately vanilla JS, no build step, no dependencies - matching the
 * rest of the azurecurve plugin family's admin-standard.js.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	'use strict';

	var quizzes = document.querySelectorAll( '.azrcrv-qe-quiz[data-azrcrv-qe-quiz]' );

	quizzes.forEach( function ( container ) { refreshQuiz( container, true ); } );

	/**
	 * Normalise a typed/model answer for comparison: trimmed, lower-cased.
	 * Exact-match grading only (PRD s8.3) - no accent-insensitivity or
	 * fuzzy matching in v1.0.0.
	 */
	function normalise( value ) {
		return String( value || '' ).trim().normalize( 'NFC' ).toLowerCase();
	}

	/**
	 * Boot one quiz container: parse its embedded JSON payload and start
	 * asking its first item.
	 */
	function refreshQuiz( container, initial ) {
		var body = container.querySelector( '.azrcrv-qe-quiz-body' );
		if ( ! container.dataset.endpoint ) { initQuiz( container ); return; }
		var data = new URLSearchParams( { action: 'azrcrv_qe_attempt', config: container.dataset.config, signature: container.dataset.signature } );
		body.setAttribute( 'aria-busy', 'true' );
		fetch( container.dataset.endpoint, { method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store' } )
			.then( function ( response ) { if ( ! response.ok ) { throw new Error(); } return response.json(); } )
			.then( function ( response ) {
				var doc = new DOMParser().parseFromString( response.data, 'text/html' );
				var payload = doc.querySelector( '.azrcrv-qe-quiz-data' );
				if ( ! response.success ) { throw new Error(); }
				if ( ! payload ) { body.textContent = doc.body.textContent; return; }
				container.querySelector( '.azrcrv-qe-quiz-data' ).textContent = payload.textContent;
				initQuiz( container );
			} ).catch( function () { if ( initial ) { initQuiz( container ); } else { initQuiz( container ); } } )
			.finally( function () { body.removeAttribute( 'aria-busy' ); } );
	}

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

		if ( ! payload ) {
			return;
		}

		if ( 'learning' === payload.type ) {

			if ( ! Array.isArray( payload.rounds ) || 0 === payload.rounds.length ) {
				return;
			}

			var learningState = {
				type:   'learning',
				rounds: payload.rounds,
				i18n:   payload.i18n || {},
				index:  0,
			};

			renderLearningRound( body, learningState );
			return;
		}

		if ( ! Array.isArray( payload.items ) || 0 === payload.items.length ) {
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
		input.setAttribute( 'aria-label', item.prompt );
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
			refreshQuiz( body.closest( '[data-azrcrv-qe-quiz]' ), false );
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

	/* --------------------------------------------------------------------
	 * Foreign Language Learning (Learning PRD s9): click-based rounds,
	 * no typed input, no numeric score - just "not yet solved" vs "solved".
	 * ------------------------------------------------------------------ */

	/**
	 * Render the current round (Learning PRD s8.3), dispatching by kind.
	 */
	function renderLearningRound( body, state ) {

		var round = state.rounds[ state.index ];

		body.textContent = '';

		var progress = document.createElement( 'p' );
		progress.className = 'azrcrv-qe-progress';
		progress.textContent = ( state.index + 1 ) + ' / ' + state.rounds.length;
		body.appendChild( progress );

		if ( 'word-match' === round.kind ) {
			renderWordMatch( body, state, round );
		} else if ( 'matching-board' === round.kind ) {
			renderMatchingBoard( body, state, round );
		}
	}

	/**
	 * Move on to the next round, or the completion screen if this was the
	 * last one (Learning PRD s9.3).
	 */
	function advanceLearning( body, state ) {

		state.index++;

		if ( state.index < state.rounds.length ) {
			renderLearningRound( body, state );
		} else {
			renderLearningComplete( body, state );
		}
	}

	/**
	 * Word Match round (Learning PRD s9.1): one prompt, four option
	 * buttons. A wrong pick gets a red-cross overlay and is disabled but
	 * the round stays open; the correct pick gets a green-tick overlay and
	 * the round auto-advances after 2 seconds. No attempt is scored.
	 */
	function renderWordMatch( body, state, round ) {

		var prompt = document.createElement( 'p' );
		prompt.className = 'azrcrv-qe-prompt';
		prompt.textContent = round.prompt;
		body.appendChild( prompt );

		var optionsWrap = document.createElement( 'div' );
		optionsWrap.className = 'azrcrv-qe-wordmatch-options';

		round.options.forEach( function ( optionText ) {

			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'azrcrv-qe-wordmatch-option';
			button.textContent = optionText;

			button.addEventListener( 'click', function () {

				if ( button.disabled ) {
					return;
				}

				var isCorrect = ( optionText === round.correct );

				var icon = document.createElement( 'span' );
				icon.className = 'azrcrv-qe-wordmatch-icon ' + ( isCorrect ? 'is-correct' : 'is-wrong' );
				icon.textContent = isCorrect ? '\u2713' : '\u2717';
				icon.setAttribute( 'aria-hidden', 'true' );

				button.classList.add( isCorrect ? 'is-correct' : 'is-wrong' );
				button.appendChild( icon );
				button.setAttribute( 'aria-label', optionText + ': ' + ( isCorrect ? state.i18n.correct : state.i18n.incorrect ) );
				button.disabled = true;

				if ( isCorrect ) {
					// Lock every option once solved, so nothing else in
					// this round remains clickable during the 2-second
					// pause before the next round.
					Array.prototype.forEach.call( optionsWrap.querySelectorAll( '.azrcrv-qe-wordmatch-option' ), function ( otherButton ) {
						otherButton.disabled = true;
					} );

					setTimeout( function () {
						advanceLearning( body, state );
					}, 2000 );
				}
				// A wrong pick just stays disabled+marked; the round
				// itself stays open for another attempt among the
				// remaining, still-enabled options.
			} );

			optionsWrap.appendChild( button );
		} );

		body.appendChild( optionsWrap );
	}

	/**
	 * Matching Board round (Learning PRD s9.2): two independently-ordered
	 * columns; clicking one cell in each column attempts a match. A
	 * correct match locks both cells with a shared colour + number badge;
	 * a wrong match flashes both red for a moment, then both become
	 * clickable again. The round auto-advances once every pair is solved.
	 */
	function renderMatchingBoard( body, state, round ) {

		var wrap = document.createElement( 'div' );
		wrap.className = 'azrcrv-qe-matching-board';

		var leftColumn  = document.createElement( 'div' );
		leftColumn.className = 'azrcrv-qe-matching-column';
		var rightColumn = document.createElement( 'div' );
		rightColumn.className = 'azrcrv-qe-matching-column';

		var selected     = { left: null, right: null };
		var solvedCount  = 0;
		var totalPairs   = round.left.length;
		var colourIndex  = 0;
		// Twelve visually-distinct colours, matching the site setting's
		// absolute ceiling on Matching Round - Maximum Words.
		var colourClasses = [
			'c1', 'c2', 'c3', 'c4', 'c5', 'c6',
			'c7', 'c8', 'c9', 'c10', 'c11', 'c12',
		];

		function clearSelectionInColumn( column ) {
			Array.prototype.forEach.call( column.querySelectorAll( '.is-selected' ), function ( cell ) {
				cell.classList.remove( 'is-selected' );
				cell.setAttribute( 'aria-pressed', 'false' );
			} );
		}

		function attemptMatch() {

			var leftCell  = selected.left;
			var rightCell = selected.right;

			var isMatch = leftCell.dataset.pairId === rightCell.dataset.pairId;

			leftCell.classList.remove( 'is-selected' );
			rightCell.classList.remove( 'is-selected' );
			leftCell.setAttribute( 'aria-pressed', 'false' );
			rightCell.setAttribute( 'aria-pressed', 'false' );
			selected.left = null;
			selected.right = null;

			if ( isMatch ) {

				var colourClass = 'azrcrv-qe-matched-' + colourClasses[ colourIndex % colourClasses.length ];
				colourIndex++;
				solvedCount++;

				[ leftCell, rightCell ].forEach( function ( cell ) {

					cell.classList.add( 'is-matched', colourClass );
					cell.disabled = true;

					var badge = document.createElement( 'span' );
					badge.className = 'azrcrv-qe-matching-badge';
					badge.textContent = String( colourIndex );
					badge.setAttribute( 'aria-hidden', 'true' );
					cell.appendChild( badge );
				} );

				if ( solvedCount === totalPairs ) {
					setTimeout( function () {
						advanceLearning( body, state );
					}, 1000 );
				}

			} else {

				[ leftCell, rightCell ].forEach( function ( cell ) {
					cell.classList.add( 'is-wrong-match' );
					cell.disabled = true;
				} );

				setTimeout( function () {
					[ leftCell, rightCell ].forEach( function ( cell ) {
						cell.classList.remove( 'is-wrong-match' );
						cell.disabled = false;
					} );
				}, 800 );
			}
		}

		function makeCell( entry, side ) {

			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'azrcrv-qe-matching-cell';
			button.textContent = entry.text;
			button.dataset.pairId = String( entry.id );
			button.setAttribute( 'aria-pressed', 'false' );

			button.addEventListener( 'click', function () {

				if ( button.disabled || button.classList.contains( 'is-selected' ) ) {
					return;
				}

				var column = ( 'left' === side ) ? leftColumn : rightColumn;
				clearSelectionInColumn( column );

				button.classList.add( 'is-selected' );
				button.setAttribute( 'aria-pressed', 'true' );
				selected[ side ] = button;

				if ( selected.left && selected.right ) {
					attemptMatch();
				}
			} );

			return button;
		}

		round.left.forEach( function ( entry ) {
			leftColumn.appendChild( makeCell( entry, 'left' ) );
		} );
		round.right.forEach( function ( entry ) {
			rightColumn.appendChild( makeCell( entry, 'right' ) );
		} );

		wrap.appendChild( leftColumn );
		wrap.appendChild( rightColumn );
		body.appendChild( wrap );
	}

	/**
	 * Completion screen for a Learning attempt (Learning PRD s9.3): no
	 * score to show, since wrong attempts are never counted - just a
	 * completion message and a New Quiz button (full page reload, for a
	 * freshly randomised set of rounds).
	 */
	function renderLearningComplete( body, state ) {

		body.textContent = '';

		var message = document.createElement( 'p' );
		message.className = 'azrcrv-qe-score';
		message.textContent = state.i18n.completeMessage || 'Nice work - you\u2019ve completed this quiz!';
		body.appendChild( message );

		var newQuiz = document.createElement( 'button' );
		newQuiz.type = 'button';
		newQuiz.className = 'azrcrv-qe-new-quiz';
		newQuiz.textContent = state.i18n.newQuiz || 'New Quiz';
		newQuiz.addEventListener( 'click', function () {
			refreshQuiz( body.closest( '[data-azrcrv-qe-quiz]' ), false );
		} );
		body.appendChild( newQuiz );
	}
} );
