<?php
/**
 * Safe Content Fetcher with SSRF and Security Protections
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Content_Fetcher {

	public const MAX_RESPONSE_SIZE = 2_097_152; // 2MB
	public const HTTP_TIMEOUT        = 10;        // 10 seconds
	public const MAX_REDIRECTS       = 3;

	/**
	 * Safely fetch external RSS, Atom, XML sitemap, or web page content.
	 *
	 * @param string $url
	 * @return array{success: bool, code?: string, message?: string, body?: string, mime?: string}
	 */
	public static function safe_fetch( string $url ): array {
		$url = trim( $url );

		// Validate URL format and scheme.
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_invalid_url',
				'message' => 'The provided URL is invalid.',
			);
		}

		$parsed = wp_parse_url( $url );
		$scheme = strtolower( $parsed['scheme'] ?? '' );
		$host   = strtolower( $parsed['host'] ?? '' );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_disallowed_scheme',
				'message' => 'Only HTTP and HTTPS protocols are permitted.',
			);
		}

		// SSRF Protection: Block localhost and private IP ranges.
		if ( self::is_private_ip( $host ) ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_ssrf_blocked',
				'message' => 'Requests to private IP addresses or local loopback are strictly blocked.',
			);
		}

		// wp_safe_remote_get also validates every redirect target.
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => self::HTTP_TIMEOUT,
				'redirection' => self::MAX_REDIRECTS,
				'user-agent'  => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AICompetitorBlogSEO/1.0',
				'sslverify'   => true,
				'limit_response_size' => self::MAX_RESPONSE_SIZE,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_fetch_failed',
				'message' => $response->get_error_message(),
			);
		}

		$status_code  = wp_remote_retrieve_response_code( $response );
		$content_type = wp_remote_retrieve_header( $response, 'content-type' );
		$body         = wp_remote_retrieve_body( $response );

		if ( 200 !== $status_code ) {
			return array(
				'success' => false,
				'code'    => 'acbseo_http_error',
				'message' => "HTTP error response ({$status_code}) while fetching URL.",
			);
		}

		return array(
			'success' => true,
			'body'    => $body,
			'mime'    => is_string( $content_type ) ? $content_type : 'text/html',
		);
	}

	/**
	 * Parse RSS feed or XML Sitemap safely into array of content items.
	 *
	 * @param string $raw_xml
	 * @return array<int, array{url: string, title: string, content: string, published_at: ?string}>
	 */
	public static function parse_feed_or_sitemap( string $raw_xml ): array {
		if ( empty( $raw_xml ) || ! function_exists( 'simplexml_load_string' ) ) {
			return array();
		}

		// PHP 8 does not load external entities by default; LIBXML_NONET blocks network access.
		$use_errors = libxml_use_internal_errors( true );

		$xml = simplexml_load_string( $raw_xml, 'SimpleXMLElement', LIBXML_NONET );

		libxml_use_internal_errors( $use_errors );

		if ( ! $xml ) {
			return array();
		}

		$items = array();

		// Case 1: RSS 2.0.
		if ( isset( $xml->channel->item ) ) {
			foreach ( $xml->channel->item as $item ) {
				$title   = sanitize_text_field( (string) $item->title );
				$link    = esc_url_raw( (string) $item->link );
				$module  = $item->children( 'content', true );
				$full    = $module ? (string) $module->encoded : '';
				$content = wp_strip_all_tags( '' !== $full ? $full : (string) $item->description );
				$pub     = self::to_mysql_date( (string) $item->pubDate ) ?? current_time( 'mysql' );

				if ( ! empty( $link ) ) {
					$items[] = array(
						'url'          => $link,
						'title'        => $title,
						'content'      => $content,
						'published_at' => $pub,
					);
				}
			}
		}

		// Case 2: Atom Feed.
		if ( isset( $xml->entry ) ) {
			foreach ( $xml->entry as $entry ) {
				$title   = sanitize_text_field( (string) $entry->title );
				$link    = '';
				foreach ( $entry->link as $l ) {
					if ( 'alternate' === (string) ( $l['rel'] ?? 'alternate' ) ) {
						$link = esc_url_raw( (string) $l['href'] );
						break;
					}
				}
				$content = wp_strip_all_tags( (string) ( $entry->content ?? $entry->summary ?? '' ) );
				$pub     = self::to_mysql_date( (string) $entry->published ) ?? current_time( 'mysql' );

				if ( ! empty( $link ) ) {
					$items[] = array(
						'url'          => $link,
						'title'        => $title,
						'content'      => $content,
						'published_at' => $pub,
					);
				}
			}
		}

		// Case 3: XML Sitemap.
		if ( isset( $xml->url ) ) {
			foreach ( $xml->url as $url_node ) {
				$link = esc_url_raw( (string) $url_node->loc );
				$pub  = self::to_mysql_date( (string) $url_node->lastmod );
				if ( ! empty( $link ) ) {
					$items[] = array(
						'url'          => $link,
						'title'        => sanitize_text_field( basename( rawurldecode( (string) ( wp_parse_url( $link, PHP_URL_PATH ) ?? $link ) ) ) ),
						'content'      => '',
						'published_at' => $pub,
					);
				}
			}
		}

		return array_slice( $items, 0, 50 ); // Return top 50 items max
	}

	/**
	 * Child sitemap URLs listed in a sitemap index.
	 *
	 * @param string $raw_xml
	 * @return array<int, string>
	 */
	public static function parse_sitemap_index( string $raw_xml ): array {
		if ( empty( $raw_xml ) || ! function_exists( 'simplexml_load_string' ) ) {
			return array();
		}

		$use_errors = libxml_use_internal_errors( true );
		$xml        = simplexml_load_string( $raw_xml, 'SimpleXMLElement', LIBXML_NONET );
		libxml_use_internal_errors( $use_errors );

		$urls = array();
		if ( $xml && isset( $xml->sitemap ) ) {
			foreach ( $xml->sitemap as $node ) {
				$loc = esc_url_raw( trim( (string) $node->loc ) );
				if ( $loc ) {
					$urls[] = $loc;
				}
			}
		}

		return $urls;
	}

	/**
	 * Convert a feed date to MySQL format; null when it is missing or unreadable.
	 */
	private static function to_mysql_date( string $value ): ?string {
		$time = '' !== trim( $value ) ? strtotime( $value ) : false;
		return false === $time ? null : gmdate( 'Y-m-d H:i:s', $time );
	}

	/**
	 * Check if host/domain resolves to private or loopback IP range.
	 *
	 * @param string $host
	 * @return bool
	 */
	private static function is_private_ip( string $host ): bool {
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1', '0.0.0.0' ), true ) ) {
			return true;
		}

		$ip = gethostbyname( $host );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return ! filter_var(
				$ip,
				FILTER_VALIDATE_IP,
				FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
			);
		}

		return false;
	}
}

