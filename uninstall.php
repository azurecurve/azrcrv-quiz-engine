<?php

// Check that code was called from ClassicPress with uninstallation constant declared.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Hard-coded rather than referencing the plugin's constants: ClassicPress
// calls uninstall.php standalone, without loading the main plugin file
// first, so those constants are never defined here. These are the literal
// option name and post type this plugin has always used (see
// SETTINGS_OPTION_NAME and QUIZ_POST_TYPE in the main plugin file).
$option_name    = 'azrcrv-qe';
$quiz_post_type = 'azrcrv-qe-quiz';

/**
 * Delete the plugin's settings option and every uploaded quiz (and its
 * postmeta) for the current site.
 */
function azrcrv_qe_uninstall_cleanup( $option_name, $quiz_post_type ) {

	delete_option( $option_name );

	$quiz_ids = get_posts(
		array(
			'post_type'      => $quiz_post_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $quiz_ids as $quiz_id ) {
		wp_delete_post( $quiz_id, true );
	}
}

// Remove from single site.
if ( ! is_multisite() ) {

	azrcrv_qe_uninstall_cleanup( $option_name, $quiz_post_type );

	// Remove from every site on a multisite network.
} else {
	global $wpdb;

	$site_ids         = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
	$original_site_id = get_current_blog_id();

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );

		azrcrv_qe_uninstall_cleanup( $option_name, $quiz_post_type );
	}

	switch_to_blog( $original_site_id );
}
