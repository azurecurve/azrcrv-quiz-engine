<?php
/*
	settings tab - lets the admin set the default number of questions asked
	per attempt, used whenever a shortcode omits its "questions" parameter
	(PRD s7.5).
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

$settings = get_settings();
?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

	<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_save_settings" />
	<?php wp_nonce_field( PLUGIN_HYPHEN . '-save-settings', PLUGIN_HYPHEN . '-nonce' ); ?>

	<table class="form-table azrcrv-qe-settings" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="default-number-of-questions"><?php esc_html_e( 'Default Number of Questions', 'azrcrv-qe' ); ?></label></th>
				<td>
					<input type="number" min="1" step="1" name="default-number-of-questions" id="default-number-of-questions" class="small-text" value="<?php echo esc_attr( $settings['default-number-of-questions'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Used whenever a shortcode does not specify its own "questions" parameter. For Foreign Language Learning quizzes, this is the number of rounds attempted, not the number of words used.', 'azrcrv-qe' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="matching-round-min-words"><?php esc_html_e( 'Matching Round - Minimum Words', 'azrcrv-qe' ); ?></label></th>
				<td>
					<input type="number" min="<?php echo esc_attr( MATCHING_ROUND_MIN_WORDS_FLOOR ); ?>" step="1" name="matching-round-min-words" id="matching-round-min-words" class="small-text" value="<?php echo esc_attr( $settings['matching-round-min-words'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Foreign Language Learning quizzes only: the fewest word pairs a Matching Board round will use. Used whenever a shortcode does not specify its own "matching-min" parameter.', 'azrcrv-qe' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="matching-round-max-words"><?php esc_html_e( 'Matching Round - Maximum Words', 'azrcrv-qe' ); ?></label></th>
				<td>
					<input type="number" min="<?php echo esc_attr( MATCHING_ROUND_MIN_WORDS_FLOOR ); ?>" max="<?php echo esc_attr( MATCHING_ROUND_MAX_WORDS_CEILING ); ?>" step="1" name="matching-round-max-words" id="matching-round-max-words" class="small-text" value="<?php echo esc_attr( $settings['matching-round-max-words'] ); ?>" />
					<p class="description">
						<?php
						printf(
							/* translators: %d: the absolute maximum allowed value. */
							esc_html__( 'Foreign Language Learning quizzes only: the most word pairs a Matching Board round will use. Used whenever a shortcode does not specify its own "matching-max" parameter. Capped at %d.', 'azrcrv-qe' ),
							(int) MATCHING_ROUND_MAX_WORDS_CEILING
						);
						?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Save Settings', 'azrcrv-qe' ) ); ?>
</form>
