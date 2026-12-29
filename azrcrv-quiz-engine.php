<?php
/**
 * ------------------------------------------------------------------------------
 * Plugin Name:		Quiz Engine
 * Description:		Upload and manage standard question/answer, bidirectional foreign-language vocabulary and interactive foreign-language learning quizzes via a shortcode.
 * Version:			1.0.0
 * Requires CP:		1.0
 * Requires PHP:	8.2
 * Author:			azurecurve
 * Author URI:		https://development.azurecurve.co.uk/classicpress-plugins/
 * Plugin URI:		https://development.azurecurve.co.uk/classicpress-plugins/quiz-engine/
 * Donate link:		https://development.azurecurve.co.uk/support-development/
 * Text Domain:		azrcrv-qe
 * Domain Path:		/assets/languages
 * License:			GPLv2 or later
 * License URI:		http://www.gnu.org/licenses/gpl-2.0.html
 * ------------------------------------------------------------------------------
 * This is free software released under the terms of the General Public License,
 * version 2, or later. It is distributed WITHOUT ANY WARRANTY; without even the
 * implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. Full
 * text of the license is available at https://www.gnu.org/licenses/gpl-2.0.html.
 * ------------------------------------------------------------------------------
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
 * Define constants.
 */
const DEVELOPER_SHORTNAME = 'azurecurve';
const DEVELOPER_NAME      = DEVELOPER_SHORTNAME . ' | Development';
const DEVELOPER_RAW_LINK  = 'https://development.azurecurve.co.uk/classicpress-plugins/';
const DEVELOPER_LINK      = '<a href="' . DEVELOPER_RAW_LINK . '">' . DEVELOPER_NAME . '</a>';

const PLUGIN_VERSION = '1.0.0';
const PLUGIN_NAME       = 'Quiz Engine';
const PLUGIN_SHORT_SLUG = 'quiz-engine';
const PLUGIN_SLUG       = 'azrcrv-' . PLUGIN_SHORT_SLUG;
const PLUGIN_HYPHEN     = 'azrcrv-qe';
const PLUGIN_UNDERSCORE = 'azrcrv_qe';
const PLUGIN_FILE       = __FILE__;

// Option name under which the site-wide default-number-of-questions setting
// is stored (see includes/functions-settings.php). Kept as its own named
// constant, matching the rest of the azurecurve plugin family, rather than
// referencing the PLUGIN_HYPHEN literal directly at each call site.
const SETTINGS_OPTION_NAME = PLUGIN_HYPHEN;

// Post type under which each uploaded quiz is stored (see
// includes/functions-quizzes.php). Private/non-public - reachable only
// through this plugin's own Quizzes tab, never through the standard Posts
// screens, REST API, or front-end queries.
const QUIZ_POST_TYPE = PLUGIN_HYPHEN . '-quiz';

/**
 * Load the remote update client, which integrates with azurecurve's own
 * Update Manager server so this plugin updates the same way as the rest of
 * the azurecurve plugin family.
 */
require_once dirname( PLUGIN_FILE ) . '/libraries/updateclient/UpdateClient.class.php';

/**
 * Load activation/deactivation functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-activation.php';

/**
 * Load settings (default-number-of-questions) functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-settings.php';

/**
 * Load quiz storage: post type registration plus the upload/list/delete
 * handlers behind the Quizzes tab.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-quizzes.php';

/**
 * Load the built-in table of languages available for a quiz's
 * special-character button row.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-languages.php';

/**
 * Load the [azrcrv-qe] shortcode registration and front-end rendering.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-shortcodes.php';

/**
 * Load admin menu functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-menu.php';

/**
 * Load custom plugin icon/banner path functions, used by Update Manager.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-plugin-images.php';

/**
 * Load the shared azurecurve cross-plugin menu: populates this plugin's
 * entry into the shared directory of azurecurve plugins, and (if not
 * already added by another azurecurve plugin on this site) registers the
 * shared top-level "azurecurve" admin menu page that lists them all. This
 * plugin is reachable only via that shared menu, not its own top-level
 * ClassicPress admin menu page.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/azurecurve-menu-populate.php';
require_once dirname( PLUGIN_FILE ) . '/includes/azurecurve-menu-display.php';

/**
 * Load admin/front-end script/style enqueue functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-scripts.php';

/**
 * Load language functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-language.php';

/**
 * Load setup of activation/deactivation hooks, actions and filters. This is
 * required last, since it references functions declared in the files above.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/setup.php';
