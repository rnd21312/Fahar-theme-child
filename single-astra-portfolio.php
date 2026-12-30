<?php
/**
 * Single portfolio case study.
 *
 * Media is resolved server-side by fahar_theme_get_portfolio_media() from
 * stored fields, so the slider renders without JavaScript and no longer
 * depends on what a project happens to have inside its Elementor content.
 *
 * The post content is still rendered, unsanitized and without an emptiness
 * test that strips tags: many projects are media-only (a bare Aparat
 * <script>), and stripping would silently discard them. case-study.js lifts
 * any player that appears there into the slider.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	// A project that is only one video opens as a watch page, not a case study.
	if ( fahar_theme_get_portfolio_watch_video( get_post() ) ) {
		get_template_part( 'template-parts/portfolio/watch', null, array( 'post' => get_post() ) );
		continue;
	}

	$fahar_cs_post      = get_post();
	$fahar_cs_title     = get_the_title( $fahar_cs_post );
	$fahar_cs_media     = fahar_theme_get_portfolio_media( $fahar_cs_post );
	$fahar_cs_challenge = fahar_theme_get_case_study_field( $fahar_cs_post, 'challenge' );
	$fahar_cs_strategy  = fahar_theme_get_case_study_field( $fahar_cs_post, 'strategy' );
	$fahar_cs_website   = fahar_theme_get_portfolio_external_url( $fahar_cs_post );
	$fahar_cs_categories = fahar_theme_get_portfolio_terms( $fahar_cs_post, fahar_theme_get_explore_filter_taxonomy( 'category' ) );
	$fahar_cs_contact    = fahar_theme_resolve_public_page( 0, (string) apply_filters( 'fahar_theme_contact_page_slug', 'contact' ) );
	?>
	<main id="content" class="fahar-main fahar-case-study" data-fahar-case-study>
		<div class="fahar-cs-topbar">
			<a class="fahar-cs-topbar__back fahar-lg" href="<?php echo esc_url( fahar_theme_get_portfolio_url() ); ?>" data-fahar-back>
				<?php // Back points toward the start of the line: right in RTL, mirrored in CSS for LTR. ?>
				<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m10 6 6 6-6 6" /></svg>
				<span class="fahar-cs-topbar__label"><?php esc_html_e( 'نمونه‌کارها', 'fahar-theme-child' ); ?></span>
			</a>

			<button
				class="fahar-cs-topbar__share fahar-lg"
				type="button"
				data-fahar-share
				data-share-title="<?php echo esc_attr( $fahar_cs_title ); ?>"
				data-share-url="<?php echo esc_url( get_permalink( $fahar_cs_post ) ); ?>"
				data-copied-label="<?php esc_attr_e( 'لینک کپی شد', 'fahar-theme-child' ); ?>"
			>
				<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M12 16V4m0 0L8 8m4-4 4 4M5 15v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" /></svg>
				<span class="fahar-cs-topbar__label" data-fahar-share-label><?php esc_html_e( 'هم‌رسانی', 'fahar-theme-child' ); ?></span>
			</button>
		</div>

		<article class="fahar-cs-closeup">
			<div class="fahar-cs-closeup__media">
				<?php
				get_template_part(
					'template-parts/portfolio/case-study-media',
					null,
					array(
						'media' => $fahar_cs_media,
						'post'  => $fahar_cs_post,
					)
				);
				?>
			</div>

			<div class="fahar-cs-closeup__body">
				<h1 class="fahar-cs-title"><?php echo esc_html( $fahar_cs_title ); ?></h1>

				<?php if ( $fahar_cs_categories ) : ?>
					<ul class="fahar-cs-tags">
						<?php foreach ( $fahar_cs_categories as $fahar_cs_category ) : ?>
							<?php
							$fahar_cs_category_link = get_term_link( $fahar_cs_category );

							if ( is_wp_error( $fahar_cs_category_link ) ) {
								continue;
							}
							?>
							<li>
								<a class="fahar-cs-tag fahar-chip" href="<?php echo esc_url( $fahar_cs_category_link ); ?>">
									<?php echo esc_html( $fahar_cs_category->name ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ( $fahar_cs_contact || $fahar_cs_website ) : ?>
					<p class="fahar-cs-actions">
						<?php if ( $fahar_cs_contact ) : ?>
							<a class="fahar-button fahar-button--primary" href="<?php echo esc_url( get_permalink( $fahar_cs_contact ) ); ?>">
								<?php esc_html_e( 'سفارش پروژه مشابه', 'fahar-theme-child' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( $fahar_cs_website ) : ?>
							<a class="fahar-button fahar-lg" href="<?php echo esc_url( $fahar_cs_website ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'مشاهده وبسایت', 'fahar-theme-child' ); ?>
							</a>
						<?php endif; ?>
					</p>
				<?php endif; ?>

				<?php get_template_part( 'template-parts/portfolio/case-study-info', null, array( 'post' => $fahar_cs_post ) ); ?>

				<?php
				get_template_part(
					'template-parts/portfolio/case-study-section',
					null,
					array(
						'heading' => __( 'چالش', 'fahar-theme-child' ),
						'body'    => $fahar_cs_challenge,
					)
				);
				get_template_part(
					'template-parts/portfolio/case-study-section',
					null,
					array(
						'heading' => __( 'استراتژی', 'fahar-theme-child' ),
						'body'    => $fahar_cs_strategy,
					)
				);
				?>

				<div class="fahar-case-study-content" data-fahar-content>
					<?php the_content(); ?>
				</div>

			</div>
		</article>

		<?php get_template_part( 'template-parts/portfolio/related-projects', null, array( 'post' => $fahar_cs_post ) ); ?>
	</main>
	<?php
	unset(
		$fahar_cs_post,
		$fahar_cs_title,
		$fahar_cs_media,
		$fahar_cs_challenge,
		$fahar_cs_strategy,
		$fahar_cs_website,
		$fahar_cs_categories,
		$fahar_cs_contact,
		$fahar_cs_category,
		$fahar_cs_category_link
	);
endwhile;

get_footer();
