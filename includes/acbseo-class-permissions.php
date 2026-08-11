<?php
/**
 * Permissions & Capabilities Management
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Permissions {

	public const CAP_VIEW_DASHBOARD        = 'acbseo_view_dashboard';
	public const CAP_MANAGE_COMPETITORS    = 'acbseo_manage_competitors';
	public const CAP_DISCOVER_COMPETITORS  = 'acbseo_discover_competitors';
	public const CAP_GENERATE_CONTENT      = 'acbseo_generate_content';
	public const CAP_GENERATE_IMAGES       = 'acbseo_generate_images';
	public const CAP_RUN_SEO_AUDIT         = 'acbseo_run_seo_audit';
	public const CAP_RUN_SIMILARITY_AUDIT  = 'acbseo_run_similarity_audit';
	public const CAP_PUBLISH_CONTENT       = 'acbseo_publish_content';
	public const CAP_SCHEDULE_CONTENT      = 'acbseo_schedule_content';
	public const CAP_VIEW_USAGE            = 'acbseo_view_usage';
	public const CAP_MANAGE_SETTINGS       = 'acbseo_manage_settings';
	public const CAP_EXPORT_DATA           = 'acbseo_export_data';
	public const CAP_IMPORT_DATA           = 'acbseo_import_data';

	/**
	 * Get list of all custom capabilities.
	 *
	 * @return array<string>
	 */
	public static function get_all_capabilities(): array {
		return array(
			self::CAP_VIEW_DASHBOARD,
			self::CAP_MANAGE_COMPETITORS,
			self::CAP_DISCOVER_COMPETITORS,
			self::CAP_GENERATE_CONTENT,
			self::CAP_GENERATE_IMAGES,
			self::CAP_RUN_SEO_AUDIT,
			self::CAP_RUN_SIMILARITY_AUDIT,
			self::CAP_PUBLISH_CONTENT,
			self::CAP_SCHEDULE_CONTENT,
			self::CAP_VIEW_USAGE,
			self::CAP_MANAGE_SETTINGS,
			self::CAP_EXPORT_DATA,
			self::CAP_IMPORT_DATA,
		);
	}

	/**
	 * Add capabilities to standard WordPress roles upon activation.
	 */
	public static function add_capabilities(): void {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::get_all_capabilities() as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		$editor = get_role( 'editor' );
		if ( $editor ) {
			$editor->add_cap( self::CAP_VIEW_DASHBOARD );
			$editor->add_cap( self::CAP_MANAGE_COMPETITORS );
			$editor->add_cap( self::CAP_DISCOVER_COMPETITORS );
			$editor->add_cap( self::CAP_GENERATE_CONTENT );
			$editor->add_cap( self::CAP_GENERATE_IMAGES );
			$editor->add_cap( self::CAP_RUN_SEO_AUDIT );
			$editor->add_cap( self::CAP_RUN_SIMILARITY_AUDIT );
			$editor->add_cap( self::CAP_SCHEDULE_CONTENT );
			$editor->add_cap( self::CAP_VIEW_USAGE );
			$editor->add_cap( self::CAP_EXPORT_DATA );
		}

		$author = get_role( 'author' );
		if ( $author ) {
			$author->add_cap( self::CAP_VIEW_DASHBOARD );
			$author->add_cap( self::CAP_GENERATE_CONTENT );
			$author->add_cap( self::CAP_GENERATE_IMAGES );
			$author->add_cap( self::CAP_RUN_SEO_AUDIT );
			$author->add_cap( self::CAP_RUN_SIMILARITY_AUDIT );
		}
	}

	/**
	 * Remove capabilities upon uninstallation if needed.
	 */
	public static function remove_capabilities(): void {
		$roles = array( 'administrator', 'editor', 'author' );
		foreach ( $roles as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				foreach ( self::get_all_capabilities() as $cap ) {
					$role->remove_cap( $cap );
				}
			}
		}
	}

	/**
	 * Check if current user has capability.
	 */
	public static function check( string $cap ): bool {
		return current_user_can( $cap ) || current_user_can( 'manage_options' );
	}
}

