<?php
/**
 * Watch page for a video-only portfolio item.
 *
 * The film plays in the theme's own player (assets/js/watch.js). Everything is
 * rendered here, so with no JavaScript the native controls still play the
 * file, or the provider's frame does when no file could be resolved.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_watch_post = isset( $args['post'] ) ? fahar_theme_normalize_portfolio_post( $args['post'] ) : null;

if ( ! $fahar_watch_post instanceof WP_Post ) {
	return;
}

$fahar_watch_player = fahar_theme_get_watch_player( $fahar_watch_post );

if ( ! $fahar_watch_player ) {
	return;
}

$fahar_watch_title     = get_the_title( $fahar_watch_post );
$fahar_watch_url       = get_permalink( $fahar_watch_post );
$fahar_watch_cover_id  = fahar_theme_get_portfolio_cover_id( $fahar_watch_post );
$fahar_watch_cover     = $fahar_watch_cover_id ? (string) wp_get_attachment_image_url( $fahar_watch_cover_id, 'large' ) : '';
$fahar_watch_poster    = $fahar_watch_player['poster'] ? $fahar_watch_player['poster'] : $fahar_watch_cover;
$fahar_watch_sources   = $fahar_watch_player['sources'];
// Opens on the best file up to 720p; the player then picks by screen size and connection.
$fahar_watch_first     = $fahar_watch_sources ? $fahar_watch_sources[0] : null;

foreach ( $fahar_watch_sources as $fahar_watch_source ) {
	if ( $fahar_watch_source['height'] <= 720 ) {
		$fahar_watch_first = $fahar_watch_source;
	}
}
$fahar_watch_terms     = fahar_theme_get_portfolio_terms( $fahar_watch_post, fahar_theme_get_explore_filter_taxonomy( 'category' ) );
$fahar_watch_contact   = fahar_theme_resolve_public_page( 0, (string) apply_filters( 'fahar_theme_contact_page_slug', 'contact' ) );
$fahar_watch_challenge = fahar_theme_get_case_study_field( $fahar_watch_post, 'challenge' );
$fahar_watch_strategy  = fahar_theme_get_case_study_field( $fahar_watch_post, 'strategy' );
$fahar_watch_excerpt   = has_excerpt( $fahar_watch_post ) ? trim( get_the_excerpt( $fahar_watch_post ) ) : '';
$fahar_watch_related   = fahar_theme_get_watch_related_ids( $fahar_watch_post );
$fahar_watch_icon      = get_site_icon_url( 96 );
$fahar_watch_site      = get_bloginfo( 'name' );
$fahar_watch_data      = wp_json_encode(
	array(
		'id'       => $fahar_watch_post->ID,
		'title'    => $fahar_watch_title,
		'url'      => $fahar_watch_url,
		'sources'  => $fahar_watch_sources,
		'embed'    => $fahar_watch_player['embed'],
		'duration' => $fahar_watch_player['duration'],
		'refresh'  => esc_url_raw( rest_url( 'fahar/v1/watch-sources/' . $fahar_watch_post->ID ) ),
	)
);

require __DIR__ . '/player-icons.php';
?>
<main id="content" class="fahar-main fahar-watch" data-fahar-watch>
	<div class="fahar-watch__topbar">
		<a class="fahar-watch__back fahar-lg" href="<?php echo esc_url( fahar_theme_get_portfolio_url() ); ?>" data-fahar-back aria-label="<?php esc_attr_e( 'بازگشت به نمونه‌کارها', 'fahar-theme-child' ); ?>" title="<?php esc_attr_e( 'بازگشت به نمونه‌کارها', 'fahar-theme-child' ); ?>">
			<?php // Back points toward the start of the line: right in RTL, mirrored in CSS for LTR. ?>
			<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m10 6 6 6-6 6" /></svg>
		</a>
	</div>

	<div class="fahar-watch__layout">
			<div class="fahar-watch__stage">
				<?php // The stage sticks to the top on phones, as the video does in YouTube's mobile page. ?>
<?php get_template_part('template-parts/portfolio/player', null, array('player'=>array_merge($fahar_watch_player,array('poster'=>$fahar_watch_poster)), 'title'=>$fahar_watch_title, 'config'=>json_decode($fahar_watch_data,true))); ?>
			</div>

			<div class="fahar-watch__info">
				<h1 class="fahar-watch__title"><?php echo esc_html( $fahar_watch_title ); ?></h1>

				<div class="fahar-watch__actionrow">
					<div class="fahar-watch__brand">
						<span class="fahar-watch__avatar" aria-hidden="true">
							<?php if ( $fahar_watch_icon ) : ?>
								<img src="<?php echo esc_url( $fahar_watch_icon ); ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
							<?php else : ?>
								<?php echo esc_html( mb_substr( $fahar_watch_site, 0, 1 ) ); ?>
							<?php endif; ?>
						</span>
						<span class="fahar-watch__brand-text">
							<strong><?php echo esc_html( $fahar_watch_site ); ?></strong>
							<span><?php echo esc_html( get_the_date( 'j F Y', $fahar_watch_post ) ); ?></span>
						</span>
					</div>

					<div class="fahar-watch__actions">
						<button class="fahar-watch__action fahar-lg" type="button" data-fahar-share-open aria-label="<?php esc_attr_e( 'اشتراک‌گذاری', 'fahar-theme-child' ); ?>" title="<?php esc_attr_e( 'اشتراک‌گذاری', 'fahar-theme-child' ); ?>">
							<?php echo $fahar_watch_icon_markup( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
						</button>
						<?php if ( $fahar_watch_sources ) : ?>
							<button class="fahar-watch__action fahar-lg" type="button" data-fahar-download-open aria-label="<?php esc_attr_e( 'دانلود', 'fahar-theme-child' ); ?>" title="<?php esc_attr_e( 'دانلود', 'fahar-theme-child' ); ?>">
								<?php echo $fahar_watch_icon_markup( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
							</button>
						<?php endif; ?>
						<?php if ( $fahar_watch_contact ) : ?>
							<a class="fahar-watch__action fahar-watch__action--primary fahar-button fahar-button--primary" href="<?php echo esc_url( get_permalink( $fahar_watch_contact ) ); ?>">
								<?php esc_html_e( 'سفارش پروژه مشابه', 'fahar-theme-child' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( $fahar_watch_excerpt || $fahar_watch_challenge || $fahar_watch_strategy || $fahar_watch_terms ) : ?>
					<div class="fahar-watch__description" data-fahar-description>
						<div class="fahar-watch__description-body" data-fahar-description-body>
							<?php if ( $fahar_watch_terms ) : ?>
								<ul class="fahar-watch__tags">
									<?php foreach ( $fahar_watch_terms as $fahar_watch_term ) : ?>
										<?php $fahar_watch_term_link = get_term_link( $fahar_watch_term ); ?>
										<?php if ( ! is_wp_error( $fahar_watch_term_link ) ) : ?>
											<li><a class="fahar-chip" href="<?php echo esc_url( $fahar_watch_term_link ); ?>"><?php echo esc_html( $fahar_watch_term->name ); ?></a></li>
										<?php endif; ?>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>

							<?php if ( $fahar_watch_excerpt ) : ?>
								<p><?php echo esc_html( $fahar_watch_excerpt ); ?></p>
							<?php endif; ?>

							<?php if ( $fahar_watch_challenge ) : ?>
								<h2><?php esc_html_e( 'چالش', 'fahar-theme-child' ); ?></h2>
								<p><?php echo esc_html( $fahar_watch_challenge ); ?></p>
							<?php endif; ?>

							<?php if ( $fahar_watch_strategy ) : ?>
								<h2><?php esc_html_e( 'استراتژی', 'fahar-theme-child' ); ?></h2>
								<p><?php echo esc_html( $fahar_watch_strategy ); ?></p>
							<?php endif; ?>
						</div>
						<button class="fahar-watch__more" type="button" data-fahar-description-toggle hidden aria-expanded="false" aria-label="<?php esc_attr_e( 'بیشتر', 'fahar-theme-child' ); ?>" title="<?php esc_attr_e( 'بیشتر', 'fahar-theme-child' ); ?>">
							<?php echo $fahar_watch_icon_markup( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
						</button>
					</div>
				<?php endif; ?>
			</div>

		<?php if ( $fahar_watch_related ) : ?>
			<aside class="fahar-watch__secondary" aria-labelledby="fahar-watch-next-title" data-fahar-playlist>
				<div class="fahar-watch__playlist-head">
					<h2 id="fahar-watch-next-title"><?php esc_html_e( 'ویدیوهای مشابه', 'fahar-theme-child' ); ?></h2>
					<?php if ( $fahar_watch_sources ) : ?>
						<span class="fahar-watch__autoplay" title="<?php esc_attr_e( 'پخش خودکار', 'fahar-theme-child' ); ?>">
							<?php echo $fahar_watch_icon_markup( 'autoplay' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
							<button class="fahar-player__switch" type="button" role="switch" aria-checked="true" data-fahar-autoplay aria-label="<?php esc_attr_e( 'پخش خودکار', 'fahar-theme-child' ); ?>">
								<span class="fahar-player__switch-knob"></span>
							</button>
						</span>
					<?php endif; ?>
				</div>

				<ul class="fahar-watch__list" data-fahar-list>
					<?php foreach ( $fahar_watch_related as $fahar_watch_related_id ) : ?>
						<?php
						get_template_part(
							'template-parts/portfolio/watch-item',
							null,
							array( 'post' => $fahar_watch_related_id )
						);
						?>
					<?php endforeach; ?>
				</ul>
			</aside>
		<?php endif; ?>
	</div>

	<dialog class="fahar-watch__dialog fahar-lg fahar-lg--thick" data-fahar-share-dialog aria-labelledby="fahar-watch-share-title">
		<div class="fahar-watch__dialog-head">
			<h2 id="fahar-watch-share-title"><?php esc_html_e( 'اشتراک‌گذاری', 'fahar-theme-child' ); ?></h2>
			<button class="fahar-watch__dialog-close" type="button" data-fahar-dialog-close aria-label="<?php esc_attr_e( 'بستن', 'fahar-theme-child' ); ?>">
				<?php echo $fahar_watch_icon_markup( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
			</button>
		</div>

		<ul class="fahar-watch__targets">
			<?php
			$fahar_watch_targets = array(
				'telegram' => array( __( 'تلگرام', 'fahar-theme-child' ), 'https://t.me/share/url?url={url}&text={text}' ),
				'whatsapp' => array( __( 'واتس‌اپ', 'fahar-theme-child' ), 'https://wa.me/?text={text}%20{url}' ),
				'x'        => array( __( 'ایکس', 'fahar-theme-child' ), 'https://twitter.com/intent/tweet?url={url}&text={text}' ),
				'email'    => array( __( 'ایمیل', 'fahar-theme-child' ), 'mailto:?subject={text}&body={url}' ),
			);

			foreach ( $fahar_watch_targets as $fahar_watch_target_key => $fahar_watch_target ) :
				?>
				<li>
					<a
						class="fahar-watch__target"
						href="#"
						data-fahar-share-target="<?php echo esc_attr( $fahar_watch_target_key ); ?>"
						data-template="<?php echo esc_attr( $fahar_watch_target[1] ); ?>"
						target="_blank"
						rel="noopener noreferrer"
						data-fahar-reload
						aria-label="<?php echo esc_attr( $fahar_watch_target[0] ); ?>"
						title="<?php echo esc_attr( $fahar_watch_target[0] ); ?>"
					>
						<span class="fahar-watch__target-mark" aria-hidden="true"><?php echo $fahar_watch_icon_markup( $fahar_watch_target_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="fahar-watch__copy">
			<input type="text" readonly value="<?php echo esc_url( $fahar_watch_url ); ?>" data-fahar-share-input dir="ltr" aria-label="<?php esc_attr_e( 'پیوند ویدیو', 'fahar-theme-child' ); ?>">
			<button class="fahar-watch__copy-button" type="button" data-fahar-copy aria-label="<?php esc_attr_e( 'کپی پیوند', 'fahar-theme-child' ); ?>" title="<?php esc_attr_e( 'کپی پیوند', 'fahar-theme-child' ); ?>">
				<?php echo $fahar_watch_icon_markup( 'copy', 'fahar-icon--copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
				<?php echo $fahar_watch_icon_markup( 'check', 'fahar-icon--done' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
			</button>
		</div>

		<label class="fahar-watch__startat" data-fahar-startat hidden>
			<input type="checkbox" data-fahar-startat-input>
			<span><?php esc_html_e( 'شروع از', 'fahar-theme-child' ); ?> <bdi data-fahar-startat-time dir="ltr">۰:۰۰</bdi></span>
		</label>
	</dialog>

	<dialog class="fahar-watch__dialog fahar-lg fahar-lg--thick" data-fahar-download-dialog aria-labelledby="fahar-watch-download-title">
		<div class="fahar-watch__dialog-head">
			<h2 id="fahar-watch-download-title"><?php esc_html_e( 'دانلود ویدیو', 'fahar-theme-child' ); ?></h2>
			<button class="fahar-watch__dialog-close" type="button" data-fahar-dialog-close aria-label="<?php esc_attr_e( 'بستن', 'fahar-theme-child' ); ?>">
				<?php echo $fahar_watch_icon_markup( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
			</button>
		</div>
		<ul class="fahar-watch__qualities" data-fahar-download-list></ul>
		<p class="fahar-watch__progress" data-fahar-download-status hidden role="status"></p>
	</dialog>
</main>
<?php
unset(
	$fahar_watch_post,
	$fahar_watch_player,
	$fahar_watch_title,
	$fahar_watch_url,
	$fahar_watch_cover_id,
	$fahar_watch_cover,
	$fahar_watch_poster,
	$fahar_watch_sources,
	$fahar_watch_first,
	$fahar_watch_source,
	$fahar_watch_terms,
	$fahar_watch_term,
	$fahar_watch_term_link,
	$fahar_watch_contact,
	$fahar_watch_challenge,
	$fahar_watch_strategy,
	$fahar_watch_excerpt,
	$fahar_watch_related,
	$fahar_watch_related_id,
	$fahar_watch_icon,
	$fahar_watch_site,
	$fahar_watch_data,
	$fahar_watch_svg,
	$fahar_watch_icon_markup,
	$fahar_watch_button,
	$fahar_watch_targets,
	$fahar_watch_target,
	$fahar_watch_target_key
);
