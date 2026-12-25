<?php
/**
 * Competitor Management Service
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_Competitor_Manager {

	public const LIMIT_TOP    = 15;
	public const LIMIT_MEDIUM = 15;
	public const LIMIT_LOWER  = 15;

	/**
	 * Normalize domain string (removes http/https, trailing slashes, www).
	 *
	 * @param string $domain
	 * @return string
	 */
	public static function normalize_domain( string $domain ): string {
		$domain = trim( strtolower( $domain ) );
		$domain = (string) preg_replace( '#^[a-z]+://#', '', $domain );
		$domain = (string) preg_replace( '#[/?\#].*$#', '', $domain );
		$domain = (string) preg_replace( '#^www\.#', '', $domain );

		return strlen( $domain ) <= 253 && preg_match( '/^([\p{L}\p{N}\p{M}]([\p{L}\p{N}\p{M}-]*[\p{L}\p{N}\p{M}])?\.)+[\p{L}\p{M}]{2,}$/u', $domain ) ? $domain : '';
	}

	/**
	 * Count active competitors for a specific tier.
	 *
	 * @param string $level 'top', 'medium', or 'lower'
	 * @return int
	 */
	public static function count_tier( string $level ): int {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_competitors';
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE level = %s AND status != 'removed'",
				$table,
				$level
			)
		);

		return intval( $count ?? 0 );
	}

	/**
	 * Add a new competitor.
	 *
	 * @param string $raw_domain
	 * @param string $name
	 * @param string $niche
	 * @param string $level 'top', 'medium', 'lower'
	 * @param string $source 'manual', 'ai'
	 * @return array{success: bool, code?: string, message?: string, id?: int}
	 */
	public static function add_competitor( string $raw_domain, string $name, string $niche = '', string $level = 'medium', string $source = 'manual' ): array {
		global $wpdb;

		$domain = self::normalize_domain( $raw_domain );
		$name   = mb_substr( $name, 0, 255 );
		$niche  = mb_substr( $niche, 0, 255 );

		if ( '' === $domain ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_invalid_domain',
				'message' => 'Please provide a valid domain name (e.g. example.com).',
			);
		}

		$level = in_array( $level, array( 'top', 'medium', 'lower' ), true ) ? $level : 'medium';
		$max_limit = match ( $level ) {
			'top'   => self::LIMIT_TOP,
			'lower' => self::LIMIT_LOWER,
			default => self::LIMIT_MEDIUM,
		};

		// Server-side tier cap validation.
		$current_count = self::count_tier( $level );
		if ( $current_count >= $max_limit ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_tier_limit_reached',
				'message' => "Maximum limit of {$max_limit} competitors reached for the " . strtoupper( $level ) . " tier.",
			);
		}

		$table = $wpdb->prefix . 'acbseo_competitors';

		// Duplicate check.
		$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT id, status FROM %i WHERE domain = %s', $table, $domain ) );
		if ( $existing && 'removed' !== $existing->status ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_duplicate_domain',
				'message' => "Competitor domain '{$domain}' is already registered.",
			);
		}

		if ( $existing ) {
			// Restore a previously removed competitor.
			$wpdb->update(
				$table,
				array(
					'name'       => sanitize_text_field( ! empty( $name ) ? $name : $domain ),
					'niche'      => sanitize_text_field( $niche ),
					'level'      => $level,
					'status'     => 'active',
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'id' => (int) $existing->id )
			);
			ACBS_Job_Manager::create_job( 'competitor_crawl', array( 'competitor_id' => (int) $existing->id ) );

			return array(
				'success' => true,
				'id'      => (int) $existing->id,
				'message' => "Competitor '{$domain}' restored successfully.",
			);
		}

		$inserted = $wpdb->insert(
			$table,
			array(
				'domain'          => $domain,
				'name'            => sanitize_text_field( ! empty( $name ) ? $name : $domain ),
				'niche'           => sanitize_text_field( $niche ),
				'level'           => $level,
				'rank_score'      => 75.0,
				'source'          => in_array( $source, array( 'manual', 'ai' ), true ) ? $source : 'manual',
				'status'          => 'active',
				'last_crawled_at' => null,
				'created_at'      => current_time( 'mysql' ),
				'updated_at'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%f', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( ! $inserted ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_db_error',
				'message' => 'Failed to save competitor record into database.',
			);
		}

		$competitor_id = (int) $wpdb->insert_id;

		// Immediately trigger background RSS crawl job.
		ACBS_Job_Manager::create_job( 'competitor_crawl', array( 'competitor_id' => $competitor_id ) );

		return array(
			'success' => true,
			'id'      => $competitor_id,
			'message' => "Competitor '{$domain}' added successfully.",
		);
	}

	/**
	 * Get list of competitors formatted by tier.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function get_competitors_by_tier(): array {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_competitors';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status != 'removed' ORDER BY rank_score DESC", $table ), ARRAY_A );

		$grouped = array(
			'top'    => array(),
			'medium' => array(),
			'lower'  => array(),
		);

		foreach ( $rows as $row ) {
			$lvl = $row['level'] ?? 'medium';
			if ( isset( $grouped[ $lvl ] ) ) {
				$grouped[ $lvl ][] = $row;
			}
		}

		return $grouped;
	}

	/**
	 * Run AI-assisted competitor discovery flow.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function run_discovery_job( int $job_id, array $payload ): array {
		$site_title = get_bloginfo( 'name' );
		$categories = get_categories( array( 'number' => 10, 'fields' => 'names' ) );

		$req = array(
			'task'  => 'competitor_discovery',
			'topic' => $site_title . ' ' . implode( ', ', $categories ),
		);
		$req['prompt'] = 'Suggest up to 8 real competitor blogs for a website named "' . $site_title . '" with these categories: ' . implode( ', ', $categories ) . '. ' .
			'Return JSON: {"suggestions":[{"domain":"example.com","name":"","niche":"","level":"top|medium|lower"}]}';

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 50 ) );

		$ai_res = ACBS_AI_Service::generate_structured( $req, 'competitor_discovery', $job_id );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 90 ) );

		if ( empty( $ai_res['success'] ) ) {
			return array(
				'success' => false,
				'message' => $ai_res['message'] ?? 'Competitor discovery failed.',
			);
		}

		return array(
			'success'     => true,
			'suggestions' => $ai_res['data']['suggestions'] ?? array(),
		);
	}

	/**
	 * A sitemap index only lists other sitemaps: read a few of them, posts first.
	 *
	 * @param string $body Sitemap index XML.
	 * @return array<int, array<string, mixed>>
	 */
	private static function fetch_sitemap_index( string $body ): array {
		$children = ACBS_Content_Fetcher::parse_sitemap_index( $body );
		usort( $children, static fn( string $a, string $b ): int => (int) str_contains( $b, 'post' ) <=> (int) str_contains( $a, 'post' ) );

		foreach ( array_slice( $children, 0, 3 ) as $child ) {
			$res = ACBS_Content_Fetcher::safe_fetch( $child );
			if ( $res['success'] && ! empty( $res['body'] ) ) {
				$items = ACBS_Content_Fetcher::parse_feed_or_sitemap( $res['body'] );
				if ( $items ) {
					return $items;
				}
			}
		}

		return array();
	}

	/**
	 * Delete cached articles that are too old or belong to removed competitors.
	 */
	public static function cleanup_old_content( int $days ): void {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE last_seen_at < %s OR competitor_id IN (SELECT id FROM %i WHERE status = 'removed')",
				$wpdb->prefix . 'acbseo_competitor_content',
				wp_date( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
				$wpdb->prefix . 'acbseo_competitors'
			)
		);
	}

	/**
	 * Crawl competitor RSS / Sitemap feed safely.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function run_crawl_job( int $job_id, array $payload ): array {
		global $wpdb;

		$comp_id = intval( $payload['competitor_id'] ?? 0 );
		if ( $comp_id <= 0 ) {
			return array( 'success' => false, 'message' => 'Invalid competitor ID.' );
		}

		$tbl_comp = $wpdb->prefix . 'acbseo_competitors';
		$competitor = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $tbl_comp, $comp_id ), ARRAY_A );

		if ( ! $competitor ) {
			return array( 'success' => false, 'message' => 'Competitor not found.' );
		}

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 20 ) );

		$domain = $competitor['domain'];
		$target_urls = array(
			"https://{$domain}/feed/",
			"https://{$domain}/rss.xml",
			"https://{$domain}/sitemap.xml",
			"https://{$domain}/wp-sitemap.xml",
		);

		$fetched_items = array();
		$fetch_errors  = array();
		$any_response  = false;

		foreach ( $target_urls as $target_url ) {
			$res = ACBS_Content_Fetcher::safe_fetch( $target_url );
			if ( ! $res['success'] ) {
				$fetch_errors[] = $res['message'] ?? 'Request failed.';
				continue;
			}
			$any_response = true;
			if ( ! empty( $res['body'] ) ) {
				$parsed = ACBS_Content_Fetcher::parse_feed_or_sitemap( $res['body'] );
				if ( empty( $parsed ) ) {
					$parsed = self::fetch_sitemap_index( $res['body'] );
				}
				if ( ! empty( $parsed ) ) {
					$fetched_items = $parsed;
					break;
				}
			}
		}

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 60 ) );

		if ( empty( $fetched_items ) ) {
			return array(
				'success' => false,
				'message' => "No readable RSS feed or sitemap found for {$domain}." . ( ! $any_response && $fetch_errors ? ' ' . $fetch_errors[0] : '' ),
			);
		}

		$tbl_content = $wpdb->prefix . 'acbseo_competitor_content';
		$saved_count = 0;

		foreach ( $fetched_items as $item ) {
			$url          = esc_url_raw( $item['url'] );
			$title        = sanitize_text_field( $item['title'] );
			$content      = sanitize_textarea_field( $item['content'] );
			$hash         = md5( $content );
			$snippet      = mb_substr( $content, 0, 300 );
			$published_at = $item['published_at'] ?? current_time( 'mysql' );

			$inserted = $wpdb->replace(
				$tbl_content,
				array(
					'competitor_id'   => $comp_id,
					'url'             => $url,
					'title'           => $title,
					'content'         => $content,
					'content_hash'    => $hash,
					'content_snippet' => $snippet,
					'keywords'        => '',
					'published_at'    => $published_at,
					'source_type'     => 'rss',
					'last_seen_at'    => current_time( 'mysql' ),
					'created_at'      => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);

			if ( $inserted ) {
				$saved_count++;
			}
		}

		// Update competitor last_crawled_at.
		$wpdb->update(
			$tbl_comp,
			array( 'last_crawled_at' => current_time( 'mysql' ) ),
			array( 'id' => $comp_id ),
			array( '%s' ),
			array( '%d' )
		);

		return array(
			'success'     => true,
			'saved_count' => $saved_count,
			'message'     => "Successfully fetched and updated {$saved_count} articles from {$domain}.",
		);
	}
}

