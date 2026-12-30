<?php
/**
 * Narrow public REST endpoints for Fahar frontend discovery.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the bounded portfolio suggestion endpoint.
 *
 * @return void
 */
function fahar_theme_register_rest_routes() {
	register_rest_route(
		'fahar/v1',
		'/portfolio-suggestions',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fahar_theme_rest_portfolio_suggestions',
			'permission_callback' => '__return_true',
			'args'                => array(
				'search' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => static function ( $value ) {
						return is_string( $value ) && 2 <= fahar_theme_string_length( trim( $value ) );
					},
				),
				'limit'  => array(
					'default'           => 6,
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $value ) {
						$value = absint( $value );

						return 1 <= $value && 20 >= $value;
					},
				),
			),
		)
	);

	register_rest_route(
		'fahar/v1',
		'/post-suggestions',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fahar_theme_rest_post_suggestions',
			'permission_callback' => '__return_true',
			'args'                => array(
				'search' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => static function ( $value ) {
						return is_string( $value ) && 2 <= fahar_theme_string_length( trim( $value ) );
					},
				),
				'limit'  => array(
					'default'           => 6,
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $value ) {
						$value = absint( $value );

						return 1 <= $value && 8 >= $value;
					},
				),
			),
		)
	);

	register_rest_route(
		'fahar/v1',
		'/page-suggestions',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fahar_theme_rest_page_suggestions',
			'permission_callback' => '__return_true',
			'args'                => array(
				'search' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => static function ( $value ) {
						return is_string( $value ) && 2 <= fahar_theme_string_length( trim( $value ) );
					},
				),
				'limit'  => array(
					'default'           => 6,
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $value ) {
						$value = absint( $value );

						return 1 <= $value && 8 >= $value;
					},
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'fahar_theme_register_rest_routes' );

/**
 * Return a multibyte-safe string length when the extension is available.
 *
 * @internal
 * @param string $value Text value.
 * @return int
 */
function fahar_theme_string_length( $value ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
}

/**
 * Return the forms of a Persian query a LIKE search should also try.
 *
 * Half-spaces are typed inconsistently: "طراحی بسته‌بندی" and "طراحی بسته بندی"
 * are the same words to a reader but never match each other in SQL. Term names
 * are short and curated, so trying both forms costs one bounded query each.
 *
 * @internal
 * @param string $search Raw query.
 * @return string[]
 */
function fahar_theme_get_search_variants( $search ) {
	$search   = trim( (string) $search );
	$variants = array(
		$search,
		str_replace( "\u{200C}", ' ', $search ),
		str_replace( ' ', "\u{200C}", $search ),
	);

	return array_values( array_unique( array_filter( $variants, 'strlen' ) ) );
}

/**
 * Return matching portfolio categories and other-categories as destinations.
 *
 * A visitor searching "طراحی بسته‌بندی" usually means the whole category, not
 * one project in it, so the filtered Explore view for a matching term is
 * offered above the individual case studies.
 *
 * @internal
 * @param string $search Sanitized query.
 * @param int    $limit  Maximum destinations to return across both roles.
 * @return array<int, array<string, mixed>>
 */
