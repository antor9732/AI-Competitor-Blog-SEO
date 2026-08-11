<?php
/**
 * Plugin Activator
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Activator {

	/**
	 * Run activation tasks.
	 */
	public static function activate(): void {
		require_once ACBS_PATH . 'includes/acbseo-class-db.php';
		require_once ACBS_PATH . 'includes/acbseo-class-permissions.php';
		require_once ACBS_PATH . 'includes/acbseo-class-settings.php';

		// Create DB tables.
		ACBS_DB::create_tables();

		// Assign role capabilities.
		ACBS_Permissions::add_capabilities();

		// Init default settings if empty.
		if ( false === get_option( ACBS_Settings::OPTION_NAME ) ) {
			update_option( ACBS_Settings::OPTION_NAME, ACBS_Settings::get_defaults() );
		}

		// Schedule cron tasks.
		if ( ! wp_next_scheduled( 'acbseo_cron_process_jobs' ) ) {
			wp_schedule_event( time(), 'every_minute', 'acbseo_cron_process_jobs' );
		}

		if ( ! wp_next_scheduled( 'acbseo_cron_cleanup_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'acbseo_cron_cleanup_logs' );
		}

		update_option( 'acbseo_installed_version', ACBS_VERSION );
	}
}

