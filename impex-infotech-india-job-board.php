<?php
/**
 * Plugin Name:       Impex Infotech India Job Board
 * Description:       A simple job board by Impex Infotech. Publish job openings, list them anywhere with a shortcode, and receive applications through a built-in form.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            impexinfotechindia
 * Author URI:        https://profiles.wordpress.org/impexinfotechindia/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       impex-infotech-india-job-board
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

define( 'IMPEXJB_VERSION', '1.0.0' );
define( 'IMPEXJB_FILE', __FILE__ );
define( 'IMPEXJB_DIR', plugin_dir_path( __FILE__ ) );
define( 'IMPEXJB_URL', plugin_dir_url( __FILE__ ) );

require_once IMPEXJB_DIR . 'includes/helpers.php';
require_once IMPEXJB_DIR . 'includes/post-types.php';
require_once IMPEXJB_DIR . 'includes/frontend.php';
require_once IMPEXJB_DIR . 'includes/apply.php';
require_once IMPEXJB_DIR . 'includes/privacy.php';

if ( is_admin() ) {
	require_once IMPEXJB_DIR . 'includes/admin-job-meta.php';
	require_once IMPEXJB_DIR . 'includes/admin-applications.php';
	require_once IMPEXJB_DIR . 'includes/admin-settings.php';
}

/**
 * Activation: register the post types so their permalinks exist, store the
 * default settings, then flush the rewrite rules once.
 *
 * No database tables are created and nothing is printed.
 *
 * @return void
 */
function impexjb_activate() {
	impexjb_register_post_types();

	if ( false === get_option( 'impexjb_settings' ) ) {
		add_option( 'impexjb_settings', impexjb_default_settings() );
	}

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'impexjb_activate' );

/**
 * Deactivation: remove the plugin's rewrite rules. All content is kept.
 *
 * @return void
 */
function impexjb_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'impexjb_deactivate' );
