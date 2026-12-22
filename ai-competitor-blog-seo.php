<?php
/**
 * Plugin Name:       AI Competitor Blog SEO
 * Plugin URI:        https://example.com/ai-competitor-blog-seo
 * Description:       AI-assisted competitor intelligence, content-gap discovery, SEO analysis, similarity auditing, and AI blog generation.
 * Version:           1.1.0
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
define( 'ACBS_VERSION', '1.1.0' );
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
function activate_ai_competitor_blog_seo(): void {
	ACBS_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_ai_competitor_blog_seo(): void {
	ACBS_Deactivator::deactivate();
}

/**
 * The code that runs during plugin uninstallation.
 */
function uninstall_ai_competitor_blog_seo(): void {
	global $wpdb;

	wp_clear_scheduled_hook( 'acbseo_cron_process_jobs' );
	wp_clear_scheduled_hook( 'acbseo_cron_cleanup_logs' );

	// Keep user data unless the admin explicitly opted in to delete it.
	$settings = get_option( 'acbseo_settings', array() );
	if ( empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	require_once ACBS_PATH . 'includes/acbseo-class-permissions.php';
	ACBS_Permissions::remove_capabilities();
	delete_option( 'acbseo_spawn_secret' );

	$tables = array(
		$wpdb->prefix . 'acbseo_competitors',
		$wpdb->prefix . 'acbseo_competitor_content',
		$wpdb->prefix . 'acbseo_api_logs',
		$wpdb->prefix . 'acbseo_jobs',
		$wpdb->prefix . 'acbseo_seo_audits',
		$wpdb->prefix . 'acbseo_similarity_results',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}

	delete_option( 'acbseo_settings' );
	delete_option( 'acbseo_db_version' );
	delete_option( 'acbseo_installed_version' );
}

register_activation_hook( __FILE__, 'activate_ai_competitor_blog_seo' );
register_deactivation_hook( __FILE__, 'deactivate_ai_competitor_blog_seo' );
register_uninstall_hook( __FILE__, 'uninstall_ai_competitor_blog_seo' );

/**
 * Execution of the plugin.
 */
function run_ai_competitor_blog_seo(): ACBS_Core {
	$plugin = ACBS_Core::get_instance();
	$plugin->run();
	return $plugin;
}

run_ai_competitor_blog_seo();

