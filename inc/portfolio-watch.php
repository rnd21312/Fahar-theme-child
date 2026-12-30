<?php
/**
 * Watch page: video-only portfolio items.
 *
 * A project that is nothing but one video (no photos, no gallery) does not
 * need a case study. It opens on a watch page modelled on YouTube's: the film
 * in the theme's own player, its details, actions, and similar films.
 *
 * The player skin is ours even for Aparat. Aparat's iframe cannot be styled or
 * scripted from outside, so the film files are read from Aparat's public video
 * endpoint on the server and played in a native <video>; the iframe stays as
 * the fallback for whatever cannot be resolved.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the one video of a video-only portfolio item.
 *
 * "Video-only" is read from the resolved media list: exactly one entry, and it
 * is a video. The list already holds every image a project carries (gallery,
 * builder widgets, content), and leaves the cover out when a video exists, so
 * any extra picture, or any second film, keeps the project on its case study.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return array<string,mixed>|null Media entry, or null when the item is not video-only.
 */
function fahar_theme_get_portfolio_watch_video( $post = null ) {
	static $resolved = array();

	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return null;
	}

	if ( ! array_key_exists( $post->ID, $resolved ) ) {
		$media = fahar_theme_get_portfolio_media( $post );
		$video = 1 === count( $media ) && isset( $media[0]['type'] ) && 'video' === $media[0]['type'] ? $media[0] : null;

		$resolved[ $post->ID ] = apply_filters( 'fahar_theme_portfolio_watch_video', $video, $post );
	}

	return is_array( $resolved[ $post->ID ] ) ? $resolved[ $post->ID ] : null;
}

/**
 * Whether the requested portfolio item opens as a watch page.
 *
 * @return bool
 */
function fahar_theme_is_portfolio_watch() {
	return fahar_theme_is_portfolio_item() && null !== fahar_theme_get_portfolio_watch_video( get_queried_object() );
}

/**
 * Mark the body so styles and scripts can tell a watch page from a case study.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fahar_theme_watch_body_class( $classes ) {
	if ( fahar_theme_is_portfolio_watch() ) {
		$classes[] = 'fahar-watch-page';
	}

	return $classes;
}
add_filter( 'body_class', 'fahar_theme_watch_body_class' );

/**
 * Extract the Aparat video hash from a watch or embed URL.
 *
 * @param string $url Aparat URL.
 * @return string
 */
function fahar_theme_get_aparat_hash( $url ) {
	$patterns = array(
		'#aparat\.com/v/([A-Za-z0-9]+)#i',
		'#aparat\.com/video/video/embed/videohash/([A-Za-z0-9]+)#i',
		'#aparat\.com/embed/([A-Za-z0-9]+)#i',
	);

	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, (string) $url, $matches ) ) {
			return $matches[1];
		}
	}

	return '';
}

/**
 * Turn Aparat's endpoint payload into the fields the player needs.
 *
 * @internal
 * @param mixed $body Decoded JSON body.
 * @return array<string,mixed> Empty when the payload carries no playable file.
 */
function fahar_theme_parse_aparat_payload( $body ) {
	$video = is_array( $body ) && isset( $body['video'] ) && is_array( $body['video'] ) ? $body['video'] : array();

	if ( ! $video || empty( $video['file_link_all'] ) || ! is_array( $video['file_link_all'] ) ) {
		return array();
	}

	$sources = array();

	foreach ( $video['file_link_all'] as $file ) {
		$url    = isset( $file['urls'][0] ) ? fahar_theme_normalize_http_url( $file['urls'][0] ) : '';
		$height = isset( $file['profile'] ) ? absint( $file['profile'] ) : 0;

		if ( ! $url || ! $height ) {
			continue;
		}

		$sources[ $height ] = array(
			'url'    => $url,
			'height' => $height,
			'size'   => isset( $file['size'] ) ? sanitize_text_field( (string) $file['size'] ) : '',
		);
	}

	if ( ! $sources ) {
		return array();
	}

	ksort( $sources );

	return array(
		'sources'  => array_values( $sources ),
		'duration' => isset( $video['duration'] ) ? absint( $video['duration'] ) : 0,
		'poster'   => isset( $video['big_poster'] ) ? fahar_theme_normalize_http_url( $video['big_poster'] ) : '',
	);
}

/**
 * Fetch (and cache) the film files of an Aparat video.
 *
 * The file links are signed and expire, so they are cached for well under
 * their lifetime. A failed lookup is cached briefly so a page full of visitors
 * does not hammer a provider that is down.
 *
 * @param string $hash Aparat video hash.
 * @param bool   $force Skip the cache.
 * @return array<string,mixed> Empty when unavailable.
 */
