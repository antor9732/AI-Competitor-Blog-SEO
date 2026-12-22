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

		if ( preg_match( '#^data:image/(png|jpe?g|webp|svg\+xml);base64,#', $image_source, $m ) ) {
			// Inline data from the Sandbox or GPT Image providers.
			$bytes = base64_decode( substr( $image_source, strlen( $m[0] ) ), true );
			$ext   = 'svg+xml' === $m[1] ? 'svg' : ( 'jpeg' === $m[1] ? 'jpg' : $m[1] );
		} else {
			$tmp = download_url( $image_source, 30 );
			if ( is_wp_error( $tmp ) ) {
				return 0;
			}
			$mime  = (string) wp_get_image_mime( $tmp );
			$ext   = array( 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif' )[ $mime ] ?? '';
			$bytes = '' !== $ext ? file_get_contents( $tmp ) : false;
			wp_delete_file( $tmp );
		}

		if ( empty( $bytes ) ) {
			return 0;
		}

		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return 0;
		}

		$filename  = wp_unique_filename( $upload_dir['path'], 'acbseo-featured-' . $post_id . '-' . time() . '.' . $ext );
		$file_path = trailingslashit( $upload_dir['path'] ) . $filename;
		if ( false === file_put_contents( $file_path, $bytes ) ) {
			return 0;
		}

		$mime_types = array( 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif' );
		$file_type  = array( 'type' => $mime_types[ $ext ] );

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

