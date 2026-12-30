<?php
/**
 * Portfolio integration boundary.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the verified portfolio post type.
 *
 * @return string
 */
function fahar_theme_get_portfolio_post_type() {
	return sanitize_key( (string) apply_filters( 'fahar_theme_portfolio_post_type', 'astra-portfolio' ) );
}

/**
 * Return the verified plugin-native to Fahar portfolio type map.
 *
 * @internal
 * @return string[] Native type keys mapped to normalized Fahar type keys.
 */
function fahar_theme_get_portfolio_type_map() {
	$type_map = (array) apply_filters(
		'fahar_theme_portfolio_type_map',
		array(
			'iframe' => 'website',
			'image'  => 'image',
			'video'  => 'video',
			'page'   => 'single-page',
		)
	);
	$normalized = array();

	foreach ( $type_map as $native_type => $fahar_type ) {
		$native_type = sanitize_key( (string) $native_type );
		$fahar_type  = sanitize_key( (string) $fahar_type );

		if ( $native_type && $fahar_type ) {
			$normalized[ $native_type ] = $fahar_type;
		}
	}

	return $normalized;
}

/**
 * Return the supported normalized portfolio types.
 *
 * @return string[]
 */
function fahar_theme_get_portfolio_types() {
	return array_values( array_unique( array_values( fahar_theme_get_portfolio_type_map() ) ) );
}

/**
 * Return the provider-native type used when portfolio type metadata is absent.
 *
 * @internal
 * @return string
 */
function fahar_theme_get_default_portfolio_native_type() {
	return sanitize_key( (string) apply_filters( 'fahar_theme_default_portfolio_native_type', 'iframe' ) );
}

/**
 * Return the verified plugin meta key map used by the adapter.
 *
 * @internal
 * @return string[]
 */
function fahar_theme_get_portfolio_meta_keys() {
	$meta_keys = (array) apply_filters(
		'fahar_theme_portfolio_meta_keys',
		array(
			'type'                => 'astra-portfolio-type',
			'cover_id'            => 'astra-portfolio-image-id',
			'lightbox_image_id'   => 'astra-lightbox-image-id',
			'external_url'        => 'astra-site-url',
			'open_in_new_tab'     => 'astra-site-open-in-new-tab',
			'open_portfolio_in'   => 'astra-site-open-portfolio-in',
			'call_to_action'      => 'astra-site-call-to-action',
			'video_source'        => 'astra-portfolio-video-url',
		)
	);
	$normalized = array();

	foreach ( $meta_keys as $purpose => $meta_key ) {
		$purpose  = sanitize_key( (string) $purpose );
		$meta_key = sanitize_key( (string) $meta_key );

		if ( $purpose && $meta_key ) {
			$normalized[ $purpose ] = $meta_key;
		}
	}

	return $normalized;
}

/**
 * Normalize a post argument to a portfolio WP_Post object.
 *
 * @internal
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return WP_Post|null
 */
function fahar_theme_normalize_portfolio_post( $post = null ) {
	$post_type = fahar_theme_get_portfolio_post_type();

	if ( ! $post_type || ! post_type_exists( $post_type ) ) {
		return null;
	}

	$post = get_post( $post );

	if ( ! $post instanceof WP_Post || $post_type !== $post->post_type ) {
		return null;
	}

	return $post;
}

/**
 * Read one mapped portfolio meta value.
 *
 * @internal
 * @param WP_Post $post    Portfolio post.
 * @param string  $purpose Adapter meta purpose.
 * @return mixed|null
 */
function fahar_theme_get_portfolio_meta_value( $post, $purpose ) {
	$meta_keys = fahar_theme_get_portfolio_meta_keys();
	$purpose   = sanitize_key( (string) $purpose );

	if ( ! isset( $meta_keys[ $purpose ] ) ) {
		return null;
	}

	return get_post_meta( $post->ID, $meta_keys[ $purpose ], true );
}

/**
 * Determine whether a post is a portfolio item from the verified provider.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return bool
 */
function fahar_theme_is_portfolio_post( $post = null ) {
	return fahar_theme_normalize_portfolio_post( $post ) instanceof WP_Post;
}

/**
 * Return the normalized portfolio type.
 *
 * Normalized values are website, image, video, and single-page.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return string
 */
function fahar_theme_get_portfolio_type( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return '';
	}

	$raw_type = fahar_theme_get_portfolio_meta_value( $post, 'type' );

	if ( '' === $raw_type || null === $raw_type ) {
		$raw_type = fahar_theme_get_default_portfolio_native_type();
	}

	if ( ! is_scalar( $raw_type ) ) {
		return '';
	}

	$type_map = fahar_theme_get_portfolio_type_map();
	$raw_type = sanitize_key( (string) $raw_type );

	return isset( $type_map[ $raw_type ] ) ? $type_map[ $raw_type ] : '';
}

/**
 * Build a provider-specific meta query from normalized portfolio types.
 *
 * Multiple types use OR semantics. Selecting the normalized type associated
 * with the provider's missing-meta default also includes posts without the type
 * metadata key.
 *
 * @param string[] $types Normalized Fahar portfolio types.
 * @return array<string, mixed> WP_Query fragment, or an empty array.
 */
