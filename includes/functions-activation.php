<?php
/*
	activation / deactivation functions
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

/**
 * Plugin activation. The custom post type used to store quizzes
 * (QUIZ_POST_TYPE) is registered on 'init' (see functions-quizzes.php) so it
 * is always available; it is re-registered here too, before flushing rewrite
 * rules, since a private/non-public post type still benefits from a clean
 * flush on activation in case a future version adds any public-facing
 * rewrite rules for it. The settings option is created lazily on first read
 * via wp_parse_args() against the built-in defaults (see
 * functions-settings.php), so there is nothing to set up for it here.
 */
function activate_plugin() {
	register_quiz_post_type();
	flush_rewrite_rules();
}

/**
 * Plugin deactivation. Deliberately does NOT delete any uploaded quizzes or
 * the settings option - deactivating a plugin should not lose the admin's
 * content or configuration; that only happens on uninstall (see
 * uninstall.php).
 */
function deactivate_plugin() {
	flush_rewrite_rules();
}
