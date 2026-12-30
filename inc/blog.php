<?php
/**
 * Blog feed data and progressive loading.
 *
 * The blog archive reuses the Explore feed loader, so it answers the same
 * partial-page protocol: `fahar_partial=1` returns just the next page of cards
 * as JSON.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the number of posts in one blog feed page.
 *
 * @return int
 */
function fahar_theme_get_blog_posts_per_page() {
	$per_page = absint( apply_filters( 'fahar_theme_blog_posts_per_page', 24 ) );

	return $per_page ? min( 100, $per_page ) : 24;
}

/**
 * Return the blog feed search term from the request.
 *
 * The blog feed answers on the same route as the archive it sits on, so the
 * term travels in its own argument rather than `s`, which WordPress would
 * route to the core search template instead.
 *
 * @return string
 */
function fahar_theme_get_blog_search_term() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public filter.
	$term = isset( $_GET['blog_search'] ) ? sanitize_text_field( wp_unslash( $_GET['blog_search'] ) ) : '';

	return trim( (string) $term );
}

/**
 * Return the requested blog feed page.
 *
 * The feed's own "show more" links page with `fahar_page`; core `paged` is
 * still honoured for /page/N/ URLs.
 *
 * @return int
 */
function fahar_theme_get_blog_requested_page() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public pagination.
	$page = isset( $_GET['fahar_page'] ) ? absint( wp_unslash( $_GET['fahar_page'] ) ) : 0;

	return max( 1, min( 10000, max( $page, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ) ) );
}

/**
 * Return the blog feed query arguments that must survive pagination.
 *
 * @return array<string, string>
 */
function fahar_theme_get_blog_filter_args() {
	$search = fahar_theme_get_blog_search_term();

	return '' !== $search ? array( 'blog_search' => $search ) : array();
}

/**
 * Build the blog feed query for a page of posts.
 *
 * On a real archive the main query already holds the right posts; on the blog
 * page — an ordinary Page rather than the WordPress posts index — they are
 * fetched here.
 *
 * @param int $paged Requested page number.
 * @return WP_Query
 */
function fahar_theme_get_blog_feed_query( $paged = 1 ) {
	$paged  = max( 1, absint( $paged ) );
	$search = fahar_theme_get_blog_search_term();

	// A search narrows the feed, so the main query no longer describes it.
	if ( '' === $search && ! is_page() && isset( $GLOBALS['wp_query'] ) && $GLOBALS['wp_query'] instanceof WP_Query && 1 === $paged ) {
		return $GLOBALS['wp_query'];
	}

	$query_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => fahar_theme_get_blog_posts_per_page(),
		'paged'               => $paged,
		'ignore_sticky_posts' => true,
	);

	if ( '' !== $search ) {
		$query_args['s']       = $search;
		$query_args['orderby'] = 'relevance';
	}

	// Keep the term when paging inside a category or tag archive.
	$queried = get_queried_object();

	if ( $queried instanceof WP_Term ) {
		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Single-term archive filter.
			array(
				'taxonomy' => $queried->taxonomy,
				'field'    => 'term_id',
				'terms'    => array( $queried->term_id ),
			),
		);
	}

	return new WP_Query( $query_args );
}

/**
 * Return a representative image for a blog category.
 *
 * WordPress categories carry no image, so a thumbnail chosen in the
 * Customizer's carousel section is used, and otherwise the newest post with a
 * featured image stands in for the term.
 *
 * @param WP_Term|int $term         Blog category.
 * @param bool        $use_override Whether the Customizer thumbnail may answer.
 * @return int
 */
function fahar_theme_get_blog_category_image_id( $term, $use_override = true ) {
	$term = $term instanceof WP_Term ? $term : get_term( absint( $term ), 'category' );

	if ( ! $term instanceof WP_Term ) {
		return 0;
	}

	$override = $use_override ? fahar_theme_get_carousel_term_image_id( 'blog', $term->term_id ) : 0;

	if ( $override ) {
		return $override;
	}

	static $image_ids = array();

	if ( isset( $image_ids[ $term->term_id ] ) ) {
		return $image_ids[ $term->term_id ];
	}

	$posts = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_key'               => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded single-row lookup.
			'cat'                    => $term->term_id,
		)
	);

	$image_ids[ $term->term_id ] = $posts
		? fahar_theme_normalize_image_attachment_id( get_post_thumbnail_id( $posts[0] ) )
		: 0;

	return $image_ids[ $term->term_id ];
}

