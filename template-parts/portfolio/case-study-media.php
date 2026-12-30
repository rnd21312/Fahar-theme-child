<?php
/**
 * Case study media slider.
 *
 * Slides are rendered server-side from resolved media so the gallery exists
 * without JavaScript; scroll-snap plus anchor-linked dots keep it usable when
 * the script never runs. Accepts `media` (see fahar_theme_get_portfolio_media)
 * and `post` through args.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_media      = isset( $args['media'] ) && is_array( $args['media'] ) ? $args['media'] : array();
$fahar_media_post = isset( $args['post'] ) ? fahar_theme_normalize_portfolio_post( $args['post'] ) : null;

if ( ! $fahar_media ) {
	return;
}

$fahar_media_total    = count( $fahar_media );
$fahar_media_multiple = $fahar_media_total > 1;
$fahar_media_base     = 'fahar-cs-slide-' . ( $fahar_media_post instanceof WP_Post ? $fahar_media_post->ID : 0 );
$fahar_media_poster   = $fahar_media_post instanceof WP_Post ? fahar_theme_get_portfolio_cover_id( $fahar_media_post ) : 0;
?>
<section
	class="fahar-cs-media<?php echo $fahar_media_multiple ? ' has-multiple' : ''; ?>"
	data-fahar-media
	aria-roledescription="carousel"
	aria-label="<?php esc_attr_e( 'تصاویر پروژه', 'fahar-theme-child' ); ?>"
>
	<div class="fahar-cs-media__viewport" data-fahar-media-viewport>
		<?php foreach ( $fahar_media as $fahar_media_index => $fahar_media_item ) : ?>
			<?php
			$fahar_media_number = $fahar_media_index + 1;
			$fahar_media_id     = $fahar_media_base . '-' . $fahar_media_number;
			$fahar_media_label  = sprintf(
				/* translators: 1: current slide number, 2: total slide count. */
				__( 'رسانه %1$s از %2$s', 'fahar-theme-child' ),
				fahar_theme_localize_digits( $fahar_media_number ),
				fahar_theme_localize_digits( $fahar_media_total )
			);
			?>
			<figure
				class="fahar-cs-media__slide"
				id="<?php echo esc_attr( $fahar_media_id ); ?>"
				data-fahar-media-slide
				<?php // Names what this slide already shows, so case-study.js can drop the copy in the body. ?>
				<?php if ( 'image' === $fahar_media_item['type'] ) : ?>
					data-fahar-media-id="<?php echo esc_attr( (string) $fahar_media_item['id'] ); ?>"
				<?php elseif ( 'file' === $fahar_media_item['provider'] ) : ?>
					data-fahar-media-src="<?php echo esc_url( $fahar_media_item['url'] ); ?>"
				<?php endif; ?>
				role="group"
				aria-roledescription="slide"
				aria-label="<?php echo esc_attr( $fahar_media_label ); ?>"
			>
				<?php if ( 'video' === $fahar_media_item['type'] && 'file' === $fahar_media_item['provider'] ) : ?>
					<?php // A self-hosted film has no provider frame to defer to, so the browser plays it directly. ?>
					<video
						class="fahar-cs-media__file"
						controls
						playsinline
						preload="none"
						<?php if ( $fahar_media_poster ) : ?>
							poster="<?php echo esc_url( (string) wp_get_attachment_image_url( $fahar_media_poster, 'large' ) ); ?>"
						<?php endif; ?>
						src="<?php echo esc_url( $fahar_media_item['url'] ); ?>"
					></video>
				<?php elseif ( 'video' === $fahar_media_item['type'] ) : ?>
					<?php
					$fahar_media_embed = ! empty( $fahar_media_item['embed'] )
						? $fahar_media_item['embed']
						: fahar_theme_get_portfolio_video_embed_url( $fahar_media_item['url'], $fahar_media_item['provider'] );
					?>
					<div
						class="fahar-cs-media__video"
						data-fahar-media-video
						<?php if ( $fahar_media_embed ) : ?>
							data-fahar-video-embed="<?php echo esc_url( $fahar_media_embed ); ?>"
						<?php endif; ?>
					>
						<?php if ( $fahar_media_poster ) : ?>
							<?php
							echo wp_get_attachment_image(
								$fahar_media_poster,
								'large',
								false,
								array(
									'class'    => 'fahar-cs-media__poster',
									'alt'      => '',
									'loading'  => 'eager',
									'decoding' => 'async',
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup from a verified attachment ID.
							?>
						<?php endif; ?>
						<a
							class="fahar-cs-media__play fahar-lg"
							href="<?php echo esc_url( $fahar_media_item['url'] ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							data-fahar-media-play
						>
							<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M8 5.5v13l11-6.5z" /></svg>
							<span class="fahar-screen-reader-text"><?php esc_html_e( 'پخش ویدیو', 'fahar-theme-child' ); ?></span>
						</a>
					</div>
				<?php else : ?>
					<?php
					echo wp_get_attachment_image(
						$fahar_media_item['id'],
						'full',
						false,
						array(
							'alt'      => '',
							'sizes'    => '(max-width: 1023px) 100vw, 50vw',
							'loading'       => 1 === $fahar_media_number ? 'eager' : 'lazy',
							'fetchpriority' => 1 === $fahar_media_number ? 'high' : 'auto',
							'decoding' => 'async',
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup from a verified attachment ID.
					?>
				<?php endif; ?>
			</figure>
		<?php endforeach; ?>
	</div>

	<?php if ( $fahar_media_multiple ) : ?>
		<button
			class="fahar-cs-media__nav fahar-cs-media__nav--prev fahar-lg"
			type="button"
			data-fahar-media-prev
			aria-label="<?php esc_attr_e( 'رسانه قبلی', 'fahar-theme-child' ); ?>"
		>
			<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m10 6 6 6-6 6" /></svg>
		</button>
		<button
			class="fahar-cs-media__nav fahar-cs-media__nav--next fahar-lg"
			type="button"
			data-fahar-media-next
			aria-label="<?php esc_attr_e( 'رسانه بعدی', 'fahar-theme-child' ); ?>"
		>
			<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m14 6-6 6 6 6" /></svg>
		</button>

		<p class="fahar-cs-media__counter fahar-lg" data-fahar-media-counter aria-hidden="true">
			<span data-fahar-media-current><?php echo esc_html( fahar_theme_localize_digits( 1 ) ); ?></span>
			<span><?php echo esc_html_x( 'از', 'slide counter: 1 of 12', 'fahar-theme-child' ); ?></span>
			<span><?php echo esc_html( fahar_theme_localize_digits( $fahar_media_total ) ); ?></span>
		</p>

		<div class="fahar-cs-media__dots" data-fahar-media-dots>
			<?php for ( $fahar_media_dot = 1; $fahar_media_dot <= $fahar_media_total; $fahar_media_dot++ ) : ?>
				<a
					class="fahar-cs-media__dot<?php echo 1 === $fahar_media_dot ? ' is-active' : ''; ?>"
					href="#<?php echo esc_attr( $fahar_media_base . '-' . $fahar_media_dot ); ?>"
					data-fahar-media-dot
				>
					<span class="fahar-screen-reader-text">
						<?php
						printf(
							/* translators: %s: slide number. */
							esc_html__( 'رفتن به رسانه %s', 'fahar-theme-child' ),
							esc_html( fahar_theme_localize_digits( $fahar_media_dot ) )
						);
						?>
					</span>
				</a>
			<?php endfor; ?>
		</div>
	<?php endif; ?>
</section>
<?php
unset(
	$fahar_media,
	$fahar_media_post,
	$fahar_media_total,
	$fahar_media_multiple,
	$fahar_media_base,
	$fahar_media_poster,
	$fahar_media_index,
	$fahar_media_item,
	$fahar_media_number,
	$fahar_media_id,
	$fahar_media_label,
	$fahar_media_embed,
	$fahar_media_dot
);
