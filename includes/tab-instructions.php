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
<p><?php esc_html_e( 'For a Foreign Language Vocabulary quiz, the same format is used - one side is simply the word/phrase, the other its translation:', 'azrcrv-qe' ); ?></p>
<pre>manger^to eat
boire^to drink</pre>
<p><?php esc_html_e( 'Files must be saved as UTF-8 text, which any spreadsheet or text editor can do, so accented and non-Latin characters are supported.', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'Both sides of every line must have something on them. A line with the ^ but nothing after it (a translation that was never filled in, for example) is rejected, even though the ^ itself is present and correctly placed.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'Uploading a quiz', 'azrcrv-qe' ); ?></h3>
<ol>
	<li><?php esc_html_e( 'Open the Quizzes tab.', 'azrcrv-qe' ); ?></li>
	<li><?php esc_html_e( 'Give the quiz a unique name, choose its type, and select your text file.', 'azrcrv-qe' ); ?></li>
	<li><?php esc_html_e( 'Optionally, choose a Language - this adds a row of buttons for that language\'s special characters (accents, umlauts, and similar) below the answer box while the quiz is being taken, for either quiz type.', 'azrcrv-qe' ); ?></li>
	<li><?php esc_html_e( 'Click Upload Quiz. The ready-to-use shortcode for your quiz is then shown in the list below.', 'azrcrv-qe' ); ?></li>
</ol>

<h3><?php esc_html_e( 'Typing special characters', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'If a quiz has a Language set, a row of character buttons appears below the answer box. Clicking one inserts that character at the current cursor position, exactly as typing it would. A Shift button switches the row to the uppercase form of each character for the next one clicked - useful for words that need a capital letter, such as German nouns.', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'This is only a typing aid - answers are still matched without regard to case, so using the correct case is never required to be marked correct.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'Trying again', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'A New Quiz button appears after the score at the end of an attempt, for either quiz type - it simply reloads the page, so a fresh attempt starts exactly as a new page load would (a new random selection, and for Foreign Language Vocabulary quizzes, freshly randomised directions too).', 'azrcrv-qe' ); ?></p>
<p><?php esc_html_e( 'On a Foreign Language Vocabulary quiz, if any answers were wrong, a Try Again button also appears at the very end, after the answer review. Clicking it restarts immediately with only the questions just missed, without reloading the page - useful for drilling down on what still needs practice. It is not shown if every answer was correct.', 'azrcrv-qe' ); ?></p>

<h3><?php esc_html_e( 'The two quiz types', 'azrcrv-qe' ); ?></h3>
<p><strong><?php esc_html_e( 'Standard', 'azrcrv-qe' ); ?></strong> - <?php esc_html_e( 'the visitor is always shown the question and types the answer. At the end, only a total score is shown.', 'azrcrv-qe' ); ?></p>
<p><strong><?php esc_html_e( 'Foreign Language Vocabulary', 'azrcrv-qe' ); ?></strong> - <?php esc_html_e( 'for each item, the visitor may be shown either side of the pair (chosen at random) and must type the other. At the end, every item asked is listed with the visitor\'s answer, a tick or cross, and the correct answer, alongside the total score.', 'azrcrv-qe' ); ?></p>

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
			<td><?php esc_html_e( 'How many items to ask in this attempt. If omitted, the site default from the Settings tab is used. If greater than the quiz\'s total items, it is capped automatically.', 'azrcrv-qe' ); ?></td>
		</tr>
	</tbody>
</table>

<h3><?php esc_html_e( 'A note on how grading works', 'azrcrv-qe' ); ?></h3>
<p><?php esc_html_e( 'Attempts are graded entirely in the visitor\'s browser, with no data sent back to your site - which also means the correct answers for the questions in an attempt are present in that page\'s source while the attempt is in progress. This keeps the front end simple and dependency-free, but this plugin is not intended for anti-cheat or high-stakes assessment use.', 'azrcrv-qe' ); ?></p>