function fahar_theme_get_aparat_video( $hash, $force = false ) {
	$hash = preg_replace( '/[^A-Za-z0-9]/', '', (string) $hash );

	if ( ! $hash ) {
		return array();
	}

	$key    = 'fahar_aparat_' . $hash;
	$cached = $force ? false : get_transient( $key );

	if ( false !== $cached ) {
		return is_array( $cached ) ? $cached : array();
	}

	$response = wp_remote_get(
		'https://www.aparat.com/etc/api/video/videohash/' . $hash,
		array(
			'timeout'    => 5,
			'user-agent' => 'Mozilla/5.0 (compatible; FaharTheme/' . FAHAR_THEME_VERSION . '; +' . home_url( '/' ) . ')',
			'headers'    => array( 'Accept' => 'application/json' ),
		)
	);

	$video = array();

	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$video = fahar_theme_parse_aparat_payload( json_decode( wp_remote_retrieve_body( $response ), true ) );
	}

	set_transient( $key, $video ? $video : 0, $video ? 40 * MINUTE_IN_SECONDS : 3 * MINUTE_IN_SECONDS );

	return $video;
}

/**
 * Resolve everything the player needs for a video-only item.
 *
 * Returns the playable files (best resolved first by height), the frame URL for
 * the fallback, the duration and the poster. `sources` is empty when only the
 * provider's own iframe can play the film.
 *
 * @param WP_Post $post  Portfolio post.
 * @param bool    $fresh Skip the cache (the player asks again when a link expired).
 * @return array<string,mixed>|null
 */
function fahar_theme_get_watch_player( $post, $fresh = false ) {
	$video = fahar_theme_get_portfolio_watch_video( $post );

	if ( ! $video ) {
		return null;
	}

	$provider = (string) $video['provider'];
	$player   = array(
		'provider' => $provider,
		'url'      => (string) $video['url'],
		'embed'    => (string) $video['embed'],
		'sources'  => array(),
		'duration' => absint( get_post_meta( $post->ID, '_fahar_watch_duration', true ) ),
		'poster'   => '',
	);

	if ( in_array( $provider, array( 'file', 'self-hosted' ), true ) ) {
		$player['sources'] = array(
			array(
				'url'    => (string) $video['url'],
				'height' => 0,
				'size'   => '',
			),
		);
	} elseif ( 'aparat' === $provider ) {
		$aparat = fahar_theme_get_aparat_video( fahar_theme_get_aparat_hash( $video['url'] . ' ' . $video['embed'] ), $fresh );

		if ( $aparat ) {
			$player['sources']  = $aparat['sources'];
			$player['poster']   = $aparat['poster'];
			$player['duration'] = $aparat['duration'] ? $aparat['duration'] : $player['duration'];

			if ( $aparat['duration'] && absint( get_post_meta( $post->ID, '_fahar_watch_duration', true ) ) !== $aparat['duration'] ) {
				update_post_meta( $post->ID, '_fahar_watch_duration', $aparat['duration'] );
			}
		}
	}

	return (array) apply_filters( 'fahar_theme_watch_player', $player, $post );
}

/**
 * Pick the films shown after this one: same category first, then the rest.
 *
 * Only video-only items qualify, and the provider hides Video items from
 * ordinary queries, so the lookup goes through fahar_theme_query_portfolios().
 * The ordered ID list is cached; the expensive part is deciding which
 * candidates are video-only.
 *
 * @param WP_Post $post  Current item.
 * @param int     $limit Maximum items.
 * @return int[]
 */
function fahar_theme_get_watch_related_ids( $post, $limit = 14 ) {
	$cache_key = 'fahar_watch_rel_' . $post->ID . '_' . $limit;
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return array_map( 'absint', $cached );
	}

	$taxonomy = fahar_theme_get_explore_filter_taxonomy( 'category' );
	$own      = $taxonomy ? wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) ) : array();
	$own      = is_wp_error( $own ) ? array() : array_map( 'absint', $own );

	// A video lives in the stored type, or only inside an embed in the builder content.
	$meta_keys  = fahar_theme_get_portfolio_meta_keys();
	$meta_query = array(
		'relation' => 'OR',
		array(
			'key'   => isset( $meta_keys['type'] ) ? $meta_keys['type'] : 'astra-portfolio-type',
			'value' => 'video',
		),
	);

	foreach ( array( 'aparat.com', 'youtube.com/embed', 'youtu.be', 'player.vimeo.com' ) as $needle ) {
		$meta_query[] = array(
			'key'     => '_elementor_data',
			'value'   => $needle,
			'compare' => 'LIKE',
		);
	}

	$query = fahar_theme_query_portfolios(
		array(
			'post_type'           => fahar_theme_get_portfolio_post_type(),
			'post_status'         => 'publish',
			'post__not_in'        => array( $post->ID ),
			'posts_per_page'      => 120,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'meta_query'          => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Cached for hours.
		)
	);

	$ranked = array();

	foreach ( $query->posts as $order => $candidate_id ) {
		$terms  = $taxonomy && $own ? wp_get_object_terms( $candidate_id, $taxonomy, array( 'fields' => 'ids' ) ) : array();
		$shared = is_wp_error( $terms ) ? 0 : count( array_intersect( $own, array_map( 'absint', $terms ) ) );

		$ranked[] = array(
			'id'     => (int) $candidate_id,
			'shared' => $shared,
			'order'  => $order,
		);
	}

	usort(
		$ranked,
		static function ( $a, $b ) {
			return $b['shared'] <=> $a['shared'] ?: $a['order'] <=> $b['order'];
		}
	);

	$ids = array();

	foreach ( $ranked as $entry ) {
		if ( count( $ids ) >= $limit ) {
			break;
		}

		if ( fahar_theme_get_portfolio_watch_video( $entry['id'] ) ) {
			$ids[] = $entry['id'];
		}
	}

	fahar_theme_prime_watch_durations( $ids );
	set_transient( $cache_key, $ids, 6 * HOUR_IN_SECONDS );

	return $ids;
}

