<?php
/**
 * Portfolio external URL, video and destination resolution.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize a usable absolute HTTP(S) URL.
 *
 * @internal
 * @param mixed $value Possible URL.
 * @return string
 */
function fahar_theme_normalize_http_url( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$value = trim( $value );
	$value = 0 === strpos( $value, '//' ) ? 'https:' . $value : $value;
	$url   = esc_url_raw( $value, array( 'http', 'https' ) );
	$parts = $url ? wp_parse_url( $url ) : false;

	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}

	return in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ? $url : '';
}

/**
 * Return the verified external URL for a Website portfolio item.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return string
 */
function fahar_theme_get_portfolio_external_url( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post || 'website' !== fahar_theme_get_portfolio_type( $post ) ) {
		return '';
	}

	$url = fahar_theme_normalize_http_url( fahar_theme_get_portfolio_meta_value( $post, 'external_url' ) );
	$url = apply_filters( 'fahar_theme_portfolio_external_url', $url, $post );

	return fahar_theme_normalize_http_url( $url );
}

/**
 * Determine whether a hostname is a domain or one of its subdomains.
 *
 * @internal
 * @param string $host   Hostname.
 * @param string $domain Domain to match.
 * @return bool
 */
function fahar_theme_portfolio_host_matches( $host, $domain ) {
	$host   = strtolower( trim( $host, '.' ) );
	$domain = strtolower( trim( $domain, '.' ) );

	$is_subdomain = strlen( $host ) > strlen( $domain )
		&& '.' . $domain === substr( $host, -1 - strlen( $domain ) );

	return $host === $domain || $is_subdomain;
}

/**
 * Detect a normalized video provider from a URL without remote requests.
 *
 * @internal
 * @param string $url HTTP(S) or protocol-relative URL.
 * @return string
 */
