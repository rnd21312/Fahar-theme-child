<?php
/**
 * Blog feed.
 *
 * Uses the Explore shell so it inherits the same page frame and progressive
 * loading, but a uniform grid rather than masonry: article covers are one size.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_blog_heading     = isset( $args['heading'] ) ? (string) $args['heading'] : '';
$fahar_blog_paged       = fahar_theme_get_blog_requested_page();
$fahar_blog_query       = fahar_theme_get_blog_feed_query( $fahar_blog_paged );
$fahar_blog_url         = fahar_theme_get_blog_feed_url();
$fahar_blog_search      = fahar_theme_get_blog_search_term();
$fahar_blog_filter_args = fahar_theme_get_blog_filter_args();
$fahar_blog_listbox_id  = wp_unique_id( 'fahar-blog-suggestions-' );
$fahar_blog_queried     = get_queried_object();
$fahar_blog_active_term = $fahar_blog_queried instanceof WP_Term ? $fahar_blog_queried->slug : '';
$fahar_blog_next_url    = $fahar_blog_paged < (int) $fahar_blog_query->max_num_pages
	? add_query_arg(
		array_merge( $fahar_blog_filter_args, array( 'fahar_page' => $fahar_blog_paged + 1 ) ),
		$fahar_blog_url
	)
	: '';
?>
<div class="fahar-app-shell fahar-explore" data-fahar-explore>
	<main id="content" class="fahar-main fahar-page" data-fahar-blog-feed>
		<h1 class="fahar-screen-reader-text">
			<?php echo esc_html( '' !== $fahar_blog_heading ? $fahar_blog_heading : __( 'مقالات', 'fahar-theme-child' ) ); ?>
		</h1>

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
				action="<?php echo esc_url( $fahar_blog_url ); ?>"
				data-fahar-search-suggest
				data-endpoint="<?php echo esc_url( rest_url( 'fahar/v1/post-suggestions' ) ); ?>"
				data-loading-message="<?php esc_attr_e( 'در حال جستجو…', 'fahar-theme-child' ); ?>"
				data-empty-message="<?php esc_attr_e( 'نتیجه‌ای پیدا نشد', 'fahar-theme-child' ); ?>"
				data-error-message="<?php esc_attr_e( 'پیشنهادها در دسترس نیستند؛ جستجوی معمولی همچنان کار می‌کند.', 'fahar-theme-child' ); ?>"
			>
				<label class="fahar-screen-reader-text" for="fahar-blog-search-input">
					<?php esc_html_e( 'جستجوی مقالات', 'fahar-theme-child' ); ?>
				</label>
				<div class="fahar-search-bar">
					<span class="fahar-search-bar__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" focusable="false"><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" /></svg>
					</span>
					<input
						id="fahar-blog-search-input"
						class="fahar-search-bar__input"
						type="search"
						name="blog_search"
						value="<?php echo esc_attr( $fahar_blog_search ); ?>"
						placeholder="<?php esc_attr_e( 'جستجوی مقالات', 'fahar-theme-child' ); ?>"
						autocomplete="off"
						role="combobox"
						aria-autocomplete="list"
						aria-haspopup="listbox"
						aria-expanded="false"
						aria-controls="<?php echo esc_attr( $fahar_blog_listbox_id ); ?>"
						data-fahar-search-input
					>
				</div>
				<p class="fahar-search-status fahar-screen-reader-text" aria-live="polite" aria-atomic="true" data-fahar-search-status></p>
				<ul id="<?php echo esc_attr( $fahar_blog_listbox_id ); ?>" class="fahar-search-suggestions fahar-lg fahar-lg--thick" role="listbox" data-fahar-search-listbox hidden></ul>
			</form>

			<?php
			get_template_part(
				'template-parts/portfolio/category-carousel',
				null,
				array(
					'terms'          => fahar_theme_get_blog_categories(),
					'label'          => __( 'دسته‌بندی مقالات', 'fahar-theme-child' ),
					'image_callback' => 'fahar_theme_get_blog_category_image_id',
					'active_slug'    => $fahar_blog_active_term,
				)
			);
			?>
		</div>

		<?php if ( $fahar_blog_query->have_posts() ) : ?>
			<div
				class="fahar-explore__feed"
				data-fahar-infinite-feed
				data-current-page="<?php echo esc_attr( $fahar_blog_paged ); ?>"
				data-loading-message="<?php esc_attr_e( 'در حال بارگذاری مقالات بیشتر', 'fahar-theme-child' ); ?>"
				data-loaded-message="<?php esc_attr_e( '%d مقاله دیگر بارگذاری شد.', 'fahar-theme-child' ); ?>"
				data-error-message="<?php esc_attr_e( 'مقالات بیشتر بارگذاری نشد. دوباره تلاش کنید.', 'fahar-theme-child' ); ?>"
				data-end-message="<?php esc_attr_e( 'به پایان مقالات رسیدید.', 'fahar-theme-child' ); ?>"
				data-retry-label="<?php esc_attr_e( 'تلاش دوباره', 'fahar-theme-child' ); ?>"
			>
				<div class="fahar-blog-grid" data-fahar-feed-grid>
					<?php
					while ( $fahar_blog_query->have_posts() ) :
						$fahar_blog_query->the_post();
						get_template_part(
							'template-parts/blog/card',
							null,
							array(
								'post'  => get_post(),
								'eager' => 1 === $fahar_blog_paged && $fahar_blog_query->current_post < 3,
							)
						);
					endwhile;
					?>
				</div>

				<?php if ( '' !== $fahar_blog_next_url ) : ?>
					<div class="fahar-explore-load" data-fahar-load-controls>
						<?php get_template_part( 'template-parts/portfolio/feed-skeleton' ); ?>
						<p class="fahar-explore-load__status" data-fahar-load-status aria-live="polite" aria-atomic="true"></p>
						<a class="fahar-button fahar-lg fahar-explore-load__link" href="<?php echo esc_url( $fahar_blog_next_url ); ?>" data-fahar-load-more>
							<?php esc_html_e( 'نمایش بیشتر', 'fahar-theme-child' ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<div class="fahar-empty-state">
				<?php if ( '' !== $fahar_blog_search ) : ?>
					<p>
						<?php
						printf(
							/* translators: %s: search term. */
							esc_html__( 'برای «%s» مقاله‌ای پیدا نشد.', 'fahar-theme-child' ),
							esc_html( $fahar_blog_search )
						);
						?>
					</p>
					<a class="fahar-button fahar-lg" href="<?php echo esc_url( $fahar_blog_url ); ?>">
						<?php esc_html_e( 'نمایش همه مقالات', 'fahar-theme-child' ); ?>
					</a>
				<?php else : ?>
					<p><?php esc_html_e( 'هنوز مقاله‌ای منتشر نشده است.', 'fahar-theme-child' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</main>
</div>
<?php
unset(
	$fahar_blog_heading,
	$fahar_blog_paged,
	$fahar_blog_query,
	$fahar_blog_url,
	$fahar_blog_search,
	$fahar_blog_filter_args,
	$fahar_blog_listbox_id,
	$fahar_blog_queried,
	$fahar_blog_active_term,
	$fahar_blog_next_url
);
