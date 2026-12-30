<?php
/**
 * Single article, read like a book: the paper tone (blog-single.css).
 *
 * The theme owns the whole page: crumbs, categories, title and byline, the
 * cover, then a reading grid (contents on the start side, the text, a side
 * column of share and latest articles on wide screens), tags, share, the
 * author, previous/next navigation, related articles and comments. The post
 * content is Elementor's words and widgets reduced to plain markup
 * (inc/article-content.php), so none of its layout reaches the page.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$fahar_icon = static function ( $paths ) {
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths . '</svg>';
};

while ( have_posts() ) :
	the_post();

	$fahar_post_id    = get_the_ID();
	$fahar_categories = get_the_category();
	$fahar_tags       = get_the_tags();
	$fahar_author_id  = (int) get_the_author_meta( 'ID' );
	$fahar_blog_url   = fahar_theme_get_blog_index_url();
	$fahar_minutes    = fahar_theme_get_reading_minutes( $fahar_post_id );
	$fahar_updated    = get_the_modified_time( 'U' ) - get_the_time( 'U' ) > DAY_IN_SECONDS;
	$fahar_permalink  = get_permalink();
	$fahar_title      = get_the_title();
	$fahar_bio        = get_the_author_meta( 'description' );
	$fahar_comments   = (int) get_comments_number();
	$fahar_adjacent   = fahar_theme_get_adjacent_articles( $fahar_post_id );
	$fahar_latest     = fahar_theme_get_latest_article_ids( $fahar_post_id, 4 );
	$fahar_share      = array(
		'telegram' => array(
			'label' => __( 'تلگرام', 'fahar-theme-child' ),
			'url'   => add_query_arg( array( 'url' => rawurlencode( $fahar_permalink ), 'text' => rawurlencode( $fahar_title ) ), 'https://t.me/share/url' ),
			'icon'  => '<path d="M21 4 3 11l6 2 2 6 3-4 5 4z" /><path d="m9 13 12-9" />',
		),
		'whatsapp' => array(
			'label' => __( 'واتس‌اپ', 'fahar-theme-child' ),
			'url'   => add_query_arg( 'text', rawurlencode( $fahar_title . ' ' . $fahar_permalink ), 'https://wa.me/' ),
			'icon'  => '<path d="M12 3.2a8.8 8.8 0 0 0-7.6 13.2L3.2 20.8l4.5-1.2A8.8 8.8 0 1 0 12 3.2z" />',
		),
		'linkedin' => array(
			'label' => __( 'لینکدین', 'fahar-theme-child' ),
			'url'   => add_query_arg( 'url', rawurlencode( $fahar_permalink ), 'https://www.linkedin.com/sharing/share-offsite/' ),
			'icon'  => '<rect x="3.5" y="3.5" width="17" height="17" rx="3" /><path d="M8 10.5V16M8 7.5v.01M12 16v-3.2a2.3 2.3 0 0 1 4.6 0V16M12 10.5V16" />',
		),
	);

	// The share buttons are printed twice (side column on wide screens, foot elsewhere); CSS shows one.
	$fahar_render_share = static function ( $modifier ) use ( $fahar_share, $fahar_icon, $fahar_permalink, $fahar_title ) {
		?>
		<div class="fahar-share fahar-share--<?php echo esc_attr( $modifier ); ?>">
			<span class="fahar-share__label"><?php esc_html_e( 'اشتراک‌گذاری', 'fahar-theme-child' ); ?></span>
			<?php foreach ( $fahar_share as $fahar_network ) : ?>
				<a class="fahar-share__button" href="<?php echo esc_url( $fahar_network['url'] ); ?>" target="_blank" rel="noopener">
					<span class="fahar-screen-reader-text"><?php echo esc_html( $fahar_network['label'] ); ?></span>
					<?php echo $fahar_icon( $fahar_network['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
				</a>
			<?php endforeach; ?>
			<button type="button" class="fahar-share__button" data-fahar-article-share data-fahar-url="<?php echo esc_url( $fahar_permalink ); ?>" data-fahar-title="<?php echo esc_attr( $fahar_title ); ?>" data-fahar-copied="<?php esc_attr_e( 'پیوند کپی شد', 'fahar-theme-child' ); ?>">
				<span class="fahar-screen-reader-text"><?php esc_html_e( 'کپی پیوند یا اشتراک‌گذاری', 'fahar-theme-child' ); ?></span>
				<?php echo $fahar_icon( '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1" /><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
			</button>
		</div>
		<?php
	};
	?>
	<main id="content" class="fahar-article-page">
		<div class="fahar-read-progress" data-fahar-read-progress aria-hidden="true"></div>

		<article id="post-<?php the_ID(); ?>" <?php post_class( 'fahar-article' ); ?>>
			<header class="fahar-article__head">
				<nav class="fahar-crumbs" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'fahar-theme-child' ); ?>">
					<ol>
						<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'fahar-theme-child' ); ?></a></li>
						<?php if ( $fahar_blog_url ) : ?>
							<li><a href="<?php echo esc_url( $fahar_blog_url ); ?>"><?php esc_html_e( 'وبلاگ', 'fahar-theme-child' ); ?></a></li>
						<?php endif; ?>
						<?php if ( $fahar_categories ) : ?>
							<li><a href="<?php echo esc_url( get_category_link( $fahar_categories[0] ) ); ?>"><?php echo esc_html( $fahar_categories[0]->name ); ?></a></li>
						<?php endif; ?>
					</ol>
				</nav>

				<h1 class="fahar-article__title"><?php echo esc_html( $fahar_title ); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<p class="fahar-article__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>

				<div class="fahar-meta">
					<span class="fahar-meta__author">
						<?php echo get_avatar( $fahar_author_id, 72, '', '', array( 'loading' => 'eager' ) ); ?>
						<span class="fahar-meta__label"><?php esc_html_e( 'نویسنده', 'fahar-theme-child' ); ?></span>
						<span class="fahar-meta__name"><?php the_author(); ?></span>
					</span>
					<ul class="fahar-meta__list">
						<li class="fahar-meta__item">
							<?php echo $fahar_icon( '<rect x="3.5" y="5" width="17" height="15" rx="2.5" /><path d="M3.5 10h17M8 3v4M16 3v4" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
							<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						</li>
						<?php if ( $fahar_updated ) : ?>
							<li class="fahar-meta__item">
								<?php echo $fahar_icon( '<path d="M20 11a8 8 0 1 0-2.3 5.7" /><path d="M20 5v6h-6" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
								<?php
								/* translators: %s: date the article was last updated. */
								printf( esc_html__( 'به‌روزرسانی %s', 'fahar-theme-child' ), '<time datetime="' . esc_attr( get_the_modified_date( DATE_W3C ) ) . '">' . esc_html( get_the_modified_date() ) . '</time>' );
								?>
							</li>
						<?php endif; ?>
						<li class="fahar-meta__item">
							<?php echo $fahar_icon( '<circle cx="12" cy="12" r="8.5" /><path d="M12 7.5V12l3 2" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
							<?php
							/* translators: %s: reading time in minutes. */
							printf( esc_html__( '%s دقیقه مطالعه', 'fahar-theme-child' ), esc_html( fahar_theme_localize_digits( $fahar_minutes ) ) );
							?>
						</li>
						<?php if ( $fahar_comments ) : ?>
							<li class="fahar-meta__item">
								<?php echo $fahar_icon( '<path d="M4 5h16v11H9l-5 4z" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
								<a href="#comments">
									<?php
									/* translators: %s: number of comments. */
									printf( esc_html__( '%s دیدگاه', 'fahar-theme-child' ), esc_html( fahar_theme_localize_digits( $fahar_comments ) ) );
									?>
								</a>
							</li>
						<?php endif; ?>
					</ul>
				</div>

				<?php if ( $fahar_categories ) : ?>
					<ul class="fahar-chips">
						<?php foreach ( $fahar_categories as $fahar_category ) : ?>
							<li><a class="fahar-chip" href="<?php echo esc_url( get_category_link( $fahar_category ) ); ?>"><?php echo esc_html( $fahar_category->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="fahar-article__cover">
					<?php
					the_post_thumbnail(
						'large',
						array(
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'decoding'      => 'async',
							'sizes'         => '(min-width: 64rem) 60rem, 100vw',
						)
					);
					?>
				</figure>
			<?php endif; ?>

			<div class="fahar-article__grid">
				<aside class="fahar-article__aside fahar-article__aside--start">
					<?php /* Filled from the article's headings by blog-single.js; hidden when there are too few. */ ?>
					<nav class="fahar-toc fahar-lg fahar-lg--thick fahar-lg--static fahar-lg--flat fahar-lg--no-refract" aria-label="<?php esc_attr_e( 'فهرست مطالب', 'fahar-theme-child' ); ?>" data-fahar-toc hidden>
						<details class="fahar-toc__details" open>
							<summary class="fahar-toc__summary">
								<?php esc_html_e( 'فهرست مطالب', 'fahar-theme-child' ); ?>
								<?php echo $fahar_icon( '<path d="m6 9 6 6 6-6" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
							</summary>
							<ol class="fahar-toc__list" data-fahar-toc-list></ol>
						</details>
					</nav>
				</aside>

				<div class="fahar-article__main">
					<div class="fahar-article__body fahar-prose" data-fahar-article-body>
						<?php
						the_content();

						wp_link_pages(
							array(
								'before' => '<nav class="fahar-article__pages">',
								'after'  => '</nav>',
							)
						);
						?>
					</div>

					<footer class="fahar-article__foot">
						<?php if ( $fahar_tags ) : ?>
							<ul class="fahar-chips fahar-chips--tags">
								<?php foreach ( $fahar_tags as $fahar_tag ) : ?>
									<li><a class="fahar-chip" href="<?php echo esc_url( get_tag_link( $fahar_tag ) ); ?>"><?php echo esc_html( $fahar_tag->name ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>

						<?php $fahar_render_share( 'foot' ); ?>

						<?php if ( $fahar_bio ) : ?>
							<section class="fahar-author-box" aria-label="<?php esc_attr_e( 'نویسنده', 'fahar-theme-child' ); ?>">
								<?php echo get_avatar( $fahar_author_id, 128 ); ?>
								<div>
									<p class="fahar-author-box__name"><?php the_author(); ?></p>
									<p class="fahar-author-box__bio"><?php echo esc_html( $fahar_bio ); ?></p>
								</div>
							</section>
						<?php endif; ?>
					</footer>

					<?php if ( $fahar_adjacent['previous'] || $fahar_adjacent['next'] ) : ?>
						<nav class="fahar-article-nav" aria-label="<?php esc_attr_e( 'مقاله‌های دیگر', 'fahar-theme-child' ); ?>">
							<?php foreach ( array( 'previous', 'next' ) as $fahar_direction ) : ?>
								<?php $fahar_neighbour = $fahar_adjacent[ $fahar_direction ]; ?>
								<?php if ( $fahar_neighbour ) : ?>
									<a class="fahar-article-nav__link fahar-article-nav__link--<?php echo esc_attr( $fahar_direction ); ?>" href="<?php echo esc_url( get_permalink( $fahar_neighbour ) ); ?>" rel="<?php echo esc_attr( 'previous' === $fahar_direction ? 'prev' : 'next' ); ?>">
										<span class="fahar-article-nav__thumb">
											<?php echo get_the_post_thumbnail( $fahar_neighbour, 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
										</span>
										<span class="fahar-article-nav__text">
											<span class="fahar-article-nav__label">
												<?php echo $fahar_icon( '<path d="M5 12h14M13 6l6 6-6 6" />' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
												<?php echo 'previous' === $fahar_direction ? esc_html__( 'مقاله قبلی', 'fahar-theme-child' ) : esc_html__( 'مقاله بعدی', 'fahar-theme-child' ); ?>
											</span>
											<span class="fahar-article-nav__title"><?php echo esc_html( get_the_title( $fahar_neighbour ) ); ?></span>
										</span>
									</a>
								<?php endif; ?>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				</div>

				<aside class="fahar-article__aside fahar-article__aside--end">
					<div class="fahar-article__sticky">
						<?php $fahar_render_share( 'side' ); ?>

						<?php if ( $fahar_latest ) : ?>
							<section class="fahar-latest" aria-labelledby="fahar-latest-title">
								<h2 id="fahar-latest-title" class="fahar-latest__title"><?php esc_html_e( 'تازه‌ترین مقاله‌ها', 'fahar-theme-child' ); ?></h2>
								<ul class="fahar-latest__list">
									<?php foreach ( $fahar_latest as $fahar_latest_id ) : ?>
										<li>
											<a class="fahar-latest__link" href="<?php echo esc_url( get_permalink( $fahar_latest_id ) ); ?>">
												<span class="fahar-latest__thumb">
													<?php echo get_the_post_thumbnail( $fahar_latest_id, 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
												</span>
												<span class="fahar-latest__name"><?php echo esc_html( get_the_title( $fahar_latest_id ) ); ?></span>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</section>
						<?php endif; ?>
					</div>
				</aside>
			</div>
		</article>

		<?php $fahar_related = fahar_theme_get_related_article_ids( $fahar_post_id ); ?>
		<?php if ( $fahar_related ) : ?>
			<section class="fahar-article-related" aria-labelledby="fahar-article-related-title">
				<h2 id="fahar-article-related-title" class="fahar-section-title"><?php esc_html_e( 'مطالب مرتبط', 'fahar-theme-child' ); ?></h2>
				<ul class="fahar-article-related__grid">
					<?php foreach ( $fahar_related as $fahar_related_id ) : ?>
						<li>
							<a class="fahar-article-related__card" href="<?php echo esc_url( get_permalink( $fahar_related_id ) ); ?>">
								<span class="fahar-article-related__media">
									<?php echo get_the_post_thumbnail( $fahar_related_id, 'medium_large', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '(min-width: 64rem) 23rem, 100vw' ) ); ?>
								</span>
								<span class="fahar-article-related__name"><?php echo esc_html( get_the_title( $fahar_related_id ) ); ?></span>
								<span class="fahar-article-related__date"><?php echo esc_html( get_the_date( '', $fahar_related_id ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( comments_open() || get_comments_number() ) : ?>
			<section class="fahar-article-comments">
				<?php comments_template(); ?>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

unset( $fahar_icon, $fahar_post_id, $fahar_categories, $fahar_category, $fahar_tags, $fahar_tag, $fahar_author_id, $fahar_blog_url, $fahar_minutes, $fahar_updated, $fahar_permalink, $fahar_title, $fahar_bio, $fahar_comments, $fahar_adjacent, $fahar_direction, $fahar_neighbour, $fahar_latest, $fahar_latest_id, $fahar_share, $fahar_render_share, $fahar_network, $fahar_related, $fahar_related_id );

get_footer();