/**
 * Return the blog categories used by the feed carousel.
 *
 * Order and visibility are set in Appearance → Customize (see inc/customizer.php).
 *
 * @return WP_Term[]
 */
function fahar_theme_get_blog_categories() {
	return fahar_theme_get_carousel_terms( 'blog' );
}

/**
 * Answer a blog feed partial request with the next page of cards.
 *
 * @return void
 */
function fahar_theme_handle_blog_partial_request() {
	if ( ! fahar_theme_is_blog_archive() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only same-route partial response.
	$partial = isset( $_GET['fahar_partial'] ) ? sanitize_text_field( wp_unslash( $_GET['fahar_partial'] ) ) : '';

	if ( '1' !== $partial ) {
		return;
	}

	$paged = fahar_theme_get_blog_requested_page();
	$query = fahar_theme_get_blog_feed_query( $paged );

	ob_start();

	while ( $query->have_posts() ) {
		$query->the_post();
		get_template_part( 'template-parts/blog/card', null, array( 'post' => get_post() ) );
	}

	$cards_html = ob_get_clean();
	wp_reset_postdata();

	$has_more = $paged < (int) $query->max_num_pages;

	wp_send_json(
		array(
			'html'     => (string) $cards_html,
			'page'     => $paged,
			'next_url' => $has_more ? add_query_arg(
				array_merge( fahar_theme_get_blog_filter_args(), array( 'fahar_page' => $paged + 1 ) ),
				fahar_theme_get_blog_feed_url()
			) : '',
			'has_more' => $has_more,
		)
	);
}
add_action( 'template_redirect', 'fahar_theme_handle_blog_partial_request' );

/**
 * Return the canonical URL of the current blog feed, without paging arguments.
 *
 * @return string
 */
function fahar_theme_get_blog_feed_url() {
	$queried = get_queried_object();

	if ( $queried instanceof WP_Term ) {
		$link = get_term_link( $queried );

		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}

	if ( $queried instanceof WP_Post ) {
		return (string) get_permalink( $queried );
	}

	return home_url( '/' );
}

/**
 * Whether the current request is a single article, shown in the paper tone.
 *
 * @return bool
 */
function fahar_theme_is_blog_article() {
	return (bool) apply_filters( 'fahar_theme_is_blog_article', is_singular( 'post' ) && ! fahar_theme_is_elementor_canvas_template() );
}

/**
 * Return the blog's own page: the posts page, else the page with the blog slug.
 *
 * @return string Empty when the site has neither.
 */
function fahar_theme_get_blog_index_url() {
	$blog_page = fahar_theme_resolve_public_page(
		absint( apply_filters( 'fahar_theme_blog_page_id', (int) get_option( 'page_for_posts' ) ) ),
		sanitize_title( (string) apply_filters( 'fahar_theme_blog_page_slug', 'blog' ) )
	);

	return $blog_page instanceof WP_Post ? (string) get_permalink( $blog_page ) : '';
}

/**
 * Estimate an article's reading time.
 *
 * Counts words in the rendered text (Elementor keeps a plain copy in the
 * post content) at a relaxed Persian reading pace.
 *
 * @param int|WP_Post $post Post.
 * @return int Minutes, at least one.
 */
function fahar_theme_get_reading_minutes( $post ) {
	$post = get_post( $post );

	if ( ! $post instanceof WP_Post ) {
		return 1;
	}

	$text  = wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
	$words = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
	$pace  = max( 60, (int) apply_filters( 'fahar_theme_reading_words_per_minute', 200 ) );

	return max( 1, (int) ceil( count( (array) $words ) / $pace ) );
}

/**
 * Return up to three articles related to one: its categories first, then the newest.
 *
 * @param int $post_id Post ID.
 * @return int[]
 */
function fahar_theme_get_related_article_ids( $post_id ) {
	$post_id = absint( $post_id );
	$args    = array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'posts_per_page'         => 3,
		'post__not_in'           => array( $post_id ),
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_term_cache' => false,
	);
	$terms   = wp_get_post_categories( $post_id );
	$ids     = $terms ? get_posts( $args + array( 'category__in' => $terms ) ) : array();

	if ( count( $ids ) < 3 ) {
		$args['post__not_in']   = array_merge( array( $post_id ), $ids );
		$args['posts_per_page'] = 3 - count( $ids );
		$ids                    = array_merge( $ids, get_posts( $args ) );
	}

	return array_map( 'absint', $ids );
}

