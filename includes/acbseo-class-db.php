<?php
/**
 * Database Management & Migrations
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_DB {

	/**
	 * Create or update database schema.
	 */
	public static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Table 1: Competitors.
		$tbl_competitors = $wpdb->prefix . 'acbseo_competitors';
		$sql_competitors = "CREATE TABLE {$tbl_competitors} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			domain VARCHAR(255) NOT NULL,
			name VARCHAR(255) NOT NULL,
			niche VARCHAR(255) DEFAULT '',
			level ENUM('top','medium','lower') NOT NULL DEFAULT 'medium',
			rank_score DECIMAL(5,2) DEFAULT 0.00,
			source ENUM('manual','ai') DEFAULT 'manual',
			status ENUM('active','paused','removed') DEFAULT 'active',
			last_crawled_at DATETIME NULL DEFAULT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY domain (domain),
			KEY level (level),
			KEY status (status)
		) {$charset_collate};";

		// Table 2: Competitor Content.
		$tbl_content = $wpdb->prefix . 'acbseo_competitor_content';
		$sql_content = "CREATE TABLE {$tbl_content} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			competitor_id BIGINT UNSIGNED NOT NULL,
			url VARCHAR(2048) NOT NULL,
			title TEXT NOT NULL,
			content LONGTEXT NOT NULL,
			content_hash VARCHAR(64) DEFAULT '',
			content_snippet TEXT,
			keywords TEXT,
			published_at DATETIME NULL DEFAULT NULL,
			source_type VARCHAR(50) DEFAULT 'rss',
			last_seen_at DATETIME NULL DEFAULT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY competitor_id (competitor_id),
			KEY published_at (published_at),
			UNIQUE KEY comp_url (competitor_id, url(191))
		) {$charset_collate};";

		// Table 3: API Logs.
		$tbl_logs = $wpdb->prefix . 'acbseo_api_logs';
		$sql_logs = "CREATE TABLE {$tbl_logs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			job_id BIGINT UNSIGNED DEFAULT 0,
			provider VARCHAR(50) NOT NULL DEFAULT 'sandbox',
			operation VARCHAR(100) NOT NULL,
			model VARCHAR(100) NOT NULL DEFAULT '',
			request_id VARCHAR(100) DEFAULT '',
			input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
			output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
			cached_tokens INT UNSIGNED NOT NULL DEFAULT 0,
			total_tokens INT UNSIGNED NOT NULL DEFAULT 0,
			estimated_cost DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
			currency VARCHAR(10) NOT NULL DEFAULT 'USD',
			status VARCHAR(20) NOT NULL DEFAULT 'success',
			error_code VARCHAR(100) DEFAULT '',
			latency_ms INT UNSIGNED DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY provider (provider),
			KEY created_at (created_at)
		) {$charset_collate};";

		// Table 4: Jobs.
		$tbl_jobs = $wpdb->prefix . 'acbseo_jobs';
		$sql_jobs = "CREATE TABLE {$tbl_jobs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			job_type VARCHAR(50) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'queued',
			progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
			payload LONGTEXT,
			result LONGTEXT,
			attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
			max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
			error_message TEXT,
			created_at DATETIME NOT NULL,
			started_at DATETIME NULL DEFAULT NULL,
			completed_at DATETIME NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY job_type (job_type),
			KEY created_at (created_at)
		) {$charset_collate};";

		// Table 5: SEO Audits.
		$tbl_audits = $wpdb->prefix . 'acbseo_seo_audits';
		$sql_audits = "CREATE TABLE {$tbl_audits} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			score TINYINT UNSIGNED NOT NULL DEFAULT 0,
			primary_keyword VARCHAR(255) DEFAULT '',
			analysis LONGTEXT,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY score (score)
		) {$charset_collate};";

		// Table 6: Similarity Results.
		$tbl_similarity = $wpdb->prefix . 'acbseo_similarity_results';
		$sql_similarity = "CREATE TABLE {$tbl_similarity} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			competitor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			similarity_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
			matching_blocks LONGTEXT,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY competitor_id (competitor_id)
		) {$charset_collate};";

		dbDelta( $sql_competitors );
		dbDelta( $sql_content );
		dbDelta( $sql_logs );
		dbDelta( $sql_jobs );
		dbDelta( $sql_audits );
		dbDelta( $sql_similarity );

		update_option( 'acbseo_db_version', ACBS_DB_VERSION );
	}

	/**
	 * Check DB version and run migrations if needed.
	 */
	public static function check_migration(): void {
		$installed_ver = get_option( 'acbseo_db_version', '0.0.0' );
		if ( version_compare( $installed_ver, ACBS_DB_VERSION, '<' ) ) {
			self::create_tables();
			self::migrate_retired_models();
			if ( '0.0.0' === $installed_ver ) {
				// Network-activated sites never run the activation hook.
				ACBS_Permissions::add_capabilities();
			}
		}
	}

	/**
	 * Replace saved OpenAI models that have been shut down or are about to be.
	 */
	private static function migrate_retired_models(): void {
		$settings = get_option( 'acbseo_settings' );
		if ( ! is_array( $settings ) ) {
			return;
		}
		if ( in_array( $settings['image_model'] ?? '', array( 'dall-e-2', 'dall-e-3' ), true ) ) {
			$settings['image_model'] = 'gpt-image-2.6-flare';
		}
		if ( in_array( $settings['text_model'] ?? '', array( 'gpt-4o', 'gpt-4o-mini' ), true ) ) {
			$settings['text_model'] = 'gpt-6-luna';
		}
		update_option( 'acbseo_settings', $settings );
	}
}

