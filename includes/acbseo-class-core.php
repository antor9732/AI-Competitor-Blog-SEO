<?php
/**
 * Plugin Core Singleton Orchestrator
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Core {

	private static ?ACBS_Core $instance = null;

	/**
	 * Get Singleton Instance.
	 */
	public static function get_instance(): ACBS_Core {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_dependencies();
	}

	/**
	 * Require all required component class files.
	 */
	private function load_dependencies(): void {
		require_once ACBS_PATH . 'includes/acbseo-class-db.php';
		require_once ACBS_PATH . 'includes/acbseo-class-permissions.php';
		require_once ACBS_PATH . 'includes/acbseo-class-settings.php';
		require_once ACBS_PATH . 'includes/acbseo-class-cache.php';
		require_once ACBS_PATH . 'includes/acbseo-class-pricing-service.php';
		require_once ACBS_PATH . 'includes/acbseo-class-usage-logger.php';
		require_once ACBS_PATH . 'includes/ai/acbseo-interface-ai-provider.php';
		require_once ACBS_PATH . 'includes/ai/acbseo-class-sandbox-provider.php';
		require_once ACBS_PATH . 'includes/ai/acbseo-class-openai-provider.php';
		require_once ACBS_PATH . 'includes/ai/acbseo-class-ai-service.php';
		require_once ACBS_PATH . 'includes/acbseo-class-job-manager.php';
		require_once ACBS_PATH . 'includes/acbseo-class-content-fetcher.php';
		require_once ACBS_PATH . 'includes/acbseo-class-competitor-manager.php';
		require_once ACBS_PATH . 'includes/acbseo-class-keyword-service.php';
		require_once ACBS_PATH . 'includes/acbseo-class-seo-analyzer.php';
		require_once ACBS_PATH . 'includes/acbseo-class-similarity-checker.php';
		require_once ACBS_PATH . 'includes/acbseo-class-media-service.php';
		require_once ACBS_PATH . 'includes/acbseo-class-image-service.php';
		require_once ACBS_PATH . 'includes/acbseo-class-blog-generator.php';
		require_once ACBS_PATH . 'includes/acbseo-class-analytics.php';
		require_once ACBS_PATH . 'includes/acbseo-class-settings-exporter.php';

		// REST API Controllers.
		require_once ACBS_PATH . 'rest/acbseo-class-rest-controller.php';
		require_once ACBS_PATH . 'rest/acbseo-class-rest-dashboard.php';
		require_once ACBS_PATH . 'rest/acbseo-class-rest-competitors.php';
		require_once ACBS_PATH . 'rest/acbseo-class-rest-blog.php';
		require_once ACBS_PATH . 'rest/acbseo-class-rest-seo.php';
		require_once ACBS_PATH . 'rest/acbseo-class-rest-usage.php';
		require_once ACBS_PATH . 'rest/acbseo-class-rest-settings.php';

		// Admin interface.
		require_once ACBS_PATH . 'admin/acbseo-class-admin.php';
	}

	/**
	 * Run plugin actions and hooks initialization.
	 */
	public function run(): void {
		add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

		if ( is_admin() ) {
			$admin = new ACBS_Admin();
			$admin->init_hooks();
		}

		// Background Cron Action Hooks.
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedules' ) );
		add_action( 'init', array( __CLASS__, 'ensure_cron_events' ) );
		add_action( 'acbseo_cron_process_jobs', array( 'ACBS_Job_Manager', 'process_queue' ) );
		add_action( 'acbseo_cron_cleanup_logs', array( $this, 'cleanup_logs' ) );
	}

	/**
	 * Register the one-minute interval used by the job queue.
	 *
	 * @param array<string, array<string, mixed>> $schedules
	 * @return array<string, array<string, mixed>>
	 */
	public static function add_cron_schedules( array $schedules ): array {
		$schedules['acbseo_every_minute'] = array(
			'interval' => MINUTE_IN_SECONDS,
			'display'  => 'Every Minute (ACBS)',
		);
		return $schedules;
	}

	/**
	 * Schedule cron events if they are missing.
	 */
	public static function ensure_cron_events(): void {
		if ( ! wp_next_scheduled( 'acbseo_cron_process_jobs' ) ) {
			wp_schedule_event( time(), 'acbseo_every_minute', 'acbseo_cron_process_jobs' );
		}
		if ( ! wp_next_scheduled( 'acbseo_cron_cleanup_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'acbseo_cron_cleanup_logs' );
		}
	}

	/**
	 * Initialize plugin migrations and textdomain.
	 */
	public function init_plugin(): void {
		load_plugin_textdomain( 'ai-competitor-blog-seo', false, dirname( ACBS_BASENAME ) . '/languages' );
		ACBS_DB::check_migration();
	}

	/**
	 * Register REST API Endpoints.
	 */
	public function register_rest_routes(): void {
		$controllers = array(
			new ACBS_REST_Dashboard(),
			new ACBS_REST_Competitors(),
			new ACBS_REST_Blog(),
			new ACBS_REST_SEO(),
			new ACBS_REST_Usage(),
			new ACBS_REST_Settings(),
		);

		foreach ( $controllers as $controller ) {
			$controller->register_routes();
		}
	}

	/**
	 * Cleanup old API usage logs via cron.
	 */
	public function cleanup_logs(): void {
		$days = intval( ACBS_Settings::get( 'api_log_retention_days', 30 ) );
		ACBS_Usage_Logger::cleanup_old_logs( $days );
	}
}