/**
 * Tag an article's body with the paper tone.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fahar_theme_article_body_class( $classes ) {
	if ( fahar_theme_is_blog_article() ) {
		$classes[] = 'fahar-tone-paper';
	}

	return $classes;
}
add_filter( 'body_class', 'fahar_theme_article_body_class' );

/**
 * Before the first paint of an article opened directly: start dark, then settle into paper.
 *
 * The page's first frame keeps the site's dark tone (`fahar-tone-arriving`);
 * two frames after the document is parsed the class goes and the registered
 * colour tokens fade to paper (blog-single.css). Skipped for reduced motion.
 *
 * @return void
 */
function fahar_theme_print_article_tone_intro() {
	if ( ! fahar_theme_is_blog_article() ) {
		return;
	}

	echo '<script>(function(d){if(matchMedia("(prefers-reduced-motion: reduce)").matches)return;var r=d.documentElement;r.classList.add("fahar-tone-arriving");d.addEventListener("DOMContentLoaded",function(){requestAnimationFrame(function(){requestAnimationFrame(function(){r.classList.remove("fahar-tone-arriving")})})})})(document)</script>' . "\n";
}
add_action( 'wp_head', 'fahar_theme_print_article_tone_intro', 2 );

/**
 * Apply the reader's dark-page choice before the first paint, on every page.
 *
 * The eye button in the bottom navigation turns an article's paper dark; the
 * choice lives in this browser only and is put on the root element
 * (`data-fahar-reading="night"`), which the page shell never replaces
 * (assets/js/mobile-nav.js keeps it up to date).
 *
 * @return void
 */
function fahar_theme_print_reading_preferences() {
	echo '<script>try{if("night"===localStorage.getItem("fahar-reading"))document.documentElement.dataset.faharReading="night"}catch(e){}</script>' . "\n";
}
add_action( 'wp_head', 'fahar_theme_print_reading_preferences', 2 );

/**
 * Return the articles before and after one: the older is "next" in the feed's reading order, the newer "previous".
 *
 * @param int $post_id Post ID.
 * @return array{previous: WP_Post|null, next: WP_Post|null}
 */
function fahar_theme_get_adjacent_articles( $post_id ) {
	$post = get_post( absint( $post_id ) );

	if ( ! $post instanceof WP_Post ) {
		return array(
			'previous' => null,
			'next'     => null,
		);
	}

	// get_adjacent_post() reads the global post; its "previous" is the older one.
	$previous_global = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.

	$older = get_adjacent_post( false, '', true );
	$newer = get_adjacent_post( false, '', false );

	$GLOBALS['post'] = $previous_global; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring what was there.

	return array(
		'previous' => $newer instanceof WP_Post ? $newer : null,
		'next'     => $older instanceof WP_Post ? $older : null,
	);
}

/**
 * Return the newest articles, for the article's side column.
 *
 * @param int $exclude Post ID to leave out.
 * @param int $count   How many.
 * @return int[]
 */
function fahar_theme_get_latest_article_ids( $exclude, $count = 4 ) {
	return array_map(
		'absint',
		get_posts(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'posts_per_page'         => max( 1, absint( $count ) ),
				'post__not_in'           => array( absint( $exclude ) ),
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
			)
		)
	);
}
