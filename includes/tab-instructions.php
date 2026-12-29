<?php
/*
	instructions tab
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
?>

<h2><?php esc_html_e( 'Instructions', 'azrcrv-qe' ); ?></h2>

<p><?php esc_html_e( 'This plugin lets you upload simple text-file quizzes and make them available to visitors via a shortcode.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'The file format', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'Each line of the uploaded file is one question/answer pair, with a single circumflex (^) separating the two - not a comma, so ordinary punctuation in your questions and answers never needs escaping:', 'azrcrv-qe' ); ?></p>
<pre>What is the capital of France?^Paris
What is the capital of Japan?^Tokyo</pre>
<p><?php esc_html_e( 'For a Foreign Language Vocabulary or Foreign Language Learning quiz, the same format is used - one side is simply the word/phrase, the other its translation:', 'azrcrv-qe' ); ?></p>
<pre>manger^to eat
boire^to drink</pre>
<p><?php esc_html_e( 'Files must be saved as UTF-8 text, which any spreadsheet or text editor can do, so accented and non-Latin characters are supported.', 'azrcrv-qe' ); ?></p>
<p>
<?php
printf(
	/* translators: %d: the minimum number of items required. */
	esc_html__( 'A Foreign Language Learning quiz additionally needs at least %d question/answer pairs, since a Word Match round always offers three other items as wrong options alongside the correct one.', 'azrcrv-qe' ),
	(int) LEARNING_TYPE_MINIMUM_ITEMS
);
?>
</p>
<p><?php esc_html_e( 'Both sides of every line must have something on them. A line with the ^ but nothing after it (a translation that was never filled in, for example) is rejected, even though the ^ itself is present and correctly placed.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'Uploading a quiz', 'azrcrv-qe' ); ?></h3>
<ol>
	<li><?php esc_html_e( 'Open the Quizzes tab.', 'azrcrv-qe' ); ?></li>
	<li><?php esc_html_e( 'Give the quiz a unique name, choose its type, and select your text file.', 'azrcrv-qe' ); ?></li>
	<li><?php esc_html_e( 'Optionally, choose a Language - this adds a row of buttons for that language\'s special characters (accents, umlauts, and similar) below the answer box while the quiz is being taken. Not offered for Foreign Language Learning quizzes, which have no typed input.', 'azrcrv-qe' ); ?></li>
	<li><?php esc_html_e( 'Click Upload Quiz. The ready-to-use shortcode for your quiz is then shown in the list below.', 'azrcrv-qe' ); ?></li>
</ol>

<h3><?php esc_html_e( 'Typing special characters', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'If a quiz has a Language set, a row of character buttons appears below the answer box. Clicking one inserts that character at the current cursor position, exactly as typing it would. A Shift button switches the row to the uppercase form of each character for the next one clicked - useful for words that need a capital letter, such as German nouns.', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'This is only a typing aid - answers are still matched without regard to case, so using the correct case is never required to be marked correct.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'Trying again', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'Use Replace to update the questions in an existing quiz without changing its name or settings, or Download to export its pairs. TXT and CSV uploads are limited to 2 MiB.', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'A New Quiz button appears at the end of an attempt, for every quiz type - it requests a fresh attempt without reloading the page (a new random selection, and for Foreign Language Vocabulary and Foreign Language Learning quizzes, freshly randomised directions/rounds too).', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'On a Foreign Language Vocabulary quiz, if any answers were wrong, a Try Again button also appears at the very end, after the answer review. Clicking it restarts immediately with only the questions just missed, without reloading the page - useful for drilling down on what still needs practice. It is not shown if every answer was correct.', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'Foreign Language Learning quizzes have no score and no Try Again button - a Word Match question or Matching Board round simply stays on screen until it\'s solved, however many wrong attempts it takes, so there\'s nothing to retry once the quiz is complete.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'The three quiz types', 'azrcrv-qe' ); ?></h3>
<p><strong><?php esc_html_e( 'Standard', 'azrcrv-qe' ); ?></strong> - <?php esc_html_e( 'the visitor is always shown the question and types the answer. At the end, only a total score is shown.', 'azrcrv-qe' ); ?></p>
<p><strong><?php esc_html_e( 'Foreign Language Vocabulary', 'azrcrv-qe' ); ?></strong> - <?php esc_html_e( 'for each item, the visitor may be shown either side of the pair (chosen at random) and must type the other. At the end, every item asked is listed with the visitor\'s answer, a tick or cross, and the correct answer, alongside the total score.', 'azrcrv-qe' ); ?></p>
<p><strong><?php esc_html_e( 'Foreign Language Learning', 'azrcrv-qe' ); ?></strong> - <?php esc_html_e( 'the visitor plays a sequence of rounds, each either a Word Match (a prompt word plus four clickable options, one correct) or a Matching Board (two columns of words to pair up by clicking). Wrong picks are shown but never lock the visitor out - a round stays open until it\'s solved. There is no typed input, no per-item score, and no Language field; the quiz simply ends once the requested number of rounds has been played, or sooner if the quiz runs out of words first.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'Using the shortcode', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'Place the shortcode shown against a quiz in the Quizzes tab into any post or page:', 'azrcrv-qe' ); ?></p>
<pre>[azrcrv-qe name="French Verbs" questions="10"]</pre>
<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Parameter', 'azrcrv-qe' ); ?></th>
			<th><?php esc_html_e( 'Required', 'azrcrv-qe' ); ?></th>
			<th><?php esc_html_e( 'Description', 'azrcrv-qe' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<tr>
			<td><code>name</code></td>
			<td><?php esc_html_e( 'Yes', 'azrcrv-qe' ); ?></td>
			<td><?php esc_html_e( 'Must exactly match an uploaded quiz\'s name (not case sensitive).', 'azrcrv-qe' ); ?></td>
		</tr>
		<tr>
			<td><code>questions</code></td>
			<td><?php esc_html_e( 'No', 'azrcrv-qe' ); ?></td>
			<td><?php esc_html_e( 'How many items to ask in this attempt. If omitted, the site default from the Settings tab is used. If greater than the quiz\'s total items, it is capped automatically. For a Foreign Language Learning quiz, this is the number of rounds attempted instead - if the quiz runs out of words before that many rounds are played, the attempt simply ends early.', 'azrcrv-qe' ); ?></td>
		</tr>
		<tr>
			<td><code>matching-min</code></td>
			<td><?php esc_html_e( 'No', 'azrcrv-qe' ); ?></td>
			<td><?php esc_html_e( 'Foreign Language Learning quizzes only. Overrides the site\'s "Matching Round - Minimum Words" setting for this shortcode. Ignored for other quiz types.', 'azrcrv-qe' ); ?></td>
		</tr>
		<tr>
			<td><code>matching-max</code></td>
			<td><?php esc_html_e( 'No', 'azrcrv-qe' ); ?></td>
			<td><?php esc_html_e( 'Foreign Language Learning quizzes only. Overrides the site\'s "Matching Round - Maximum Words" setting for this shortcode. Ignored for other quiz types.', 'azrcrv-qe' ); ?></td>
		</tr>
	</tbody>
</table>

<h3><?php esc_html_e( 'A note on how grading works', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'Attempts are graded entirely in the visitor\'s browser, with no data sent back to your site - which also means the correct answers for the questions in an attempt are present in that page\'s source while the attempt is in progress. This keeps the front end simple and dependency-free, but this plugin is not intended for anti-cheat or high-stakes assessment use.', 'azrcrv-qe' ); ?></p>
