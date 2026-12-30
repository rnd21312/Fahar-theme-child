<?php
/**
 * Single-line category carousel.
 *
 * A horizontally scrolling strip of picture tiles heading both feeds.
 *
 * With `base_url` and `query_key` the tiles filter the feed in place through a
 * query argument, and an "all" tile is added to clear the filter. Without them
 * each tile links to its own term archive.
 *
 * Accepts `terms` (WP_Term[]), `label`, `image_callback`, `base_url`,
 * `query_key` and `active_slug`.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_carousel_terms  = isset( $args['terms'] ) && is_array( $args['terms'] ) ? $args['terms'] : array();
$fahar_carousel_label  = isset( $args['label'] ) ? (string) $args['label'] : __( 'دسته‌بندی‌ها', 'fahar-theme-child' );
$fahar_carousel_image  = isset( $args['image_callback'] ) && is_callable( $args['image_callback'] ) ? $args['image_callback'] : null;
$fahar_carousel_base   = isset( $args['base_url'] ) ? (string) $args['base_url'] : '';
$fahar_carousel_key    = isset( $args['query_key'] ) ? sanitize_key( (string) $args['query_key'] ) : '';
$fahar_carousel_active = isset( $args['active_slug'] ) ? sanitize_title( (string) $args['active_slug'] ) : '';
$fahar_carousel_filters = '' !== $fahar_carousel_base && '' !== $fahar_carousel_key;

if ( ! $fahar_carousel_terms ) {
	return;
}
?>
<nav class="fahar-category-carousel" aria-label="<?php echo esc_attr( $fahar_carousel_label ); ?>" data-fahar-carousel>
	<div class="fahar-category-carousel__island">
		<button
			class="fahar-icon-button fahar-lg fahar-category-carousel__arrow fahar-category-carousel__arrow--prev"
			type="button"
			data-fahar-carousel-prev
			aria-label="<?php esc_attr_e( 'دسته‌بندی‌های قبلی', 'fahar-theme-child' ); ?>"
			hidden
		>
			<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m10 6 6 6-6 6" /></svg>
		</button>

		<ul class="fahar-category-carousel__track" data-fahar-carousel-track>
			<?php if ( $fahar_carousel_filters ) : ?>
			<li class="fahar-category-carousel__item">
				<a
					class="fahar-chip<?php echo '' === $fahar_carousel_active ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $fahar_carousel_base ); ?>"
					<?php if ( '' === $fahar_carousel_active ) : ?>aria-current="true"<?php endif; ?>
				>
					<span class="fahar-chip__label"><?php esc_html_e( 'همه', 'fahar-theme-child' ); ?></span>
				</a>
			</li>
		<?php endif; ?>

			<?php foreach ( $fahar_carousel_terms as $fahar_carousel_term ) : ?>
			<?php
			if ( ! $fahar_carousel_term instanceof WP_Term ) {
				continue;
			}

			if ( $fahar_carousel_filters ) {
				$fahar_carousel_link = add_query_arg( $fahar_carousel_key, $fahar_carousel_term->slug, $fahar_carousel_base );
			} else {
				$fahar_carousel_link = get_term_link( $fahar_carousel_term );

				if ( is_wp_error( $fahar_carousel_link ) ) {
					continue;
				}
			}

			$fahar_carousel_image_id = $fahar_carousel_image ? absint( call_user_func( $fahar_carousel_image, $fahar_carousel_term ) ) : 0;
			$fahar_carousel_current  = '' !== $fahar_carousel_active && $fahar_carousel_active === $fahar_carousel_term->slug;
			?>
			<li class="fahar-category-carousel__item">
				<a
					class="fahar-chip<?php echo $fahar_carousel_current ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $fahar_carousel_link ); ?>"
					<?php if ( $fahar_carousel_current ) : ?>aria-current="true"<?php endif; ?>
				>
					<?php if ( $fahar_carousel_image_id ) : ?>
						<span class="fahar-chip__media" aria-hidden="true">
							<?php
							echo wp_get_attachment_image(
								$fahar_carousel_image_id,
								'thumbnail',
								false,
								array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '32px' )
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup from a verified attachment ID.
							?>
						</span>
					<?php endif; ?>
					<span class="fahar-chip__label"><?php echo esc_html( $fahar_carousel_term->name ); ?></span>
				</a>
			</li>
			<?php endforeach; ?>
		</ul>

		<button
			class="fahar-icon-button fahar-lg fahar-category-carousel__arrow fahar-category-carousel__arrow--next"
			type="button"
			data-fahar-carousel-next
			aria-label="<?php esc_attr_e( 'دسته‌بندی‌های بعدی', 'fahar-theme-child' ); ?>"
			hidden
		>
			<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m14 6-6 6 6 6" /></svg>
		</button>
	</div>
</nav>
<?php
unset(
	$fahar_carousel_terms,
	$fahar_carousel_label,
	$fahar_carousel_image,
	$fahar_carousel_base,
	$fahar_carousel_key,
	$fahar_carousel_active,
	$fahar_carousel_filters,
	$fahar_carousel_term,
	$fahar_carousel_link,
	$fahar_carousel_image_id,
	$fahar_carousel_current
);
