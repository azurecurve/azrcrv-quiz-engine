<?php
/*
	quizzes tab - upload form (PRD s7.3) and list/delete table (PRD s7.4).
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

$quiz_types = get_quiz_types();
$languages  = get_languages_sorted_by_label();
$quizzes    = get_all_quizzes();

// Re-populate the upload form after a failed upload (everything except the
// file itself, which no browser allows a page to pre-fill) - see
// save_quiz_upload_retry_data() / get_and_clear_quiz_upload_retry_data() in
// includes/functions-quizzes.php.
$retry = get_and_clear_quiz_upload_retry_data();
?>

<h2><?php esc_html_e( 'Upload a Quiz', 'azrcrv-qe' ); ?></h2>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">

	<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_upload_quiz" />
	<?php wp_nonce_field( PLUGIN_HYPHEN . '-upload-quiz', PLUGIN_HYPHEN . '-nonce' ); ?>

	<table class="form-table azrcrv-qe-settings" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="quiz-name"><?php esc_html_e( 'Name', 'azrcrv-qe' ); ?></label></th>
				<td>
					<input type="text" name="quiz-name" id="quiz-name" class="regular-text" value="<?php echo esc_attr( $retry['name'] ); ?>" required="required" />
					<p class="description"><?php esc_html_e( 'A unique name for this quiz - this is what you reference in the shortcode.', 'azrcrv-qe' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="quiz-type"><?php esc_html_e( 'Quiz Type', 'azrcrv-qe' ); ?></label></th>
				<td>
					<select name="quiz-type" id="quiz-type" required="required">
						<option value=""><?php esc_html_e( '- Select -', 'azrcrv-qe' ); ?></option>
						<?php foreach ( $quiz_types as $type_key => $type_label ) : ?>
							<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $retry['type'], $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Standard: the visitor is shown the question and types the answer. Foreign Language Vocabulary: the visitor may be shown either side of the pair and must type the other. Foreign Language Learning: the visitor plays two click-based games (multiple choice and matching pairs) instead of typing an answer.', 'azrcrv-qe' ); ?></p>
				</td>
			</tr>
			<tr id="quiz-language-row">
				<th scope="row"><label for="quiz-language"><?php esc_html_e( 'Language', 'azrcrv-qe' ); ?></label></th>
				<td>
					<select name="quiz-language" id="quiz-language">
						<option value="" <?php selected( $retry['language'], '' ); ?>><?php esc_html_e( '- None -', 'azrcrv-qe' ); ?></option>
						<?php foreach ( $languages as $language_key => $language ) : ?>
							<option value="<?php echo esc_attr( $language_key ); ?>" <?php selected( $retry['language'], $language_key ); ?>><?php echo esc_html( $language['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Optional. If set, a row of buttons for this language\'s special characters (e.g. accents, umlauts) is shown below the answer input while taking this quiz. Not applicable to Foreign Language Learning quizzes, which have no typed input - this field is hidden when that type is selected.', 'azrcrv-qe' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="quiz-file"><?php esc_html_e( 'Text File', 'azrcrv-qe' ); ?></label></th>
				<td>
					<input type="file" name="quiz-file" id="quiz-file" accept=".csv,.txt" required="required" />
					<p class="description"><?php esc_html_e( 'One question/answer pair per line, in the form question^answer (a single circumflex separates the two).', 'azrcrv-qe' ); ?></p>
					<?php if ( '' !== $retry['name'] || '' !== $retry['type'] ) : ?>
						<p class="description"><em><?php esc_html_e( 'The previous upload did not succeed, so the fields above have been filled back in - you just need to choose the file again.', 'azrcrv-qe' ); ?></em></p>
					<?php endif; ?>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Upload Quiz', 'azrcrv-qe' ) ); ?>
</form>

<h2><?php esc_html_e( 'Uploaded Quizzes', 'azrcrv-qe' ); ?></h2>

<?php if ( empty( $quizzes ) ) : ?>

	<p><?php esc_html_e( 'No quizzes have been uploaded yet.', 'azrcrv-qe' ); ?></p>

<?php else : ?>

	<table class="wp-list-table widefat fixed striped azrcrv-qe-quizzes-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Name', 'azrcrv-qe' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Type', 'azrcrv-qe' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Language', 'azrcrv-qe' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Items', 'azrcrv-qe' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shortcode', 'azrcrv-qe' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Uploaded', 'azrcrv-qe' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Actions', 'azrcrv-qe' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $quizzes as $quiz ) : ?>
				<?php
				$quiz_type_key  = get_quiz_type( $quiz->ID );
				$quiz_type_name = isset( $quiz_types[ $quiz_type_key ] ) ? $quiz_types[ $quiz_type_key ] : $quiz_type_key;
				$quiz_language  = get_quiz_language( $quiz->ID );
				$language_label = '' !== $quiz_language ? get_language_label( $quiz_language ) : '';
				$item_count     = count( get_quiz_items( $quiz->ID ) );
				$shortcode_text = '[' . PLUGIN_HYPHEN . ' name="' . $quiz->post_title . '"]';

				$delete_url = wp_nonce_url(
					add_query_arg(
						array(
							'action'  => PLUGIN_UNDERSCORE . '_delete_quiz',
							'quiz_id' => $quiz->ID,
						),
						admin_url( 'admin-post.php' )
					),
					PLUGIN_HYPHEN . '-delete-quiz-' . $quiz->ID,
					PLUGIN_HYPHEN . '-nonce'
				);
				?>
				<tr>
					<td><?php echo esc_html( $quiz->post_title ); ?></td>
					<td><?php echo esc_html( $quiz_type_name ); ?></td>
					<td><?php echo '' !== $language_label ? esc_html( $language_label ) : '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static literal, not user input. ?></td>
					<td><?php echo esc_html( $item_count ); ?></td>
					<td><code><?php echo esc_html( $shortcode_text ); ?></code></td>
					<td><?php echo esc_html( get_the_date( '', $quiz ) ); ?></td>
					<td>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => PLUGIN_UNDERSCORE . '_download_quiz', 'quiz_id' => $quiz->ID ), admin_url( 'admin-post.php' ) ), PLUGIN_HYPHEN . '-download-quiz-' . $quiz->ID, PLUGIN_HYPHEN . '-nonce' ) ); ?>"><?php esc_html_e( 'Download', 'azrcrv-qe' ); ?></a>
						<details><summary><?php esc_html_e( 'Replace', 'azrcrv-qe' ); ?></summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
						<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_upload_quiz" />
						<input type="hidden" name="replace-id" value="<?php echo esc_attr( $quiz->ID ); ?>" />
						<?php wp_nonce_field( PLUGIN_HYPHEN . '-upload-quiz', PLUGIN_HYPHEN . '-nonce', false ); ?>
						<input type="file" name="quiz-file" accept=".txt,.csv" required aria-label="<?php esc_attr_e( 'Replacement text file', 'azrcrv-qe' ); ?>" />
						<button class="button" type="submit"><?php esc_html_e( 'Replace', 'azrcrv-qe' ); ?></button>
						</form></details>
						<a href="<?php echo esc_url( $delete_url ); ?>" class="button azrcrv-qe-delete-quiz" onclick="return confirm('<?php echo esc_js( __( 'Delete this quiz? This cannot be undone.', 'azrcrv-qe' ) ); ?>');">
							<?php esc_html_e( 'Delete', 'azrcrv-qe' ); ?>
						</a>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

<?php endif; ?>
