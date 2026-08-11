<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Load DB class for table dropping if option enabled.
$settings = get_option( 'acbseo_settings', array() );

if ( ! empty( $settings['delete_data_on_uninstall'] ) ) {
	global $wpdb;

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

	// Delete options.
	delete_option( 'acbseo_settings' );
	delete_option( 'acbseo_db_version' );
	delete_option( 'acbseo_installed_version' );

	// Clear scheduled cron events.
	wp_clear_scheduled_hook( 'acbseo_cron_process_jobs' );
	wp_clear_scheduled_hook( 'acbseo_cron_cleanup_logs' );
}

