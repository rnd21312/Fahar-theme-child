<?php
/**
 * One film in the watch page's "similar videos" list.
 *
 * Accepts `post` as a portfolio post ID or object. Wide screens show it as a
 * thumbnail beside its text (YouTube's side list); phones stack the thumbnail
 * over the text, full width.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_item_post = isset( $args['post'] ) ? fahar_theme_normalize_portfolio_post( $args['post'] ) : null;

if ( ! $fahar_item_post instanceof WP_Post || 'publish' !== $fahar_item_post->post_status ) {
	return;
}

$fahar_item_title = trim( get_the_title( $fahar_item_post ) );
$fahar_item_cover = fahar_theme_get_portfolio_cover_id( $fahar_item_post );
$fahar_item_time  = absint( get_post_meta( $fahar_item_post->ID, '_fahar_watch_duration', true ) );
$fahar_item_terms = fahar_theme_get_portfolio_terms( $fahar_item_post, fahar_theme_get_explore_filter_taxonomy( 'category' ) );
?>
<li class="fahar-watch-item" data-fahar-watch-item data-fahar-item-id="<?php echo esc_attr( $fahar_item_post->ID ); ?>">
	<a
		class="fahar-watch-item__link"
		href="<?php echo esc_url( get_permalink( $fahar_item_post ) ); ?>"
		data-fahar-item-title="<?php echo esc_attr( $fahar_item_title ); ?>"
	>
		<span class="fahar-watch-item__thumb">
			<?php if ( $fahar_item_cover ) : ?>
				<?php
				echo wp_get_attachment_image(
					$fahar_item_cover,
					'medium_large',
					false,
					array(
						'alt'      => '',
						'loading'  => 'lazy',
						'decoding' => 'async',
						'sizes'    => '(min-width: 62rem) 10rem, 100vw',
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup from a verified attachment ID.
				?>
			<?php endif; ?>
			<?php if ( $fahar_item_time ) : ?>
				<span class="fahar-watch-item__time" dir="ltr"><?php echo esc_html( fahar_theme_format_duration( $fahar_item_time ) ); ?></span>
			<?php endif; ?>
		</span>
		<span class="fahar-watch-item__text">
			<span class="fahar-watch-item__title"><?php echo esc_html( '' !== $fahar_item_title ? $fahar_item_title : __( 'نمونه‌کار بدون عنوان', 'fahar-theme-child' ) ); ?></span>
			<span class="fahar-watch-item__meta">
				<?php echo esc_html( $fahar_item_terms ? $fahar_item_terms[0]->name : get_bloginfo( 'name' ) ); ?>
			</span>
		</span>
	</a>
</li>
<?php
unset( $fahar_item_post, $fahar_item_title, $fahar_item_cover, $fahar_item_time, $fahar_item_terms );