function fahar_theme_get_portfolio_type_query_args( $types ) {
	$type_map        = fahar_theme_get_portfolio_type_map();
	$supported_types = fahar_theme_get_portfolio_types();
	$requested_types = array();

	foreach ( (array) $types as $type ) {
		if ( is_scalar( $type ) ) {
			$type = sanitize_key( (string) $type );

			if ( in_array( $type, $supported_types, true ) ) {
				$requested_types[] = $type;
			}
		}
	}

	$requested_types = array_values( array_unique( $requested_types ) );
	$meta_keys       = fahar_theme_get_portfolio_meta_keys();
	$type_meta_key   = isset( $meta_keys['type'] ) ? $meta_keys['type'] : '';

	if ( ! $requested_types || ! $type_meta_key ) {
		return array();
	}

	$default_native_type = fahar_theme_get_default_portfolio_native_type();
	$meta_query          = array( 'relation' => 'OR' );

	foreach ( $type_map as $native_type => $normalized_type ) {
		if ( ! in_array( $normalized_type, $requested_types, true ) ) {
			continue;
		}

		$meta_query[] = array(
			'key'     => $type_meta_key,
			'value'   => $native_type,
			'compare' => '=',
		);

		if ( $native_type === $default_native_type ) {
			$meta_query[] = array(
				'key'     => $type_meta_key,
				'compare' => 'NOT EXISTS',
			);
		}
	}

	return count( $meta_query ) > 1 ? array( 'meta_query' => $meta_query ) : array();
}

/**
 * Disable the provider's normal-query exclusion during a scoped Fahar listing.
 *
 * @internal
 * @return bool
 */
function fahar_theme_include_all_portfolio_types_in_query( $exclude = true ) {
	unset( $exclude );

	return false;
}

/**
 * Run one portfolio WP_Query while accounting for provider query exclusions.
 *
 * Provider-specific hooks remain scoped to construction of this query and are
 * removed immediately afterward.
 *
 * @param array $query_args WP_Query arguments.
 * @return WP_Query
 */
function fahar_theme_query_portfolios( $query_args ) {
	$query_args = (array) $query_args;
	$has_search = ! empty( $query_args['s'] ) && is_scalar( $query_args['s'] );

	add_filter( 'astra_portfolio_exclude_portfolio_items', 'fahar_theme_include_all_portfolio_types_in_query', PHP_INT_MAX );

	if ( $has_search ) {
		add_filter( 'posts_search', 'fahar_theme_portfolio_search_clause', PHP_INT_MAX, 2 );
		add_filter( 'posts_search_orderby', 'fahar_theme_portfolio_search_orderby', PHP_INT_MAX, 2 );
	}

	try {
		$query = new WP_Query( $query_args );
	} finally {
		remove_filter( 'astra_portfolio_exclude_portfolio_items', 'fahar_theme_include_all_portfolio_types_in_query', PHP_INT_MAX );

		if ( $has_search ) {
			remove_filter( 'posts_search', 'fahar_theme_portfolio_search_clause', PHP_INT_MAX );
			remove_filter( 'posts_search_orderby', 'fahar_theme_portfolio_search_orderby', PHP_INT_MAX );
		}
	}

	return $query;
}

/**
 * Order portfolio search results by match, treating both spellings alike.
 *
 * Core's relevance CASE compares the raw phrase, so a spaced phrase only
 * earns its top tier on spaced titles. Comparing against a joiner-stripped
 * copy of each column puts "بسته بندی" and "بسته‌بندی" titles in the same
 * first tier, then all-words, any-word, excerpt, and content matches.
 *
 * @internal
 * @param string   $orderby ORDER BY clause core built for this search.
 * @param WP_Query $query   Query being built.
 * @return string
 */
