<?php
/**
 * WP Admin Menu & Interface Handler
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Admin {

	public function init_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register main menu and submenus in WP Admin sidebar.
	 */
	public function register_admin_menu(): void {
		$main_cap = ACBS_Permissions::CAP_VIEW_DASHBOARD;

		add_menu_page(
			__( 'AI Competitor SEO', 'ai-competitor-blog-seo' ),
			__( 'AI Competitor SEO', 'ai-competitor-blog-seo' ),
			$main_cap,
			'acbseo-dashboard',
			array( $this, 'render_dashboard_page' ),
			'dashicons-chart-area',
			30
		);

		add_submenu_page(
			'acbseo-dashboard',
			__( 'Dashboard', 'ai-competitor-blog-seo' ),
			__( 'Dashboard', 'ai-competitor-blog-seo' ),
			$main_cap,
			'acbseo-dashboard',
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			'acbseo-dashboard',
			__( 'Competitors', 'ai-competitor-blog-seo' ),
			__( 'Competitors', 'ai-competitor-blog-seo' ),
			ACBS_Permissions::CAP_MANAGE_COMPETITORS,
			'acbseo-competitors',
			array( $this, 'render_competitors_page' )
		);

		add_submenu_page(
			'acbseo-dashboard',
			__( 'AI Blog Generator', 'ai-competitor-blog-seo' ),
			__( 'AI Blog Generator', 'ai-competitor-blog-seo' ),
			ACBS_Permissions::CAP_GENERATE_CONTENT,
			'acbseo-blog-generator',
			array( $this, 'render_blog_generator_page' )
		);

		add_submenu_page(
			'acbseo-dashboard',
			__( 'SEO & Similarity Audit', 'ai-competitor-blog-seo' ),
			__( 'SEO & Similarity Audit', 'ai-competitor-blog-seo' ),
			ACBS_Permissions::CAP_RUN_SEO_AUDIT,
			'acbseo-seo-audit',
			array( $this, 'render_seo_audit_page' )
		);

		add_submenu_page(
			'acbseo-dashboard',
			__( 'Usage & Models', 'ai-competitor-blog-seo' ),
			__( 'Usage & Models', 'ai-competitor-blog-seo' ),
			ACBS_Permissions::CAP_VIEW_USAGE,
			'acbseo-usage',
			array( $this, 'render_usage_page' )
		);

		add_submenu_page(
			'acbseo-dashboard',
			__( 'Settings & Backup', 'ai-competitor-blog-seo' ),
			__( 'Settings & Backup', 'ai-competitor-blog-seo' ),
			ACBS_Permissions::CAP_MANAGE_SETTINGS,
			'acbseo-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue Styles and Scripts.
	 *
	 * @param string $hook_suffix
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! str_contains( $hook_suffix, 'acbseo-' ) ) {
			return;
		}

		wp_enqueue_style(
			'acbseo-admin-css',
			ACBS_URL . 'admin/css/admin.css',
			array(),
			ACBS_VERSION
		);

		wp_enqueue_script(
			'acbseo-admin-js',
			ACBS_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			ACBS_VERSION,
			true
		);

		wp_localize_script(
			'acbseo-admin-js',
			'acbsData',
			array(
				'restUrl'  => esc_url_raw( rest_url( 'acbs/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				// The hook suffix ends with the menu slug of the current screen.
				'currentTab' => (string) strstr( $hook_suffix, 'acbseo-' ),
			)
		);
	}

	public function render_dashboard_page(): void {
		require_once ACBS_PATH . 'admin/views/dashboard.php';
	}

	public function render_competitors_page(): void {
		require_once ACBS_PATH . 'admin/views/competitors.php';
	}

	public function render_blog_generator_page(): void {
		require_once ACBS_PATH . 'admin/views/blog-generator.php';
	}

	public function render_seo_audit_page(): void {
		require_once ACBS_PATH . 'admin/views/seo-audit.php';
	}

	public function render_usage_page(): void {
		require_once ACBS_PATH . 'admin/views/usage-logs.php';
	}

	public function render_settings_page(): void {
		require_once ACBS_PATH . 'admin/views/settings.php';
	}
}

