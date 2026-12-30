<?php
/**
 * Portfolio discovery ordering, category buckets and cache invalidation.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return a stable per-visitor seed for the discovery order.
 *
 * The order has to differ between visitors but stay identical while one of
 * them pages through the feed — a reshuffle between pages would repeat and
 * drop items — so the seed lives in a cookie rather than being drawn per
 * request.
 *
 * @return int
 */
function fahar_theme_get_portfolio_discovery_seed() {
	static $seed = null;

	if ( null !== $seed ) {
		return $seed;
	}

	/*
	 * Next-page URLs carry the seed, so paging stays consistent even when a
	 * full-page cache swallowed the cookie or served another visitor's page.
	 */
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only ordering hint.
	$requested = isset( $_GET['fahar_seed'] ) ? sanitize_key( wp_unslash( $_GET['fahar_seed'] ) ) : '';
	$cookie    = isset( $_COOKIE['fahar_discovery'] ) ? sanitize_key( wp_unslash( $_COOKIE['fahar_discovery'] ) ) : '';

	foreach ( array( $requested, $cookie ) as $token ) {
		if ( preg_match( '/^[a-f0-9]{8}$/', $token ) ) {
			$seed = (int) hexdec( $token );

			return $seed;
		}
	}

	$token = substr( md5( (string) wp_rand() . microtime() ), 0, 8 );
	$seed  = (int) hexdec( $token );

	if ( ! headers_sent() ) {
		$path   = COOKIEPATH ? COOKIEPATH : '/';
		$expire = time() + MONTH_IN_SECONDS;

		if ( PHP_VERSION_ID >= 70300 ) {
			setcookie(
				'fahar_discovery',
				$token,
				array(
					'expires'  => $expire,
					'path'     => $path,
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		} else {
			setcookie( 'fahar_discovery', $token, $expire, $path, COOKIE_DOMAIN, is_ssl(), true );
		}
	}

	return $seed;
}

/**
 * Return the current discovery seed as the token used in URLs and the cookie.
 *
 * @return string
 */
function fahar_theme_get_portfolio_discovery_token() {
	return str_pad( dechex( fahar_theme_get_portfolio_discovery_seed() ), 8, '0', STR_PAD_LEFT );
}

/**
 * Shuffle a list deterministically from a seed.
 *
 * A small linear congruential generator is used rather than shuffle() so the
 * global random state — shared with everything else in the request — is left
 * untouched.
 *
 * @param array $items Items to shuffle.
 * @param int   $seed  Shuffle seed.
 * @return array
 */
function fahar_theme_shuffle_with_seed( $items, $seed ) {
	$items = array_values( (array) $items );
	$state = abs( (int) $seed ) % 2147483647;
	$state = $state ? $state : 1;

	for ( $index = count( $items ) - 1; $index > 0; $index-- ) {
		$state  = ( $state * 48271 ) % 2147483647;
		$target = $state % ( $index + 1 );
		$swap             = $items[ $index ];
		$items[ $index ]  = $items[ $target ];
		$items[ $target ] = $swap;
	}

	return $items;
}

/**
 * Return each portfolio category's items, newest first.
 *
 * Cached because it is the expensive half — one query per category — while the
 * per-visitor interleave below is pure array work.
 *
 * @return array<int,int[]>
 */
function fahar_theme_get_portfolio_category_buckets() {
	$cache_key = 'fahar_theme_portfolio_category_buckets';
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$post_type = fahar_theme_get_portfolio_post_type();
	$taxonomy  = fahar_theme_get_explore_filter_taxonomy( 'category' );

	if ( ! $post_type || ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'fields'     => 'ids',
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$per_term = absint( apply_filters( 'fahar_theme_discovery_items_per_category', 120 ) );
	$buckets  = array();

	foreach ( $terms as $term_id ) {
		$ids = fahar_theme_query_portfolios(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'publish',
				'posts_per_page'         => $per_term,
				'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
				'fields'                 => 'ids',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded per-category lookup, cached.
					array(
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => array( $term_id ),
					),
				),
			)
		)->posts;

		if ( $ids ) {
			$buckets[] = array_map( 'absint', $ids );
		}
	}

	// Uncategorized work gets its own bucket so it is not missing from the feed.
	$uncategorized = fahar_theme_query_portfolios(
		array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => $per_term,
			'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'fields'                 => 'ids',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded, cached.
				array(
					'taxonomy' => $taxonomy,
					'operator' => 'NOT EXISTS',
				),
			),
		)
	)->posts;

	if ( $uncategorized ) {
		$buckets[] = array_map( 'absint', $uncategorized );
	}

	set_transient( $cache_key, $buckets, DAY_IN_SECONDS );

	return $buckets;
}

/**
 * Drop the cached discovery data when portfolio content or its terms change.
 *
 * @param int $object_id Post ID.
 * @return void
 */
function fahar_theme_flush_portfolio_caches( $object_id ) {
	if ( fahar_theme_get_portfolio_post_type() !== get_post_type( $object_id ) ) {
		return;
	}

	delete_transient( 'fahar_theme_portfolio_category_buckets' );
	delete_transient( 'fahar_theme_category_image_fallbacks' );
	delete_transient( 'fahar_theme_contextual_terms' );
}
add_action( 'save_post', 'fahar_theme_flush_portfolio_caches' );
add_action( 'before_delete_post', 'fahar_theme_flush_portfolio_caches' );
add_action( 'trashed_post', 'fahar_theme_flush_portfolio_caches' );
add_action( 'set_object_terms', 'fahar_theme_flush_portfolio_caches' );

/**
 * Return portfolio IDs ordered as newest-per-category, categories shuffled.
 *
 * Plain random ordering buries recent work; plain date ordering shows one
 * category at a time. This interleaves instead: every category contributes its
 * newest item to the first round, its next newest to the second, and the
 * category order inside each round is shuffled from the visitor's own seed, so
 * two people see different feeds while each keeps a consistent one.
 *
 * @return int[]
 */
function fahar_theme_get_portfolio_discovery_order() {
	$buckets = fahar_theme_get_portfolio_category_buckets();

	if ( ! $buckets ) {
		return array();
	}

	$seed  = fahar_theme_get_portfolio_discovery_seed();
	$round = 0;
	$order = array();
	$seen  = array();

	while ( $buckets ) {
		$buckets = array_values( array_filter( $buckets ) );

		if ( ! $buckets ) {
			break;
		}

		// A different rotation each round keeps the whole feed from repeating one order.
		foreach ( fahar_theme_shuffle_with_seed( array_keys( $buckets ), $seed + $round ) as $bucket_index ) {
			$post_id = array_shift( $buckets[ $bucket_index ] );

			if ( $post_id && ! isset( $seen[ $post_id ] ) ) {
				$seen[ $post_id ] = true;
				$order[]          = (int) $post_id;
			}
		}

		$round++;
	}

	return $order;
}

/**
 * Return the portfolio categories shown in the feed carousel.
 *
 * Order and visibility are set in Appearance → Customize (see inc/customizer.php).
 *
 * @return WP_Term[]
 */
function fahar_theme_get_portfolio_terms_for_carousel() {
	return fahar_theme_get_carousel_terms( 'portfolio' );
}