function fahar_theme_portfolio_search_orderby( $orderby, $query ) {
	global $wpdb;

	$search = isset( $query->query_vars['s'] ) && is_scalar( $query->query_vars['s'] )
		? fahar_theme_normalize_portfolio_search( (string) $query->query_vars['s'] )
		: '';

	if ( '' === $search || ! isset( $query->query_vars['orderby'] ) || 'relevance' !== $query->query_vars['orderby'] ) {
		return $orderby;
	}

	$normalized_column = static function ( $column ) use ( $wpdb ) {
		return $wpdb->prepare(
			"REPLACE({$wpdb->posts}.%i, %s, ' ')",
			$column,
			"\u{200C}"
		);
	};
	$like = static function ( $column_expression, $word ) use ( $wpdb ) {
		return $wpdb->prepare( $column_expression . ' LIKE %s', '%' . $wpdb->esc_like( $word ) . '%' );
	};

	$words     = array_values( array_filter( explode( ' ', $search ) ) );
	$title     = $normalized_column( 'post_title' );
	$boost_ids = fahar_theme_get_portfolio_search_boost_ids( $search );
	$offset    = $boost_ids ? 1000 : 0;
	$case      = 'WHEN ' . $like( $title, $search ) . ' THEN ' . ( 1 + $offset ) . ' ';

	if ( count( $words ) > 1 ) {
		$all_words = array();
		$any_word  = array();

		foreach ( $words as $word ) {
			$any_word[]  = $like( $title, $word );
			$all_words[] = $like( $title, $word );
		}

		$case .= 'WHEN ' . implode( ' AND ', $all_words ) . ' THEN ' . ( 2 + $offset ) . ' ';
		$case .= 'WHEN ' . implode( ' OR ', $any_word ) . ' THEN ' . ( 3 + $offset ) . ' ';
		$case .= 'WHEN ' . $like( $normalized_column( 'post_excerpt' ), $search ) . ' THEN ' . ( 4 + $offset ) . ' ';
		$case .= 'WHEN ' . $like( $normalized_column( 'post_content' ), $search ) . ' THEN ' . ( 5 + $offset ) . ' ';
		$case .= 'ELSE ' . ( 6 + $offset ) . ' ';
	} else {
		$case .= 'ELSE ' . ( 2 + $offset ) . ' ';
	}

	if ( $boost_ids ) {
		$boost_case = '';
		$rank       = 0;

		foreach ( $boost_ids as $boost_id ) {
			$rank++;
			$boost_case .= $wpdb->prepare( "WHEN {$wpdb->posts}.ID = %d THEN %d ", $boost_id, $rank );
		}

		$case = $boost_case . 'ELSE (CASE ' . $case . 'END) ';
	}

	return '(CASE ' . $case . 'END)';
}

/**
 * Include a search's curated leading posts in its matches.
 *
 * A listed post whose title and text never use the searched words would
 * otherwise be filtered out by the `s` clause before ordering could ever
 * rank it first. Wrapping the clause core built -- `(words...) OR ID IN
 * (curated...)` -- keeps every other condition (status, taxonomy) in force
 * while guaranteeing the curated pages are listed.
 *
 * @internal
 * @param string   $search_sql Search clause core built for this query.
 * @param WP_Query $query      Query being built.
 * @return string
 */
function fahar_theme_portfolio_search_clause( $search_sql, $query ) {
	global $wpdb;

	if ( '' === trim( (string) $search_sql ) || ! isset( $query->query_vars['s'] ) || ! is_scalar( $query->query_vars['s'] ) ) {
		return $search_sql;
	}

	$boost_ids = fahar_theme_get_portfolio_search_boost_ids( (string) $query->query_vars['s'] );

	if ( ! $boost_ids ) {
		return $search_sql;
	}

	$clause = (string) preg_replace( '/^\s*AND\s+/i', '', trim( (string) $search_sql ), 1 );
	$ids    = implode( ',', array_map( 'absint', $boost_ids ) );

	return ' AND (' . $clause . ' OR ' . $wpdb->posts . '.ID IN (' . $ids . '))';
}

/**
 * Normalize a search phrase for a portfolio WP_Query `s` argument.
 *
 * Titles in the library mix the spaced and zero-width-joiner forms
 * ("بسته بندی" older, "بسته‌بندی" newer). WP_Query splits `s` on spaces and
 * requires every word, so turning a joiner into a space makes both typed
 * forms match both title forms: each word is still a substring of the
 * joined spelling. Without this the two forms return disjoint results.
 *
 * @internal
 * @param string $search Raw search phrase.
 * @return string
 */
function fahar_theme_normalize_portfolio_search( $search ) {
	$search = str_replace( "\u{200C}", ' ', (string) $search );
	$search = (string) preg_replace( '/\s+/', ' ', $search );

	return trim( $search );
}

/**
 * Curated result order for portfolio searches, by keyword group.
 *
 * Each group pairs the search phrases it answers with the portfolio posts
 * that must lead those results, in order. Matching is broad: a group applies
 * when a search shares at least two words with one of its phrases and those
 * shared words cover most of the shorter side, whatever order they were
 * typed in (see fahar_theme_get_portfolio_search_boost_ids()).
 *
 * @internal
 * @return array<int, array{keywords: string[], posts: string[]}>
 */
