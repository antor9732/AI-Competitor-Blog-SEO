<?php
/**
 * Plugin Name:       AI Competitor Blog SEO
 * Plugin URI:        https://example.com/ai-competitor-blog-seo
 * Description:       AI-assisted competitor intelligence, content-gap discovery, SEO analysis, similarity auditing, and AI blog generation.
 * Version:           1.0.0
 * Author:            MD. Mahmudul Hasan
 * Author URI:        https://profiles.wordpress.org/mahmudul47/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-competitor-blog-seo
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      8.1
 *
 * @package           AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Plugin constants.
define( 'ACBS_VERSION', '1.0.0' );
define( 'ACBS_DB_VERSION', '1.0.0' );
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
function activate_ai_competitor_blog_seo(): void {
	ACBS_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_ai_competitor_blog_seo(): void {
	ACBS_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_ai_competitor_blog_seo' );
register_deactivation_hook( __FILE__, 'deactivate_ai_competitor_blog_seo' );

/**
 * Execution of the plugin.
 */
function run_ai_competitor_blog_seo(): ACBS_Core {
	$plugin = ACBS_Core::get_instance();
	$plugin->run();
	return $plugin;
}

run_ai_competitor_blog_seo();

