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

		// Schedule cron tasks (the custom interval must be registered first).
		require_once ACBS_PATH . 'includes/acbseo-class-core.php';
		add_filter( 'cron_schedules', array( 'ACBS_Core', 'add_cron_schedules' ) );
		ACBS_Core::ensure_cron_events();

		update_option( 'acbseo_installed_version', ACBS_VERSION );
	}
}

