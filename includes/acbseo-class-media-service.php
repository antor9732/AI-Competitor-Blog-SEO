<?php
/**
 * Media Library Service (Image Sourcing & Attachment)
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Media_Service {

	/**
	 * Attach a generated image URL or Data URI to a post as Featured Image.
	 *
	 * @param int $post_id
	 * @param string $image_source URL or Data URI string
	 * @param string $alt_text
	 * @param string $title
	 * @return int Attachment ID on success, 0 on failure.
	 */
	public static function attach_featured_image( int $post_id, string $image_source, string $alt_text = '', string $title = '' ): int {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$upload_dir = wp_upload_dir();

		if ( str_starts_with( $image_source, 'data:image/svg+xml;base64,' ) ) {
			// Handle Base64 SVG from Sandbox Provider.
			$svg_data  = base64_decode( str_replace( 'data:image/svg+xml;base64,', '', $image_source ) );
			$filename  = 'acbseo-featured-' . $post_id . '-' . time() . '.svg';
			$file_path = $upload_dir['path'] . '/' . $filename;

			file_put_contents( $file_path, $svg_data );
			$file_type = array(
				'ext'  => 'svg',
				'type' => 'image/svg+xml',
			);
		} else {
			// Handle Remote URL from OpenAI Provider or external source.
			$tmp = download_url( $image_source, 30 );
			if ( is_wp_error( $tmp ) ) {
				return 0;
			}

			$file_array = array(
				'name'     => 'acbseo-featured-' . $post_id . '-' . time() . '.jpg',
				'tmp_name' => $tmp,
			);

			$file_type = wp_check_filetype( $file_array['name'], null );
			$file_path = $upload_dir['path'] . '/' . $file_array['name'];

			if ( ! copy( $tmp, $file_path ) ) {
				@unlink( $tmp );
				return 0;
			}
			@unlink( $tmp );
		}

		$attachment = array(
			'post_mime_type' => $file_type['type'],
			'post_title'     => ! empty( $title ) ? sanitize_text_field( $title ) : 'AI Featured Image',
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attach_id = wp_insert_attachment( $attachment, $file_path, $post_id );
		if ( ! is_wp_error( $attach_id ) && $attach_id > 0 ) {
			$attach_data = wp_generate_attachment_metadata( $attach_id, $file_path );
			wp_update_attachment_metadata( $attach_id, $attach_data );

			if ( ! empty( $alt_text ) ) {
				update_post_meta( $attach_id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
			}

			if ( $post_id > 0 ) {
				set_post_thumbnail( $post_id, $attach_id );
			}

			return (int) $attach_id;
		}

		return 0;
	}
}

