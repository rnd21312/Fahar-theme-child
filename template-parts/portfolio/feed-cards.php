<?php
/**
 * Render Portfolio Card instances for an Explore query.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_feed_query = isset( $args['query'] ) && $args['query'] instanceof WP_Query ? $args['query'] : null;

if ( ! $fahar_feed_query ) {
	return;
}

/*
 * Every card reads its cover attachment and that attachment's metadata. Load
 * them for the whole page in two queries instead of two per card.
 */
$fahar_feed_cover_ids = array();

foreach ( $fahar_feed_query->posts as $fahar_feed_post ) {
	$fahar_feed_post = get_post( $fahar_feed_post );

	if ( $fahar_feed_post instanceof WP_Post ) {
		$fahar_feed_cover_ids[] = absint( fahar_theme_get_portfolio_meta_value( $fahar_feed_post, 'cover_id' ) );
		$fahar_feed_cover_ids[] = absint( get_post_thumbnail_id( $fahar_feed_post ) );
	}
}

$fahar_feed_cover_ids = array_values( array_unique( array_filter( $fahar_feed_cover_ids ) ) );

if ( $fahar_feed_cover_ids ) {
	_prime_post_caches( $fahar_feed_cover_ids, false, true );
}

// The first row is on screen at load: fetch it eagerly, the rest lazily.
$fahar_feed_eager = ! empty( $args['above_fold'] ) ? 4 : 0;

while ( $fahar_feed_query->have_posts() ) {
	$fahar_feed_query->the_post();
	get_template_part(
		'template-parts/portfolio/card',
		null,
		array(
			'post'  => get_post(),
			'eager' => $fahar_feed_query->current_post < $fahar_feed_eager,
		)
	);
}

unset( $fahar_feed_query, $fahar_feed_cover_ids, $fahar_feed_post, $fahar_feed_eager );
