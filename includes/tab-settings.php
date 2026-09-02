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
					<p class="description"><?php esc_html_e( 'Used whenever a shortcode does not specify its own "questions" parameter.', 'azrcrv-qe' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Save Settings', 'azrcrv-qe' ) ); ?>
</form>