function fahar_theme_get_portfolio_search_boost_groups() {
	return (array) apply_filters(
		'fahar_theme_portfolio_search_boost_groups',
		array(
			array(
				'keywords' => array(
					'تولید ویدیو',
					'ساخت ویدیو',
					'تولید محتوای ویدیویی',
					'ویدیو مارکتینگ',
					'خدمات تولید ویدیو',
					'استودیو ساخت ویدیو',
					'سفارش تولید ویدیو',
					'تولید ویدیو برای کسب و کار',
					'نمونه کار تولید ویدیو',
					'ساخت ویدیو معرفی برند برای سایت',
					'تولید ویدیو برای سایت',
					'هزینه تولید ویدیو برای کسب و کار',
				),
				'posts'    => array(
					'تیزر-تبلیغاتی-فروشگاه-خودرو-کارما',
					'فیلم-صنعتی-پالایشگاه-طلای-سفید',
					'ایونت-دریفت-انرژی-زا-edge',
					'پشت-صحنه-ساخت-تیزر-تبلیغاتی-آسان-پک',
					'تیزر-تبلیغاتی-ساختمان-آندو',
					'تیزر-ساختمان-knot',
					'تیزر-اسپیکر-sierra',
				),
			),
			array(
				'keywords' => array(
					'فیلم تبلیغاتی',
					'ویدیو تبلیغاتی',
					'ویدیو تیزر',
					'تیزر شرکت',
					'ساخت تیزر تبلیغاتی',
					'تیزر تبلیغاتی',
					'ساخت کلیپ تبلیغاتی',
					'ساخت فیلم تبلیغاتی',
					'سفارش ساخت تیزر تبلیغاتی',
					'قیمت ساخت تیزر تبلیغاتی',
					'نمونه تیزر تبلیغاتی',
					'ساخت تیزر معرفی محصول',
					'سفارش ساخت تیزر برای رونمایی محصول جدید',
					'ساخت تیزر تبلیغاتی برای برند مواد غذایی',
					'نمونه تیزر تبلیغاتی محصول',
					'ساخت تیزر معرفی محصول برای کمپین اینستاگرام',
					'ساخت تیزر تبلیغاتی در تهران',
					'هزینه ساخت تیزر تبلیغاتی',
					'سفارش ساخت تیزر',
					'ساخت تیزر اینستاگرام',
				),
				'posts'    => array(
					'تیزر-ساختمان-knot',
					'تیزر-ایونت-درگ-موتورسواری-تهران',
					'تیزر-تبلیغاتی-فروشگاه-فراکو',
					'تیزر-تبلیغاتی-برج-میکا',
					'تیزر-تبلیغاتی-ساختمان-آندو',
					'تیزر-تبلیغاتی-رستوران-هرموسو',
					'ایونت-دریفت-انرژی-زا-edge',
					'cafe-bazar-server-room-teaser',
					'تیزر-اسپیکر-sierra',
					'تیزر-برند-کرت',
					'ورزشگاه-شهید-شهاییه-بانک-آینده',
				),
			),
			array(
				'keywords' => array(
					'فیلم صنعتی',
					'تیزر صنعتی',
					'مستند صنعتی',
					'مستند کارخانه',
					'فیلم کارخانه',
					'تیزر کارخانه',
					'ساخت فیلم صنعتی',
					'ساخت تیزر صنعتی',
					'فیلمبرداری صنعتی',
					'ساخت مستند صنعتی',
					'ساخت فیلم معرفی کارخانه',
					'فیلمبرداری خط تولید',
					'ساخت فیلم معرفی شرکت',
					'سفارش ساخت تیزر صنعتی',
					'قیمت ساخت فیلم صنعتی',
					'نمونه فیلم صنعتی کارخانه',
				),
				'posts'    => array(
					'فیلم-صنعتی-سام-بلک-گلد',
					'cafe-bazar-server-room-teaser',
					'فیلم-صنعتی-پالایشگاه-طلای-سفید',
					'فیلم-صنعتی-فسفات-سمنان',
					'پشت-صحنه-ساخت-تیزر-تبلیغاتی-آسان-پک',
					'فیلم-صنعتی-کارخانه-اهتمام-جم',
					'ساخت-تیزر-معرفی-کارخانه-نیکان-تک-ایران',
					'نمونه-کار-فیلم-صنعتی-شرکت-دژپا',
					'تیزر-صنعتی-چاپ-و-بسته-بندی-آفرینش',
					'فیلم-صنعتی-اسفنج-پلیمر',
					'تیزر-صنعتی-کارخانه-یزد-استیل',
					'پالایشگاه-دنیز-طلای-سیاه',
					'فیلم-صنعتی-پالایشگاه-طلای-سیاه',
					'jahanbakhsh-instructure-teaser',
					'parsian-bank-tower-teaser',
					'نمونه-کار-فیلم-صنعتی-تبلیغاتی-آسان-پک',
				),
			),
			array(
				'keywords' => array(
					'ویدیو',
				),
				'posts'    => array(
					'تیزر-تبلیغاتی-فروشگاه-خودرو-کارما',
					'فیلم-صنعتی-پالایشگاه-طلای-سفید',
					'ایونت-دریفت-انرژی-زا-edge',
					'پشت-صحنه-ساخت-تیزر-تبلیغاتی-آسان-پک',
					'تیزر-تبلیغاتی-ساختمان-آندو',
					'تیزر-ساختمان-knot',
					'تیزر-اسپیکر-sierra',
				),
			),
		)
	);
}

/**
 * Return the curated leading posts for a search phrase, in order.
 *
 * Broad match: the best keyword phrase across all groups wins when the
 * search shares at least two words with it and those words cover at least
 * 60% of the shorter side, in any order. A one-word search boosts only when
 * it exactly matches a one-word keyword. Ordinary relevance tiers still
 * rank everything else.
 *
 * @internal
 * @param string $search Raw search phrase.
 * @return int[]
 */