function fahar_theme_get_portfolio_term_suggestions( $search, $limit ) {
	$roles = array(
		'category' => __( 'دسته‌بندی', 'fahar-theme-child' ),
		'other'    => __( 'زیردسته', 'fahar-theme-child' ),
	);
	$query_keys  = array(
		'category' => 'portfolio_category',
		'other'    => 'portfolio_other',
	);
	$explore_url = fahar_theme_get_portfolio_url();
	$variants    = fahar_theme_get_search_variants( $search );
	$results     = array();
	$seen        = array();

	foreach ( $roles as $role => $role_label ) {
		$taxonomy = fahar_theme_get_explore_filter_taxonomy( $role );

		if ( ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		foreach ( $variants as $variant ) {
			if ( count( $results ) >= $limit ) {
				break 2;
			}

			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'search'     => $variant,
					'number'     => $limit,
					'hide_empty' => true,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);

			if ( is_wp_error( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				if ( count( $results ) >= $limit ) {
					break;
				}

				if ( ! $term instanceof WP_Term ) {
					continue;
				}

				$key = $taxonomy . ':' . $term->term_id;

				if ( isset( $seen[ $key ] ) ) {
					continue;
				}

				$seen[ $key ] = true;

				/*
				 * A category has its own archive, served by the Explore
				 * template; every other role filters Explore by query argument.
				 */
				$url = 'category' === $role ? get_term_link( $term ) : '';
				$url = ( is_string( $url ) && $url )
					? $url
					: add_query_arg( $query_keys[ $role ], $term->slug, $explore_url );

				$image_id  = fahar_theme_get_portfolio_term_image_id( $term );
				$thumbnail = $image_id ? wp_get_attachment_image_src( $image_id, 'thumbnail' ) : false;
				$item      = array(
					'id'         => (int) $term->term_id,
					'title'      => $term->name,
					'url'        => $url,
					'type'       => 'category' === $role ? 'category' : 'other-category',
					'type_label' => $role_label,
					'is_term'    => true,
				);

				if ( is_array( $thumbnail ) ) {
					$item['thumbnail'] = array(
						'url'    => $thumbnail[0],
						'width'  => (int) $thumbnail[1],
						'height' => (int) $thumbnail[2],
						'alt'    => trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ),
					);
				}

				$results[] = $item;
			}
		}
	}

	return $results;
}

