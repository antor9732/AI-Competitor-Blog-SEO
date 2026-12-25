<?php
/**
 * Job Manager for Background Processing
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_Job_Manager {

	public const STATUS_QUEUED     = 'queued';
	public const STATUS_PROCESSING = 'processing';
	public const STATUS_COMPLETED  = 'completed';
	public const STATUS_FAILED     = 'failed';
	public const STATUS_CANCELLED  = 'cancelled';

	/**
	 * Create and queue a new background job.
	 *
	 * @param string $job_type
	 * @param array<string, mixed> $payload
	 * @return int Created Job ID
	 */
	public static function create_job( string $job_type, array $payload = array() ): int {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_jobs';

		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id'       => get_current_user_id(),
				'job_type'      => sanitize_text_field( $job_type ),
				'status'        => self::STATUS_QUEUED,
				'progress'      => 0,
				'payload'       => wp_json_encode( $payload ),
				'result'        => null,
				'attempts'      => 0,
				'max_attempts'  => 3,
				'error_message' => null,
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		$job_id = $inserted ? (int) $wpdb->insert_id : 0;

		// Immediately trigger a single background spawn if possible.
		if ( $job_id > 0 ) {
			self::trigger_async_spawn( $job_id );
		}

		return $job_id;
	}

	/**
	 * Get job record by ID.
	 *
	 * @param int $job_id
	 * @return array<string, mixed>|null
	 */
	public static function get_job( int $job_id ): ?array {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_jobs';
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $job_id ), ARRAY_A );

		if ( ! $row ) {
			return null;
		}

		$row['payload'] = ! empty( $row['payload'] ) ? (array) json_decode( $row['payload'], true ) : array();
		$row['result']  = ! empty( $row['result'] ) ? json_decode( $row['result'], true ) : array();

		return $row;
	}

	/**
	 * Update job record fields.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $data
	 * @return bool
	 */
	public static function update_job( int $job_id, array $data ): bool {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_jobs';

		$fields = array();
		$formats = array();

		if ( isset( $data['status'] ) ) {
			$fields['status'] = sanitize_text_field( $data['status'] );
			$formats[]        = '%s';
		}
		if ( isset( $data['progress'] ) ) {
			$fields['progress'] = min( 100, max( 0, intval( $data['progress'] ) ) );
			$formats[]          = '%d';
		}
		if ( isset( $data['result'] ) ) {
			$fields['result'] = wp_json_encode( $data['result'] );
			$formats[]        = '%s';
		}
		if ( isset( $data['attempts'] ) ) {
			$fields['attempts'] = intval( $data['attempts'] );
			$formats[]          = '%d';
		}
		if ( isset( $data['error_message'] ) ) {
			$fields['error_message'] = sanitize_textarea_field( $data['error_message'] );
			$formats[]               = '%s';
		}
		if ( isset( $data['started_at'] ) ) {
			$fields['started_at'] = $data['started_at'];
			$formats[]            = '%s';
		}
		if ( isset( $data['completed_at'] ) ) {
			$fields['completed_at'] = $data['completed_at'];
			$formats[]              = '%s';
		}

		if ( empty( $fields ) ) {
			return false;
		}

		$updated = $wpdb->update( $table, $fields, array( 'id' => $job_id ), $formats, array( '%d' ) );
		return false !== $updated;
	}

	/**
	 * Process queued jobs.
	 *
	 * The loopback worker passes the job it was spawned for, so an older job
	 * still waiting in the queue cannot delay it. Cron works through the backlog.
	 *
	 * @param int $job_id Specific job to run, or 0 for the queue.
	 */
	public static function process_queue( int $job_id = 0 ): void {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_jobs';

		self::recover_stuck_jobs();

		if ( $job_id > 0 ) {
			$job = self::get_job( $job_id );
			if ( $job ) {
				self::execute_job( $job ); // Does nothing unless the job is still queued.
			}
			return;
		}

		$start = time();
		do {
			$next = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT id FROM %i WHERE status = 'queued' AND attempts < max_attempts ORDER BY id ASC LIMIT 1", $table )
			);
			$job  = $next ? self::get_job( $next ) : null;
			if ( ! $job ) {
				return;
			}
			self::execute_job( $job );
		} while ( time() - $start < 30 );
	}

	/**
	 * Requeue jobs whose worker died (timeout or fatal error).
	 */
	private static function recover_stuck_jobs(): void {
		global $wpdb;

		$table  = $wpdb->prefix . 'acbseo_jobs';
		$cutoff = wp_date( 'Y-m-d H:i:s', time() - 15 * MINUTE_IN_SECONDS );

		$wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'failed', error_message = 'Job timed out.' WHERE status = 'processing' AND started_at < %s AND attempts >= max_attempts", $table, $cutoff ) );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'queued' WHERE status = 'processing' AND started_at < %s", $table, $cutoff ) );
	}

	/**
	 * Delete finished jobs older than the given number of days.
	 */
	public static function cleanup_old_jobs( int $days ): void {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE status IN ('completed','failed','cancelled') AND created_at < %s",
				$wpdb->prefix . 'acbseo_jobs',
				wp_date( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS )
			)
		);
	}

	/**
	 * Secret that authorizes the loopback worker request.
	 */
	public static function spawn_token(): string {
		$secret = (string) get_option( 'acbseo_spawn_secret', '' );
		if ( '' === $secret ) {
			add_option( 'acbseo_spawn_secret', wp_generate_password( 64, false ), '', false );
			$secret = (string) get_option( 'acbseo_spawn_secret', '' );
		}
		return $secret;
	}

	/**
	 * Execute a single job payload.
	 *
	 * @param array<string, mixed> $job
	 * @return bool Success flag
	 */
	public static function execute_job( array $job ): bool {
		$job_id = (int) $job['id'];
		$type   = (string) $job['job_type'];

		global $wpdb;
		$table = $wpdb->prefix . 'acbseo_jobs';

		// Atomic claim so two workers can never run the same job.
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'processing', attempts = attempts + 1, started_at = %s, progress = 5 WHERE id = %d AND status = 'queued'", $table, current_time( 'mysql' ), $job_id ) );
		if ( 1 !== $claimed ) {
			return false;
		}

		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- AI generation in a background job can take minutes.
		}

		// Run as the user who queued the job (post author, usage logs, permissions).
		$previous_user = get_current_user_id();
		wp_set_current_user( (int) $job['user_id'] );

		try {
			$result = match ( $type ) {
				'blog_generation'      => ACBS_Blog_Generator::run_job_workflow( $job_id, $job['payload'] ),
				'competitor_discovery' => ACBS_Competitor_Manager::run_discovery_job( $job_id, $job['payload'] ),
				'competitor_crawl'     => ACBS_Competitor_Manager::run_crawl_job( $job_id, $job['payload'] ),
				'seo_analysis'         => ACBS_SEO_Analyzer::run_job_analysis( $job_id, $job['payload'] ),
				'similarity_check'     => ACBS_Similarity_Checker::run_job_check( $job_id, $job['payload'] ),
				'image_generation'     => ACBS_Image_Service::run_job_generation( $job_id, $job['payload'] ),
				default                => array( 'message' => "Job type {$type} completed successfully." ),
			};

			if ( is_array( $result ) && isset( $result['success'] ) && ! $result['success'] ) {
				self::update_job(
					$job_id,
					array(
						'status'        => self::STATUS_FAILED,
						'error_message' => $result['message'] ?? 'Job execution failed.',
					)
				);
				return false;
			}

			self::update_job(
				$job_id,
				array(
					'status'       => self::STATUS_COMPLETED,
					'progress'     => 100,
					'result'       => $result,
					'completed_at' => current_time( 'mysql' ),
				)
			);

			return true;
		} catch ( Throwable $e ) {
			self::update_job(
				$job_id,
				array(
					'status'        => self::STATUS_FAILED,
					'error_message' => $e->getMessage(),
				)
			);
			return false;
		} finally {
			wp_set_current_user( $previous_user );
		}
	}

	/**
	 * Non-blocking HTTP request to self REST endpoint to spawn job processing immediately.
	 */
	private static function trigger_async_spawn( int $job_id ): void {
		$url = rest_url( 'acbs/v1/jobs/process-spawn' );
		wp_remote_post(
			$url,
			array(
				'blocking'  => false,
				'timeout'   => 1,
				// Loopback to this site: follow core's own setting for local requests.
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				'headers'   => array( 'X-ACBSEO-Spawn' => self::spawn_token() ),
				'body'      => array( 'job_id' => $job_id ),
			)
		);
	}
}

