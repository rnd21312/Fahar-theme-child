<?php
/**
 * Template Name: Fahar Portfolio Explore
 * Description: Full-bleed portfolio feed.
 *
 * Search with live suggestions, a category chip carousel and a masonry feed
 * that pages through `fahar_partial=1` JSON requests on the same URL. Also
 * serves portfolio category archives (see fahar_theme_force_theme_template()).
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'fahar_theme_explore_query_arg' ) ) :
/**
 * Read one public, read-only filter argument.
 *
 * @param string $key      Query argument name.
 * @param string $sanitize Either `title` for a slug or `text` for a phrase.
 * @return string
 */
function fahar_theme_explore_query_arg( $key, $sanitize = 'title' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public filtering.
	$value = isset( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';

	if ( ! is_scalar( $value ) ) {
		return '';
	}

	return 'text' === $sanitize
		? trim( sanitize_text_field( (string) $value ) )
		: sanitize_title( (string) $value );
}
endif;

if ( ! function_exists( 'fahar_theme_explore_resolve_term' ) ) :
/**
 * Resolve a filter slug to a term the portfolio query can use.
 *
 * @param string $taxonomy Taxonomy slug.
 * @param string $slug     Requested term slug.
 * @return WP_Term|null
 */
function fahar_theme_explore_resolve_term( $taxonomy, $slug ) {
	if ( '' === $slug || ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
		return null;
	}

	$term = get_term_by( 'slug', $slug, $taxonomy );

	return $term instanceof WP_Term ? $term : null;
}
endif;

/*
 * This template also serves portfolio category archives, so the queried object
 * is a term there rather than the Explore page.
 */
$fahar_archive_term = fahar_theme_is_portfolio_category_archive() ? get_queried_object() : null;
$fahar_archive_term = $fahar_archive_term instanceof WP_Term ? $fahar_archive_term : null;

/*
 * On a category archive the feed pages on the archive's own URL: the loader
 * only accepts next-page URLs on the path it started from.
 */
$fahar_carousel_base_url = fahar_theme_get_portfolio_url();

if ( $fahar_archive_term ) {
	$fahar_explore_title = $fahar_archive_term->name;
	$fahar_explore_url   = get_term_link( $fahar_archive_term );
	$fahar_explore_url   = is_wp_error( $fahar_explore_url ) ? $fahar_carousel_base_url : $fahar_explore_url;
} else {
	$fahar_explore_page_id = get_queried_object_id();
	$fahar_explore_title   = $fahar_explore_page_id ? get_the_title( $fahar_explore_page_id ) : '';
	$fahar_explore_url     = $fahar_explore_page_id ? get_permalink( $fahar_explore_page_id ) : '';
	$fahar_explore_url     = $fahar_explore_url ? $fahar_explore_url : fahar_theme_get_portfolio_url();
	$fahar_carousel_base_url = $fahar_explore_url;
}

if ( '' === trim( (string) $fahar_explore_title ) ) {
	$fahar_explore_title = __( 'نمونه‌کارها', 'fahar-theme-child' );
}

$fahar_search_term      = fahar_theme_explore_query_arg( 'portfolio_search', 'text' );
$fahar_sort_requested   = fahar_theme_explore_query_arg( 'portfolio_sort' );
$fahar_sort_key         = $fahar_sort_requested;
$fahar_sort_orders = array(
	'latest' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	'oldest' => array( 'date' => 'ASC', 'ID' => 'ASC' ),
	'az'     => array( 'title' => 'ASC', 'ID' => 'DESC' ),
);
$fahar_sort_key    = isset( $fahar_sort_orders[ $fahar_sort_key ] ) ? $fahar_sort_key : 'latest';

$fahar_explore_post_type = fahar_theme_get_portfolio_post_type();
$fahar_selected_terms    = array();
$fahar_filter_url_args   = array();

foreach (
	array(
		'portfolio_category'     => fahar_theme_get_explore_filter_taxonomy( 'category' ),
		'portfolio_tag'          => fahar_theme_get_explore_filter_taxonomy( 'tag' ),
		'portfolio_other'        => fahar_theme_get_explore_filter_taxonomy( 'other' ),
		'portfolio_service'      => fahar_theme_get_case_study_taxonomy( 'service' ),
		'portfolio_industry'     => fahar_theme_get_case_study_taxonomy( 'industry' ),
		'portfolio_project_type' => fahar_theme_get_case_study_taxonomy( 'type' ),
	) as $fahar_filter_key => $fahar_filter_taxonomy
) {
	$fahar_filter_term = fahar_theme_explore_resolve_term( $fahar_filter_taxonomy, fahar_theme_explore_query_arg( $fahar_filter_key ) );

	if ( $fahar_filter_term ) {
		$fahar_selected_terms[]                  = array( $fahar_filter_taxonomy, $fahar_filter_term );
		$fahar_filter_url_args[ $fahar_filter_key ] = $fahar_filter_term->slug;
	}
}

$fahar_active_category = isset( $fahar_filter_url_args['portfolio_category'] )
	? $fahar_filter_url_args['portfolio_category']
	: '';

// A category archive filters the feed; the term travels in the path, not a query argument.
if ( $fahar_archive_term && '' === $fahar_active_category ) {
	$fahar_selected_terms[] = array( $fahar_archive_term->taxonomy, $fahar_archive_term );
	$fahar_active_category  = $fahar_archive_term->slug;
}

/*
 * A category view offers that category's "other categories" as pills: a side
 * panel on wide screens, and in place of the carousel on phones.
 */
$fahar_category_term = $fahar_archive_term;

foreach ( $fahar_selected_terms as list( $fahar_selected_taxonomy, $fahar_selected_term ) ) {
	if ( fahar_theme_get_explore_filter_taxonomy( 'category' ) === $fahar_selected_taxonomy ) {
		$fahar_category_term = $fahar_selected_term;
	}
}

$fahar_other_terms  = $fahar_category_term ? fahar_theme_get_contextual_portfolio_terms( $fahar_category_term, 'other' ) : array();
$fahar_other_args   = array(
	'terms'       => $fahar_other_terms,
	'title'       => $fahar_category_term ? $fahar_category_term->name : '',
	'base_url'    => add_query_arg( array_diff_key( $fahar_filter_url_args, array( 'portfolio_other' => true ) ), $fahar_explore_url ),
	'active_slug' => isset( $fahar_filter_url_args['portfolio_other'] ) ? $fahar_filter_url_args['portfolio_other'] : '',
	'back_url'    => fahar_theme_get_portfolio_url(),
);
$fahar_shell_class  = 'fahar-app-shell fahar-explore';
$fahar_shell_class .= $fahar_category_term ? ' is-category-view' : '';
$fahar_shell_class .= $fahar_other_terms ? ' has-other-terms' : '';

$fahar_search_listbox_id = wp_unique_id( 'fahar-search-suggestions-' );

$fahar_explore_page   = absint( fahar_theme_explore_query_arg( 'fahar_page' ) );
$fahar_explore_page   = max( 1, min( 10000, $fahar_explore_page ? $fahar_explore_page : 1 ) );
$fahar_is_partial     = '1' === fahar_theme_explore_query_arg( 'fahar_partial' );
$fahar_posts_per_page = absint( apply_filters( 'fahar_theme_explore_posts_per_page', 24 ) );
$fahar_posts_per_page = $fahar_posts_per_page ? min( 100, $fahar_posts_per_page ) : 24;

/*
 * The unfiltered feed leads with the newest work from each category in a
 * shuffled order; an explicit sort or any active filter falls back to a plain
 * ordered query.
 */
$fahar_use_discovery   = '' === $fahar_sort_requested && '' === $fahar_search_term && ! $fahar_selected_terms;
$fahar_discovery_order = $fahar_use_discovery ? fahar_theme_get_portfolio_discovery_order() : array();
$fahar_discovery_total = count( $fahar_discovery_order );
$fahar_max_pages       = 0;

$fahar_explore_query_args = array(
	'post_type'           => $fahar_explore_post_type,
	'post_status'         => 'publish',
	'posts_per_page'      => $fahar_posts_per_page,
	'orderby'             => $fahar_sort_orders[ $fahar_sort_key ],
	'ignore_sticky_posts' => true,
	'paged'               => $fahar_explore_page,
	'no_found_rows'       => false,
);

if ( $fahar_discovery_total ) {
	$fahar_page_ids = array_slice( $fahar_discovery_order, ( $fahar_explore_page - 1 ) * $fahar_posts_per_page, $fahar_posts_per_page );
	$fahar_max_pages = (int) ceil( $fahar_discovery_total / $fahar_posts_per_page );

	$fahar_explore_query_args['post__in']      = $fahar_page_ids ? $fahar_page_ids : array( 0 );
	$fahar_explore_query_args['orderby']       = 'post__in';
	$fahar_explore_query_args['paged']         = 1;
	$fahar_explore_query_args['no_found_rows'] = true;
	unset( $fahar_explore_query_args['order'] );
}

if ( '' !== $fahar_search_term ) {
	$fahar_explore_query_args['s'] = fahar_theme_normalize_portfolio_search( $fahar_search_term );

	// A search ranks by match (title first) unless the visitor picked a sort.
	if ( '' === $fahar_sort_requested ) {
		$fahar_explore_query_args['orderby'] = 'relevance';
	}
}

if ( $fahar_selected_terms ) {
	$fahar_tax_query = array();

	foreach ( $fahar_selected_terms as list( $fahar_tax_taxonomy, $fahar_tax_term ) ) {
		$fahar_tax_query[] = array(
			'taxonomy' => $fahar_tax_taxonomy,
			'field'    => 'term_id',
			'terms'    => array( $fahar_tax_term->term_id ),
		);
	}

	if ( count( $fahar_tax_query ) > 1 ) {
		$fahar_tax_query['relation'] = 'AND';
	}

	$fahar_explore_query_args['tax_query'] = $fahar_tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded discovery filter.
}

$fahar_explore_query = null;

if ( $fahar_explore_post_type && post_type_exists( $fahar_explore_post_type ) ) {
	$fahar_explore_query = fahar_theme_query_portfolios( $fahar_explore_query_args );
}

$fahar_explore_next_url = '';

$fahar_total_pages = $fahar_max_pages
	? $fahar_max_pages
	: ( $fahar_explore_query instanceof WP_Query ? (int) $fahar_explore_query->max_num_pages : 0 );

if ( $fahar_explore_query instanceof WP_Query && $fahar_explore_page < $fahar_total_pages ) {
	$fahar_next_url_args = $fahar_filter_url_args;

	if ( '' !== $fahar_search_term ) {
		$fahar_next_url_args['portfolio_search'] = $fahar_search_term;
	}

	if ( 'latest' !== $fahar_sort_key ) {
		$fahar_next_url_args['portfolio_sort'] = $fahar_sort_key;
	}

	if ( $fahar_discovery_total ) {
		$fahar_next_url_args['fahar_seed'] = fahar_theme_get_portfolio_discovery_token();
	}

	$fahar_next_url_args['fahar_page'] = $fahar_explore_page + 1;
	$fahar_explore_next_url                = add_query_arg( $fahar_next_url_args, $fahar_explore_url );
}

// Progressive loading requests the next page of cards from this same route.
if ( $fahar_is_partial ) {
	ob_start();

	if ( $fahar_explore_query instanceof WP_Query && $fahar_explore_query->have_posts() ) {
		get_template_part( 'template-parts/portfolio/feed-cards', null, array( 'query' => $fahar_explore_query ) );
	}

	$fahar_cards_html = ob_get_clean();
	wp_reset_postdata();

	wp_send_json(
		array(
			'html'     => (string) $fahar_cards_html,
			'page'     => $fahar_explore_page,
			'next_url' => $fahar_explore_next_url,
			'has_more' => '' !== $fahar_explore_next_url,
		)
	);
}

get_header();
?>
<div class="<?php echo esc_attr( $fahar_shell_class ); ?>">
	<?php // A case study's back button returns to this exact view, filters included (see case-study.js). ?>
	<main id="content" class="fahar-main fahar-page" data-fahar-explore data-fahar-return-point>
		<h1 class="fahar-screen-reader-text"><?php echo esc_html( $fahar_explore_title ); ?></h1>

		<div class="fahar-explore__chrome" data-fahar-chrome>
			<?php if ( function_exists( 'fahar_theme_header_is_switchable' ) && fahar_theme_header_is_switchable() ) : ?>
				<?php /* The site header slides in from the right, so the arrow points left. */ ?>
				<button type="button" class="fahar-explore__switch fahar-lg fahar-lg--clear" data-fahar-header-switch aria-label="<?php esc_attr_e( 'نمایش منوی اصلی سایت', 'fahar-theme-child' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 12H5" /><path d="m11 6-6 6 6 6" /></svg>
				</button>
			<?php endif; ?>
			<form
			class="fahar-explore-search"
			role="search"
			method="get"
			action="<?php echo esc_url( $fahar_explore_url ); ?>"
			data-fahar-search-suggest
			data-endpoint="<?php echo esc_url( rest_url( 'fahar/v1/portfolio-suggestions' ) ); ?>"
			data-loading-message="<?php esc_attr_e( 'در حال جستجو…', 'fahar-theme-child' ); ?>"
			data-empty-message="<?php esc_attr_e( 'نتیجه‌ای پیدا نشد', 'fahar-theme-child' ); ?>"
			data-error-message="<?php esc_attr_e( 'پیشنهادها در دسترس نیستند؛ جستجوی معمولی همچنان کار می‌کند.', 'fahar-theme-child' ); ?>"
		>
			<label class="fahar-screen-reader-text" for="fahar-explore-search-input">
				<?php esc_html_e( 'جستجوی نمونه‌کارها', 'fahar-theme-child' ); ?>
			</label>
			<div class="fahar-search-bar">
				<span class="fahar-search-bar__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" focusable="false"><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" /></svg>
				</span>
				<input
					id="fahar-explore-search-input"
					class="fahar-search-bar__input"
					type="search"
					name="portfolio_search"
					value="<?php echo esc_attr( $fahar_search_term ); ?>"
					placeholder="<?php esc_attr_e( 'جستجوی نمونه‌کارها', 'fahar-theme-child' ); ?>"
					autocomplete="off"
					role="combobox"
					aria-autocomplete="list"
					aria-haspopup="listbox"
					aria-expanded="false"
					aria-controls="<?php echo esc_attr( $fahar_search_listbox_id ); ?>"
					data-fahar-search-input
				>
			</div>
			<?php foreach ( $fahar_filter_url_args as $fahar_hidden_key => $fahar_hidden_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $fahar_hidden_key ); ?>" value="<?php echo esc_attr( $fahar_hidden_value ); ?>">
			<?php endforeach; ?>
			<p class="fahar-search-status fahar-screen-reader-text" aria-live="polite" aria-atomic="true" data-fahar-search-status></p>
			<ul id="<?php echo esc_attr( $fahar_search_listbox_id ); ?>" class="fahar-search-suggestions fahar-lg fahar-lg--thick" role="listbox" data-fahar-search-listbox hidden></ul>
		</form>

			<?php
			get_template_part(
				'template-parts/portfolio/category-carousel',
				null,
				array(
					'terms'          => fahar_theme_get_portfolio_terms_for_carousel(),
					'label'          => __( 'دسته‌بندی نمونه‌کارها', 'fahar-theme-child' ),
					'image_callback' => 'fahar_theme_get_portfolio_category_image_id',
					'base_url'       => $fahar_carousel_base_url,
					'query_key'      => 'portfolio_category',
					'active_slug'    => $fahar_active_category,
				)
			);

			if ( $fahar_category_term ) {
				get_template_part( 'template-parts/portfolio/other-categories', null, $fahar_other_args + array( 'variant' => 'bar' ) );
			}
			?>
		</div>

		<div class="fahar-explore__body">
			<?php
			if ( $fahar_category_term ) {
				get_template_part( 'template-parts/portfolio/other-categories', null, $fahar_other_args + array( 'variant' => 'panel' ) );
			}
			?>

			<div class="fahar-explore__main">

		<?php if ( $fahar_explore_query instanceof WP_Query && $fahar_explore_query->have_posts() ) : ?>
			<div
				class="fahar-explore__feed"
				data-fahar-infinite-feed
				data-current-page="<?php echo esc_attr( $fahar_explore_page ); ?>"
				data-loading-message="<?php esc_attr_e( 'در حال بارگذاری نمونه‌کارهای بیشتر', 'fahar-theme-child' ); ?>"
				data-loaded-message="<?php esc_attr_e( '%d نمونه‌کار دیگر بارگذاری شد.', 'fahar-theme-child' ); ?>"
				data-error-message="<?php esc_attr_e( 'نمونه‌کارهای بیشتر بارگذاری نشد. دوباره تلاش کنید.', 'fahar-theme-child' ); ?>"
				data-end-message="<?php esc_attr_e( 'به پایان نمونه‌کارها رسیدید.', 'fahar-theme-child' ); ?>"
				data-retry-label="<?php esc_attr_e( 'تلاش دوباره', 'fahar-theme-child' ); ?>"
			>
				<div class="fahar-explore__grid" data-fahar-masonry data-fahar-feed-grid>
					<?php
					get_template_part(
						'template-parts/portfolio/feed-cards',
						null,
						array(
							'query'      => $fahar_explore_query,
							'above_fold' => 1 === $fahar_explore_page,
						)
					);
					?>
				</div>

				<?php if ( $fahar_explore_next_url ) : ?>
					<div class="fahar-explore-load" data-fahar-load-controls>
						<?php get_template_part( 'template-parts/portfolio/feed-skeleton' ); ?>
						<p class="fahar-explore-load__status" data-fahar-load-status aria-live="polite" aria-atomic="true"></p>
						<a class="fahar-button fahar-lg fahar-explore-load__link" href="<?php echo esc_url( $fahar_explore_next_url ); ?>" data-fahar-load-more><?php esc_html_e( 'نمایش بیشتر', 'fahar-theme-child' ); ?></a>
					</div>
				<?php endif; ?>
			</div>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<?php
			get_template_part(
				'template-parts/portfolio/empty-state',
				null,
				array(
					'search_term' => $fahar_search_term,
					'has_filters' => (bool) $fahar_selected_terms,
					'reset_url'   => $fahar_carousel_base_url,
				)
			);
			?>
		<?php endif; ?>
			</div>
		</div>
	</main>
</div>
<?php
get_footer();

unset(
	$fahar_archive_term,
	$fahar_carousel_base_url,
	$fahar_category_term,
	$fahar_selected_taxonomy,
	$fahar_selected_term,
	$fahar_other_terms,
	$fahar_other_args,
	$fahar_shell_class,
	$fahar_active_category,
	$fahar_search_listbox_id,
	$fahar_hidden_key,
	$fahar_hidden_value,
	$fahar_explore_page_id,
	$fahar_explore_title,
	$fahar_explore_url,
	$fahar_search_term,
	$fahar_sort_key,
	$fahar_sort_orders,
	$fahar_explore_post_type,
	$fahar_selected_terms,
	$fahar_filter_url_args,
	$fahar_filter_key,
	$fahar_filter_taxonomy,
	$fahar_filter_term,
	$fahar_explore_page,
	$fahar_is_partial,
	$fahar_posts_per_page,
	$fahar_explore_query_args,
	$fahar_sort_requested,
	$fahar_use_discovery,
	$fahar_discovery_order,
	$fahar_discovery_total,
	$fahar_max_pages,
	$fahar_total_pages,
	$fahar_page_ids,
	$fahar_tax_query,
	$fahar_tax_taxonomy,
	$fahar_tax_term,
	$fahar_explore_query,
	$fahar_explore_next_url,
	$fahar_next_url_args,
	$fahar_cards_html
);