function fahar_theme_get_portfolio_search_boost_ids( $search ) {
	$query       = fahar_theme_normalize_portfolio_search( (string) $search );
	$query       = function_exists( 'mb_strtolower' ) ? mb_strtolower( $query ) : strtolower( $query );
	$query_words = array_values( array_unique( array_filter( explode( ' ', $query ) ) ) );

	if ( ! $query_words ) {
		return array();
	}

	$best_group   = null;
	$best_ratio   = 0.0;
	$best_overlap = 0;

	foreach ( fahar_theme_get_portfolio_search_boost_groups() as $group ) {
		if ( ! is_array( $group ) || empty( $group['keywords'] ) || empty( $group['posts'] ) ) {
			continue;
		}

		foreach ( (array) $group['keywords'] as $keyword ) {
			$phrase = fahar_theme_normalize_portfolio_search( (string) $keyword );
			$phrase = function_exists( 'mb_strtolower' ) ? mb_strtolower( $phrase ) : strtolower( $phrase );
			$phrase_words = array_values( array_unique( array_filter( explode( ' ', $phrase ) ) ) );

			if ( ! $phrase_words ) {
				continue;
			}

			if ( 1 === count( $query_words ) ) {
				// A one-word search only boosts on an exact one-word keyword.
				if ( 1 !== count( $phrase_words ) || $phrase_words[0] !== $query_words[0] ) {
					continue;
				}

				$overlap = 1;
				$ratio   = 1.0;
			} else {
				$overlap = count( array_intersect( $query_words, $phrase_words ) );

				if ( $overlap < 2 ) {
					continue;
				}

				$ratio = $overlap / min( count( $query_words ), count( $phrase_words ) );
			}

			if ( $ratio > $best_ratio || ( $ratio === $best_ratio && $overlap > $best_overlap ) ) {
				$best_ratio   = $ratio;
				$best_overlap = $overlap;
				$best_group   = $group;
			}
		}
	}

	if ( ! $best_group || $best_ratio < 0.6 ) {
		return array();
	}

	static $ids_by_slug = array();

	$post_type = fahar_theme_get_portfolio_post_type();
	$ids       = array();

	foreach ( (array) $best_group['posts'] as $slug ) {
		$slug = trim( (string) $slug );

		if ( '' === $slug ) {
			continue;
		}

		if ( ! array_key_exists( $slug, $ids_by_slug ) ) {
			$post = $post_type ? get_page_by_path( $slug, OBJECT, $post_type ) : null;
			$ids_by_slug[ $slug ] = $post instanceof WP_Post && 'publish' === $post->post_status ? (int) $post->ID : 0;
		}

		if ( $ids_by_slug[ $slug ] ) {
			$ids[] = $ids_by_slug[ $slug ];
		}
	}

	return $ids;
}

/**
 * Return the verified local cover attachment ID.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return int
 */
function fahar_theme_get_portfolio_cover_id( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return 0;
	}

	$cover_id = fahar_theme_normalize_image_attachment_id( fahar_theme_get_portfolio_meta_value( $post, 'cover_id' ) );

	if ( ! $cover_id ) {
		$cover_id = fahar_theme_normalize_image_attachment_id( get_post_thumbnail_id( $post ) );
	}

	$cover_id = apply_filters( 'fahar_theme_portfolio_cover_id', $cover_id, $post );

	return fahar_theme_normalize_image_attachment_id( $cover_id );
}

/**
 * Return the verified local cover URL for an image size.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @param string|int[]     $size Registered image size or width/height pair.
 * @return string
 */
function fahar_theme_get_portfolio_cover_url( $post = null, $size = 'large' ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return '';
	}

	$cover_id = fahar_theme_get_portfolio_cover_id( $post );

	if ( ! $cover_id ) {
		return '';
	}

	if ( is_array( $size ) ) {
		$size = array_values( array_map( 'absint', array_slice( $size, 0, 2 ) ) );
		$size = 2 === count( $size ) && $size[0] && $size[1] ? $size : 'large';
	} else {
		$size = sanitize_key( (string) $size );
		$size = $size ? $size : 'large';
	}

	$url = wp_get_attachment_image_url( $cover_id, $size );
	$url = apply_filters( 'fahar_theme_portfolio_cover_url', $url ? $url : '', $cover_id, $size, $post );

	return esc_url_raw( (string) $url, array( 'http', 'https' ) );
}

/**
 * Return the verified local Image portfolio attachment ID.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return int
 */
function fahar_theme_get_portfolio_lightbox_image_id( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return 0;
	}

	$image_id = fahar_theme_normalize_image_attachment_id( fahar_theme_get_portfolio_meta_value( $post, 'lightbox_image_id' ) );
	$image_id = apply_filters( 'fahar_theme_portfolio_lightbox_image_id', $image_id, $post );

	return fahar_theme_normalize_image_attachment_id( $image_id );
}

/**
 * Return the verified Image portfolio URL for an image size.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @param string|int[]     $size Registered image size or width/height pair.
 * @return string
 */