function fahar_theme_detect_portfolio_video_provider( $url ) {
	$url = trim( html_entity_decode( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	}

	$parts = wp_parse_url( $url );
	$host  = is_array( $parts ) && ! empty( $parts['host'] ) ? strtolower( $parts['host'] ) : '';

	$is_youtube = fahar_theme_portfolio_host_matches( $host, 'youtube.com' )
		|| fahar_theme_portfolio_host_matches( $host, 'youtu.be' )
		|| fahar_theme_portfolio_host_matches( $host, 'youtube-nocookie.com' );

	if ( $is_youtube ) {
		return 'youtube';
	}

	if ( fahar_theme_portfolio_host_matches( $host, 'vimeo.com' ) ) {
		return 'vimeo';
	}

	if ( fahar_theme_portfolio_host_matches( $host, 'aparat.com' ) ) {
		return 'aparat';
	}

	$path      = is_array( $parts ) && isset( $parts['path'] ) ? $parts['path'] : '';
	$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

	return $extension && in_array( $extension, wp_get_video_extensions(), true ) ? 'self-hosted' : 'unknown';
}

/**
 * Extract an iframe source solely for provider classification.
 *
 * @internal
 * @param string $embed Raw, untrusted embed HTML.
 * @return string
 */
function fahar_theme_get_portfolio_iframe_src( $embed ) {
	if ( ! is_string( $embed ) || ! preg_match( '/<iframe\b(?<attributes>[^>]*)>/i', $embed, $iframe_match ) ) {
		return '';
	}

	$attributes = isset( $iframe_match['attributes'] ) ? $iframe_match['attributes'] : '';

	foreach ( array( 'src', 'data-src', 'data-lazy-src' ) as $attribute ) {
		$pattern = '/(?:^|\s)' . preg_quote( $attribute, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i';

		if ( ! preg_match( $pattern, $attributes, $matches ) ) {
			continue;
		}

		foreach ( array( 1, 2, 3 ) as $index ) {
			if ( ! empty( $matches[ $index ] ) ) {
				$src = html_entity_decode( $matches[ $index ], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$src = 0 === strpos( $src, '//' ) ? 'https:' . $src : $src;

				if ( fahar_theme_normalize_http_url( $src ) ) {
					return $src;
				}
			}
		}
	}

	return '';
}

/**
 * Normalize a stored video source without rendering or executing it.
 *
 * The returned array always contains type, provider, and value keys. Raw embed
 * and unknown legacy values remain untrusted data for a future media renderer.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return array{type:string,provider:string,value:mixed}
 */
function fahar_theme_get_portfolio_video_source( $post = null ) {
	$empty = array(
		'type'     => 'none',
		'provider' => 'none',
		'value'    => '',
	);
	$post  = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return $empty;
	}

	$raw_value = fahar_theme_get_portfolio_meta_value( $post, 'video_source' );
	$source    = $empty;

	if ( is_string( $raw_value ) && '' !== trim( $raw_value ) ) {
		$candidate = trim( $raw_value );
		$url       = fahar_theme_normalize_http_url( $candidate );

		if ( $url ) {
			$source = array(
				'type'     => 'url',
				'provider' => fahar_theme_detect_portfolio_video_provider( $url ),
				'value'    => $url,
			);
		} elseif ( preg_match( '/<\s*(?:iframe|embed|object|video|script)\b/i', $candidate ) ) {
			$iframe_src = fahar_theme_get_portfolio_iframe_src( $raw_value );
			$source     = array(
				'type'     => 'embed',
				'provider' => $iframe_src ? fahar_theme_detect_portfolio_video_provider( $iframe_src ) : 'unknown',
				'value'    => $raw_value,
			);
		} else {
			$source = array(
				'type'     => 'unknown',
				'provider' => 'unknown',
				'value'    => $raw_value,
			);
		}
	} elseif ( ! empty( $raw_value ) ) {
		$source = array(
			'type'     => 'unknown',
			'provider' => 'unknown',
			'value'    => $raw_value,
		);
	}

	$source            = (array) apply_filters( 'fahar_theme_portfolio_video_source', $source, $post, $raw_value );
	$allowed_types     = array( 'url', 'embed', 'unknown', 'none' );
	$allowed_providers = array( 'youtube', 'vimeo', 'aparat', 'self-hosted', 'unknown', 'none' );
	$type              = isset( $source['type'] ) ? sanitize_key( (string) $source['type'] ) : 'none';
	$provider          = isset( $source['provider'] ) ? sanitize_key( (string) $source['provider'] ) : 'none';

	if ( ! in_array( $type, $allowed_types, true ) || ! in_array( $provider, $allowed_providers, true ) ) {
		return $empty;
	}

	if ( 'none' === $type ) {
		return $empty;
	}

	$value = isset( $source['value'] ) ? $source['value'] : '';

	if ( 'url' === $type ) {
		$value = fahar_theme_normalize_http_url( $value );

		if ( ! $value ) {
			return $empty;
		}

		$provider = fahar_theme_detect_portfolio_video_provider( $value );
	} elseif ( 'embed' === $type && ! is_string( $value ) ) {
		return $empty;
	}

	return array(
		'type'     => $type,
		'provider' => $provider,
		'value'    => $value,
	);
}

/**
 * Return the intentional destination for a portfolio card.
 *
 * Image and Video items use their verified media source because the provider
 * excludes those items from normal WordPress single routing.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return array{url:string,kind:string,is_internal:bool,opens_new_tab:bool}
 */
function fahar_theme_get_portfolio_destination( $post = null ) {
	$empty = array(
		'url'           => '',
		'kind'          => 'none',
		'is_internal'   => false,
		'opens_new_tab' => false,
	);
	$post  = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return $empty;
	}

	$type        = fahar_theme_get_portfolio_type( $post );
	$destination = $empty;

	if ( 'single-page' === $type ) {
		$permalink = get_permalink( $post );

		if ( $permalink ) {
			$destination['url']         = fahar_theme_normalize_http_url( $permalink );
			$destination['kind']        = 'detail';
			$destination['is_internal'] = true;
		}
	} elseif ( 'website' === $type ) {
		$destination['url']           = fahar_theme_get_portfolio_external_url( $post );
		$destination['kind']          = 'website';
		$destination['opens_new_tab'] = 1 === absint( fahar_theme_get_portfolio_meta_value( $post, 'open_in_new_tab' ) );
	} elseif ( 'image' === $type ) {
		$destination['url']  = fahar_theme_get_portfolio_lightbox_image_url( $post, 'full' );
		$destination['url']  = $destination['url'] ? $destination['url'] : fahar_theme_get_portfolio_cover_url( $post, 'full' );
		$destination['kind'] = 'image';
	} elseif ( 'video' === $type ) {
		$source = fahar_theme_get_portfolio_video_source( $post );

		if ( 'url' === $source['type'] && is_string( $source['value'] ) ) {
			$destination['url'] = fahar_theme_normalize_http_url( $source['value'] );
		} elseif (
			'embed' === $source['type']
			&& in_array( $source['provider'], array( 'youtube', 'vimeo', 'aparat' ), true )
			&& is_string( $source['value'] )
		) {
			$destination['url'] = fahar_theme_normalize_http_url( fahar_theme_get_portfolio_iframe_src( $source['value'] ) );
		}

		$destination['kind'] = 'video';
	}

	if ( ! $destination['url'] ) {
		return $empty;
	}

	return $destination;
}