/**
 * Store the running time of Aparat films that do not have one yet.
 *
 * The lookups run in parallel and are short: this runs once per cached list,
 * and a missing duration only means a card shows no time badge.
 *
 * @internal
 * @param int[] $post_ids Portfolio post IDs.
 * @return void
 */
function fahar_theme_prime_watch_durations( $post_ids ) {
	$requests = array();

	foreach ( $post_ids as $post_id ) {
		if ( '' !== (string) get_post_meta( $post_id, '_fahar_watch_duration', true ) ) {
			continue;
		}

		$video = fahar_theme_get_portfolio_watch_video( $post_id );
		$hash  = $video && 'aparat' === $video['provider'] ? fahar_theme_get_aparat_hash( $video['url'] . ' ' . $video['embed'] ) : '';

		if ( $hash ) {
			$requests[ $post_id ] = array(
				'url'  => 'https://www.aparat.com/etc/api/video/videohash/' . $hash,
				'type' => 'GET',
			);
		}
	}

	$requests_class = class_exists( 'WpOrg\Requests\Requests' ) ? 'WpOrg\Requests\Requests' : ( class_exists( 'Requests' ) ? 'Requests' : '' );

	if ( ! $requests || ! $requests_class ) {
		return;
	}

	try {
		$responses = $requests_class::request_multiple( $requests, array( 'timeout' => 4 ) );
	} catch ( Exception $exception ) {
		return;
	}

	foreach ( $responses as $post_id => $response ) {
		$duration = 0;

		if ( is_object( $response ) && isset( $response->status_code, $response->body ) && 200 === (int) $response->status_code ) {
			$parsed   = fahar_theme_parse_aparat_payload( json_decode( $response->body, true ) );
			$duration = $parsed ? $parsed['duration'] : 0;
		}

		// Zero is stored too, so a film the provider cannot describe is not asked again on every list.
		update_post_meta( $post_id, '_fahar_watch_duration', $duration );
	}
}

/**
 * Format a running time the way a player shows it: m:ss or h:mm:ss.
 *
 * @param int $seconds Length in seconds.
 * @return string
 */
function fahar_theme_format_duration( $seconds ) {
	$seconds = max( 0, absint( $seconds ) );
	$hours   = (int) floor( $seconds / 3600 );
	$minutes = (int) floor( ( $seconds % 3600 ) / 60 );
	$rest    = $seconds % 60;

	$text = $hours
		? sprintf( '%d:%02d:%02d', $hours, $minutes, $rest )
		: sprintf( '%d:%02d', $minutes, $rest );

	return fahar_theme_localize_digits( $text );
}

/**
 * Register the endpoint the player calls when a signed film link has expired.
 *
 * @return void
 */
function fahar_theme_register_watch_routes() {
	register_rest_route(
		'fahar/v1',
		'/watch-sources/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fahar_theme_rest_watch_sources',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'fahar_theme_register_watch_routes' );

/**
 * Return fresh film files for a video-only item.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function fahar_theme_rest_watch_sources( $request ) {
	$post = fahar_theme_normalize_portfolio_post( absint( $request['id'] ) );

	if ( ! $post || 'publish' !== $post->post_status ) {
		return new WP_Error( 'fahar_watch_not_found', __( 'ویدیو پیدا نشد.', 'fahar-theme-child' ), array( 'status' => 404 ) );
	}

	// Throttle forced refreshes per film: a signed link lasts hours, so one a minute is plenty.
	$throttle = 'fahar_watch_fresh_' . $post->ID;
	$player   = fahar_theme_get_watch_player( $post, false === get_transient( $throttle ) );
	set_transient( $throttle, 1, MINUTE_IN_SECONDS );

	if ( ! $player ) {
		return new WP_Error( 'fahar_watch_not_found', __( 'ویدیو پیدا نشد.', 'fahar-theme-child' ), array( 'status' => 404 ) );
	}

	$response = rest_ensure_response( array( 'sources' => $player['sources'] ) );
	$response->header( 'Cache-Control', 'no-store' );

	return $response;
}
