<?php
/**
 * Plugin Deactivator
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Deactivator {

	/**
	 * Run deactivation tasks.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'acbseo_cron_process_jobs' );
		wp_clear_scheduled_hook( 'acbseo_cron_cleanup_logs' );
	}
}