function fahar_theme_get_portfolio_lightbox_image_url( $post = null, $size = 'full' ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return '';
	}

	$image_id = fahar_theme_get_portfolio_lightbox_image_id( $post );

	if ( ! $image_id ) {
		return '';
	}

	if ( is_array( $size ) ) {
		$size = array_values( array_map( 'absint', array_slice( $size, 0, 2 ) ) );
		$size = 2 === count( $size ) && $size[0] && $size[1] ? $size : 'full';
	} else {
		$size = sanitize_key( (string) $size );
		$size = $size ? $size : 'full';
	}

	$url = wp_get_attachment_image_url( $image_id, $size );
	$url = apply_filters( 'fahar_theme_portfolio_lightbox_image_url', $url ? $url : '', $image_id, $size, $post );

	return esc_url_raw( (string) $url, array( 'http', 'https' ) );
}

/**
 * Return the verified portfolio taxonomy slugs.
 *
 * @return string[]
 */
function fahar_theme_get_portfolio_taxonomies() {
	$taxonomies = (array) apply_filters(
		'fahar_theme_portfolio_taxonomies',
		array(
			'astra-portfolio-categories',
			'astra-portfolio-other-categories',
			'astra-portfolio-tags',
		)
	);

	return array_values( array_unique( array_filter( array_map( 'sanitize_key', $taxonomies ) ) ) );
}

/**
 * Return the visitor-facing taxonomies used by Explore filter controls.
 *
 * The provider's secondary classification taxonomy remains available through
 * fahar_theme_get_portfolio_taxonomies() for internal integrations.
 *
 * @return string[]
 */
function fahar_theme_get_explore_filter_taxonomies() {
	$configured = fahar_theme_get_portfolio_taxonomies();
	$taxonomies = (array) apply_filters(
		'fahar_theme_explore_filter_taxonomies',
		array(
			'astra-portfolio-categories',
			'astra-portfolio-tags',
			'astra-portfolio-other-categories',
		)
	);
	$taxonomies = array_values( array_unique( array_filter( array_map( 'sanitize_key', $taxonomies ) ) ) );

	return array_values( array_intersect( $taxonomies, $configured ) );
}

/**
 * Return one verified visitor-facing Explore taxonomy by semantic role.
 *
 * @param string $role category, tag, or other (the provider's "other categories").
 * @return string
 */
function fahar_theme_get_explore_filter_taxonomy( $role ) {
	$mapping = array(
		'category' => 'astra-portfolio-categories',
		'tag'      => 'astra-portfolio-tags',
		'other'    => 'astra-portfolio-other-categories',
	);
	$role    = sanitize_key( (string) $role );

	if ( ! isset( $mapping[ $role ] ) ) {
		return '';
	}

	$taxonomy = $mapping[ $role ];

	return in_array( $taxonomy, fahar_theme_get_explore_filter_taxonomies(), true ) ? $taxonomy : '';
}

/**
 * Return a representative image attachment for a portfolio category.
 *
 * Taxonomy-image plugins may store a local attachment ID in term meta. When
 * none is available, the newest published portfolio cover supplies the card
 * image without introducing a separate category-media system.
 *
 * A thumbnail chosen in the Customizer's carousel section wins over both.
 *
 * @param WP_Term|int $category     Portfolio category term or term ID.
 * @param bool        $use_override Whether the Customizer thumbnail may answer.
 * @return int
 */