/**
 * Return published portfolio suggestions: matching categories, then projects.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fahar_theme_rest_portfolio_suggestions( WP_REST_Request $request ) {
	$search    = trim( sanitize_text_field( (string) $request->get_param( 'search' ) ) );
	$limit     = min( 20, max( 1, absint( $request->get_param( 'limit' ) ) ) );
	$post_type = fahar_theme_get_portfolio_post_type();
	$results   = array();

	if ( 2 > fahar_theme_string_length( $search ) ) {
		return rest_ensure_response( $results );
	}

	$results = fahar_theme_get_portfolio_term_suggestions(
		$search,
		absint( apply_filters( 'fahar_theme_portfolio_term_suggestion_limit', 3 ) )
	);

	if ( ! $post_type || ! post_type_exists( $post_type ) ) {
		$response = rest_ensure_response( $results );
		$response->header( 'Cache-Control', 'public, max-age=60' );

		return $response;
	}

	$query = fahar_theme_query_portfolios(
		array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			's'                      => fahar_theme_normalize_portfolio_search( $search ),
			'orderby'                => 'relevance',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'has_password'           => false,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$type_labels = array(
		'website'     => __( 'وب‌سایت', 'fahar-theme-child' ),
		'image'       => __( 'تصویر', 'fahar-theme-child' ),
		'video'       => __( 'ویدیو', 'fahar-theme-child' ),
		'single-page' => __( 'پروژه', 'fahar-theme-child' ),
	);

	foreach ( $query->posts as $post_id ) {
		$post = get_post( $post_id );
		$url  = $post instanceof WP_Post ? get_permalink( $post ) : '';

		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || ! $url ) {
			continue;
		}

		$cover_id  = fahar_theme_get_portfolio_cover_id( $post );
		$thumbnail = $cover_id ? wp_get_attachment_image_src( $cover_id, 'thumbnail' ) : false;
		$type      = fahar_theme_get_portfolio_type( $post );
		$item      = array(
			'id'         => (int) $post->ID,
			'title'      => get_the_title( $post ),
			'url'        => $url,
			'type'       => $type,
			'type_label' => isset( $type_labels[ $type ] ) ? $type_labels[ $type ] : '',
		);

		if ( is_array( $thumbnail ) ) {
			$item['thumbnail'] = array(
				'url'    => $thumbnail[0],
				'width'  => (int) $thumbnail[1],
				'height' => (int) $thumbnail[2],
				'alt'    => trim( (string) get_post_meta( $cover_id, '_wp_attachment_image_alt', true ) ),
			);
		}

		$results[] = $item;
	}

	$response = rest_ensure_response( $results );
	$response->header( 'Cache-Control', 'public, max-age=60' );

	return $response;
}

/**
 * Return published blog post suggestions.
 *
 * Mirrors the portfolio endpoint's response shape so the same suggestion
 * widget renders both feeds; the label carries the post's primary category
 * where the portfolio one carries its media type.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fahar_theme_rest_post_suggestions( WP_REST_Request $request ) {
	$search  = trim( sanitize_text_field( (string) $request->get_param( 'search' ) ) );
	$limit   = min( 8, max( 1, absint( $request->get_param( 'limit' ) ) ) );
	$results = array();

	if ( 2 > fahar_theme_string_length( $search ) ) {
		return rest_ensure_response( $results );
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			's'                      => $search,
			'orderby'                => 'relevance',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'has_password'           => false,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
		)
	);

	foreach ( $query->posts as $post_id ) {
		$post = get_post( $post_id );
		$url  = $post instanceof WP_Post ? get_permalink( $post ) : '';

		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || ! $url ) {
			continue;
		}

		$thumbnail_id = fahar_theme_normalize_image_attachment_id( get_post_thumbnail_id( $post ) );
		$thumbnail    = $thumbnail_id ? wp_get_attachment_image_src( $thumbnail_id, 'thumbnail' ) : false;
		$terms        = get_the_terms( $post, 'category' );
		$item         = array(
			'id'         => (int) $post->ID,
			'title'      => get_the_title( $post ),
			'url'        => $url,
			'type'       => 'post',
			'type_label' => ( is_array( $terms ) && isset( $terms[0] ) && $terms[0] instanceof WP_Term ) ? $terms[0]->name : '',
		);

		if ( is_array( $thumbnail ) ) {
			$item['thumbnail'] = array(
				'url'    => $thumbnail[0],
				'width'  => (int) $thumbnail[1],
				'height' => (int) $thumbnail[2],
				'alt'    => trim( (string) get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) ),
			);
		}

		$results[] = $item;
	}

	$response = rest_ensure_response( $results );
	$response->header( 'Cache-Control', 'public, max-age=60' );

	return $response;
}

/**
 * Return service and landing-page suggestions for the header search.
 *
 * Published pages only; each is labelled with its parent page (the service it
 * belongs to) when it has one.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fahar_theme_rest_page_suggestions( WP_REST_Request $request ) {
	$search  = trim( sanitize_text_field( (string) $request->get_param( 'search' ) ) );
	$limit   = min( 8, max( 1, absint( $request->get_param( 'limit' ) ) ) );
	$results = array();

	if ( 2 > fahar_theme_string_length( $search ) ) {
		return rest_ensure_response( $results );
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			's'                      => $search,
			'orderby'                => 'relevance',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'has_password'           => false,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $query->posts as $post_id ) {
		$post = get_post( $post_id );
		$url  = $post instanceof WP_Post ? get_permalink( $post ) : '';

		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || ! $url ) {
			continue;
		}

		$thumbnail_id = fahar_theme_normalize_image_attachment_id( get_post_thumbnail_id( $post ) );
		$thumbnail    = $thumbnail_id ? wp_get_attachment_image_src( $thumbnail_id, 'medium' ) : false;
		$parent       = $post->post_parent ? get_post( $post->post_parent ) : null;
		$item         = array(
			'id'         => (int) $post->ID,
			'title'      => get_the_title( $post ),
			'url'        => $url,
			'type'       => 'page',
			'type_label' => $parent instanceof WP_Post ? get_the_title( $parent ) : __( 'خدمات', 'fahar-theme-child' ),
		);

		if ( is_array( $thumbnail ) ) {
			$item['thumbnail'] = array(
				'url'    => $thumbnail[0],
				'width'  => (int) $thumbnail[1],
				'height' => (int) $thumbnail[2],
				'alt'    => trim( (string) get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) ),
			);
		}

		$results[] = $item;
	}

	$response = rest_ensure_response( $results );
	$response->header( 'Cache-Control', 'public, max-age=60' );

	return $response;
}
