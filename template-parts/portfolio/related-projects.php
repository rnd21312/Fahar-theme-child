<?php
/**
 * Related projects: other case studies sharing an industry or category.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_cs_post = isset( $args['post'] ) ? fahar_theme_normalize_portfolio_post( $args['post'] ) : null;

if ( ! $fahar_cs_post instanceof WP_Post ) {
	return;
}

$fahar_related_limit = absint( apply_filters( 'fahar_theme_related_projects_count', 12 ) );
$fahar_related_limit = $fahar_related_limit ? min( 24, $fahar_related_limit ) : 12;
$fahar_related_tax_query = array();

$fahar_related_industry = fahar_theme_get_case_study_terms( $fahar_cs_post, 'industry' );

if ( $fahar_related_industry ) {
	$fahar_related_tax_query[] = array(
		'taxonomy' => fahar_theme_get_case_study_taxonomy( 'industry' ),
		'field'    => 'term_id',
		'terms'    => wp_list_pluck( $fahar_related_industry, 'term_id' ),
	);
} else {
	$fahar_related_category = fahar_theme_get_portfolio_terms( $fahar_cs_post, fahar_theme_get_explore_filter_taxonomy( 'category' ) );

	if ( $fahar_related_category ) {
		$fahar_related_tax_query[] = array(
			'taxonomy' => fahar_theme_get_explore_filter_taxonomy( 'category' ),
			'field'    => 'term_id',
			'terms'    => wp_list_pluck( $fahar_related_category, 'term_id' ),
		);
	}
}

if ( ! $fahar_related_tax_query ) {
	return;
}

$fahar_related_query = fahar_theme_query_portfolios(
	array(
		'post_type'              => fahar_theme_get_portfolio_post_type(),
		'post_status'            => 'publish',
		'post__not_in'           => array( $fahar_cs_post->ID ),
		'posts_per_page'         => $fahar_related_limit,
		'orderby'                => 'rand',
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'tax_query'              => $fahar_related_tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded, cached-friendly related lookup.
	)
);

if ( ! $fahar_related_query->have_posts() ) {
	wp_reset_postdata();
	return;
}
?>
<section class="fahar-case-study-related" aria-labelledby="fahar-case-study-related-title">
	<h2 id="fahar-case-study-related-title" class="fahar-case-study-related__heading"><?php esc_html_e( 'بیشتر ببینید', 'fahar-theme-child' ); ?></h2>
	<div class="fahar-explore__grid" data-fahar-masonry>
		<?php get_template_part( 'template-parts/portfolio/feed-cards', null, array( 'query' => $fahar_related_query ) ); ?>
	</div>
</section>
<?php
wp_reset_postdata();
unset(
	$fahar_cs_post,
	$fahar_related_limit,
	$fahar_related_tax_query,
	$fahar_related_industry,
	$fahar_related_category,
	$fahar_related_query
);
