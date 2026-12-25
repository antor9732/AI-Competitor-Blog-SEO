<?php
/**
 * Plugin Name:       AI Competitor Blog SEO
 * Plugin URI:        https://github.com/antor9732/AI-Competitor-Blog-SEO
 * Description:       AI-assisted competitor intelligence, content-gap discovery, SEO analysis, similarity auditing, and AI blog generation.
 * Version:           1.1.1
 * Author:            MD. Mahmudul Hasan
 * Author URI:        https://profiles.wordpress.org/mahmudul47/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-competitor-blog-seo
 * Requires at least: 6.2
 * Requires PHP:      8.1
 *
 * @package           AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Plugin constants.
define( 'ACBS_VERSION', '1.1.1' );
define( 'ACBS_DB_VERSION', '1.1.0' );
define( 'ACBS_FILE', __FILE__ );
define( 'ACBS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ACBS_URL', plugin_dir_url( __FILE__ ) );
define( 'ACBS_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoload plugin classes.
 */
require_once ACBS_PATH . 'includes/acbseo-class-core.php';
require_once ACBS_PATH . 'includes/acbseo-class-activator.php';
require_once ACBS_PATH . 'includes/acbseo-class-deactivator.php';

/**
 * The code that runs during plugin activation.
 */
function acbseo_activate(): void {
	ACBS_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function acbseo_deactivate(): void {
	ACBS_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'acbseo_activate' );
register_deactivation_hook( __FILE__, 'acbseo_deactivate' );

/**
 * Execution of the plugin.
 */
function acbseo_run(): ACBS_Core {
	$plugin = ACBS_Core::get_instance();
	$plugin->run();
	return $plugin;
}

acbseo_run();