function fahar_theme_get_portfolio_category_image_id( $category, $use_override = true ) {
	$taxonomy  = fahar_theme_get_explore_filter_taxonomy( 'category' );
	$post_type = fahar_theme_get_portfolio_post_type();
	$category  = $category instanceof WP_Term
		? $category
		: ( $taxonomy ? get_term( absint( $category ), $taxonomy ) : null );

	if ( ! $category instanceof WP_Term || $taxonomy !== $category->taxonomy || ! $post_type ) {
		return 0;
	}

	$override = $use_override ? fahar_theme_get_carousel_term_image_id( 'portfolio', $category->term_id ) : 0;

	if ( $override ) {
		return $override;
	}

	static $image_ids             = array();
	static $fallback_image_ids    = null;

	if ( isset( $image_ids[ $category->term_id ] ) ) {
		return $image_ids[ $category->term_id ];
	}

	$meta_keys = (array) apply_filters(
		'fahar_theme_portfolio_category_image_meta_keys',
		array( 'thumbnail_id', 'image_id', 'category_image_id', 'category-image-id', 'taxonomy_image_id', 'category_image', 'image' ),
		$category
	);
	$image_id = 0;

	foreach ( array_filter( array_map( 'sanitize_key', $meta_keys ) ) as $meta_key ) {
		$image_id = fahar_theme_normalize_image_attachment_id( get_term_meta( $category->term_id, $meta_key, true ) );

		if ( $image_id ) {
			break;
		}
	}

	if ( ! $image_id ) {
		if ( null === $fallback_image_ids ) {
			$fallback_image_ids = get_transient( 'fahar_theme_category_image_fallbacks' );
		}

		// ponytail: one site-wide map, rebuilt after any portfolio change; per-term keys if rebuilds get slow.
		if ( ! is_array( $fallback_image_ids ) ) {
			$fallback_image_ids = array();
			$post_limit          = absint( apply_filters( 'fahar_theme_category_image_post_limit', 250 ) );
			$post_limit          = min( 1000, max( 100, $post_limit ) );
			$query               = fahar_theme_query_portfolios(
				array(
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'posts_per_page'         => $post_limit,
					'fields'                 => 'ids',
					'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => true,
				)
			);

			foreach ( $query->posts as $portfolio_id ) {
				$cover_id = fahar_theme_get_portfolio_cover_id( $portfolio_id );
				$terms    = $cover_id ? get_the_terms( $portfolio_id, $taxonomy ) : array();

				if ( ! $cover_id || is_wp_error( $terms ) || ! $terms ) {
					continue;
				}

				foreach ( $terms as $term ) {
					$term_path   = get_ancestors( $term->term_id, $taxonomy, 'taxonomy' );
					$term_path[] = $term->term_id;

					foreach ( array_map( 'absint', $term_path ) as $term_id ) {
						if ( ! isset( $fallback_image_ids[ $term_id ] ) ) {
							$fallback_image_ids[ $term_id ] = $cover_id;
						}
					}
				}
			}

			set_transient( 'fahar_theme_category_image_fallbacks', $fallback_image_ids, DAY_IN_SECONDS );
		}

		$image_id = isset( $fallback_image_ids[ $category->term_id ] ) ? $fallback_image_ids[ $category->term_id ] : 0;

		if ( ! $image_id ) {
			$query = fahar_theme_query_portfolios(
				array(
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'posts_per_page'         => 1,
					'fields'                 => 'ids',
					'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
					'tax_query'              => array(
						array(
							'taxonomy'         => $taxonomy,
							'field'            => 'term_id',
							'terms'            => array( $category->term_id ),
							'include_children' => true,
						),
					),
				)
			);
			$image_id = $query->posts ? fahar_theme_get_portfolio_cover_id( $query->posts[0] ) : 0;
		}
	}

	$image_id = fahar_theme_normalize_image_attachment_id(
		apply_filters( 'fahar_theme_portfolio_category_image_id', $image_id, $category )
	);
	$image_ids[ $category->term_id ] = $image_id;

	return $image_id;
}

/**
 * Return a representative image attachment for any portfolio term.
 *
 * Categories already have their own resolver, with term meta and a cached
 * site-wide fallback map behind it. Every other portfolio taxonomy falls back
 * to the cover of the newest published item carrying the term.
 *
 * @param WP_Term $term Portfolio term.
 * @return int
 */
function fahar_theme_get_portfolio_term_image_id( $term ) {
	$post_type = fahar_theme_get_portfolio_post_type();

	if ( ! $term instanceof WP_Term || ! $post_type ) {
		return 0;
	}

	if ( fahar_theme_get_explore_filter_taxonomy( 'category' ) === $term->taxonomy ) {
		return fahar_theme_get_portfolio_category_image_id( $term );
	}

	static $image_ids = array();
	$key = $term->taxonomy . ':' . $term->term_id;

	if ( ! isset( $image_ids[ $key ] ) ) {
		$query = fahar_theme_query_portfolios(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Single bounded row.
					array(
						'taxonomy'         => $term->taxonomy,
						'field'            => 'term_id',
						'terms'            => array( $term->term_id ),
						'include_children' => true,
					),
				),
			)
		);

		$image_ids[ $key ] = $query->posts ? fahar_theme_get_portfolio_cover_id( $query->posts[0] ) : 0;
	}

	return $image_ids[ $key ];
}

/**
 * Return the terms of one filter role used by published items in a category.
 *
 * Powers the "other categories" pills of a category view: only terms that
 * actually occur inside the chosen category are offered, most used first, so
 * every pill narrows the feed rather than emptying it. Results are cached as
 * term IDs and flushed with the other portfolio caches.
 *
 * @param WP_Term|int $category Portfolio category term or term ID.
 * @param string      $role     Filter role: other or tag.
 * @return WP_Term[]
 */
function fahar_theme_get_contextual_portfolio_terms( $category, $role = 'other' ) {
	$category_taxonomy = fahar_theme_get_explore_filter_taxonomy( 'category' );
	$term_taxonomy     = fahar_theme_get_explore_filter_taxonomy( $role );
	$category          = $category instanceof WP_Term
		? $category
		: ( $category_taxonomy ? get_term( absint( $category ), $category_taxonomy ) : null );
	$post_type         = fahar_theme_get_portfolio_post_type();

	if (
		! $category instanceof WP_Term
		|| $category_taxonomy !== $category->taxonomy
		|| ! $term_taxonomy
		|| ! taxonomy_exists( $term_taxonomy )
		|| ! $post_type
		|| ! is_object_in_taxonomy( $post_type, $term_taxonomy )
	) {
		return array();
	}

	$cache = get_transient( 'fahar_theme_contextual_terms' );
	$cache = is_array( $cache ) ? $cache : array();
	$key   = $role . ':' . $category->term_id;

	if ( ! isset( $cache[ $key ] ) ) {
		$post_limit = absint( apply_filters( 'fahar_theme_contextual_tag_post_limit', 1000 ) );
		$post_ids   = fahar_theme_query_portfolios(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'publish',
				'posts_per_page'         => min( 2000, max( 100, $post_limit ) ),
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded, cached.
					array(
						'taxonomy' => $category_taxonomy,
						'field'    => 'term_id',
						'terms'    => array( $category->term_id ),
					),
				),
			)
		)->posts;
		$term_ids   = $post_ids ? get_terms(
			array(
				'taxonomy'   => $term_taxonomy,
				'object_ids' => array_map( 'absint', $post_ids ),
				'hide_empty' => true,
				'fields'     => 'ids',
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 60,
			)
		) : array();

		$cache[ $key ] = is_wp_error( $term_ids ) ? array() : array_map( 'absint', $term_ids );
		set_transient( 'fahar_theme_contextual_terms', $cache, DAY_IN_SECONDS );
	}

	if ( ! $cache[ $key ] ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $term_taxonomy,
			'include'    => $cache[ $key ],
			'orderby'    => 'include',
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : array_values( $terms );
}

/**
 * Return public portfolio tags used by published items in one category.
 *
 * @param WP_Term|int $category Portfolio category term or term ID.
 * @return WP_Term[]
 */
function fahar_theme_get_contextual_portfolio_tags( $category ) {
	return fahar_theme_get_contextual_portfolio_terms( $category, 'tag' );
}

/**
 * Return verified portfolio terms for one or all configured taxonomies.
 *
 * @param int|WP_Post|null $post     Post ID, post object, or current post.
 * @param string|null      $taxonomy Taxonomy slug, or null for all.
 * @return WP_Term[]
 */
function fahar_theme_get_portfolio_terms( $post = null, $taxonomy = null ) {
	$post       = fahar_theme_normalize_portfolio_post( $post );
	$configured = fahar_theme_get_portfolio_taxonomies();

	if ( ! $post ) {
		return array();
	}

	if ( null !== $taxonomy ) {
		$taxonomy = sanitize_key( (string) $taxonomy );

		if ( ! in_array( $taxonomy, $configured, true ) ) {
			return array();
		}

		$configured = array( $taxonomy );
	}

	$taxonomies = array_values(
		array_filter(
			$configured,
			function ( $taxonomy_slug ) use ( $post ) {
				return taxonomy_exists( $taxonomy_slug ) && is_object_in_taxonomy( $post->post_type, $taxonomy_slug );
			}
		)
	);

	if ( ! $taxonomies ) {
		return array();
	}

	$terms = wp_get_object_terms( $post->ID, $taxonomies );

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	return array_values(
		array_filter(
			$terms,
			function ( $term ) {
				return $term instanceof WP_Term;
			}
		)
	);
}

/**
 * Resolve the page used for the Explore experience.
 *
 * @return int
 */
function fahar_theme_get_portfolio_page_id() {
	return absint( apply_filters( 'fahar_theme_portfolio_page_id', 0 ) );
}

/**
 * Resolve the fallback Explore page slug.
 *
 * @return string
 */
function fahar_theme_get_portfolio_page_slug() {
	return sanitize_title( (string) apply_filters( 'fahar_theme_portfolio_page_slug', 'portfolios' ) );
}

/**
 * Determine whether the current request is the Explore screen.
 *
 * @return bool
 */
function fahar_theme_is_portfolio_explore() {
	$page_id  = fahar_theme_get_portfolio_page_id();
	$slug     = fahar_theme_get_portfolio_page_slug();
	$taxonomy = fahar_theme_get_explore_filter_taxonomy( 'category' );

	// A category archive is Explore with a filter applied, so it counts too.
	$match = is_page_template( 'templates/page-portfolios.php' )
		|| ( $taxonomy && is_tax( $taxonomy ) );

	if ( $page_id ) {
		$match = $match || is_page( $page_id );
	} elseif ( $slug ) {
		$match = $match || is_page( $slug );
	}

	return (bool) apply_filters( 'fahar_theme_is_portfolio_explore', $match );
}

/**
 * Determine whether the current object is a configured portfolio item.
 *
 * @return bool
 */
function fahar_theme_is_portfolio_item() {
	$post_type = fahar_theme_get_portfolio_post_type();
	$match     = $post_type && post_type_exists( $post_type ) ? is_singular( $post_type ) : false;

	return (bool) apply_filters( 'fahar_theme_is_portfolio_item', $match, $post_type );
}

/**
 * Return the Explore URL without hardcoding a deployment domain.
 *
 * @return string
 */
function fahar_theme_get_portfolio_url() {
	$page_id = fahar_theme_get_portfolio_page_id();
	$slug    = fahar_theme_get_portfolio_page_slug();
	$url     = $page_id ? get_permalink( $page_id ) : home_url( $slug ? '/' . $slug . '/' : '/' );

	return (string) apply_filters( 'fahar_theme_portfolio_url', $url, $page_id );
}
