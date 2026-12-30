<?php
/**
 * Immersive homepage hero: FROM IDEA TO IMPACT.
 *
 * One shortcode, one stylesheet, one script. The four scenes take their
 * imagery from real portfolio projects, so the hero follows the archive
 * instead of duplicating it.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load the hero assets.
 *
 * @return void
 */
function fahar_theme_hero_enqueue() {
	$style  = 'assets/css/hero.css';
	$script = 'assets/js/hero.js';

	wp_enqueue_style(
		'fahar-theme-hero',
		fahar_theme_asset_uri( $style ),
		array( 'fahar-theme-base' ),
		fahar_theme_asset_version( $style )
	);
	wp_enqueue_script(
		'fahar-theme-hero',
		fahar_theme_asset_uri( $script ),
		array(),
		fahar_theme_asset_version( $script ),
		true
	);
}

/**
 * Front page only: the hero is the page's opening statement.
 *
 * @return void
 */
function fahar_theme_hero_assets() {
	if ( is_front_page() ) {
		fahar_theme_hero_enqueue();
	}
}
add_action( 'wp_enqueue_scripts', 'fahar_theme_hero_assets', 30 );

/**
 * Curated projects behind each scene: one lead project and three plates.
 *
 * @return array<string, int[]>
 */
function fahar_theme_hero_projects() {
	return array(
		'graphic'   => array( 79518, 79327, 72160, 28059 ),
		'branding'  => array( 90478, 90402, 85297, 79847 ),
		'packaging' => array( 90480, 85278, 79817, 79776 ),
		'launch'    => array( 80309, 80270, 73176, 80261 ),
	);
}

/**
 * The four scenes, in narrative order.
 *
 * @return array<int, array<string, string>>
 */
function fahar_theme_hero_scenes() {
	return array(
		array(
			'key'    => 'graphic',
			'number' => '۰۱',
			'title'  => 'طراحی گرافیک',
			'en'     => 'GRAPHIC DESIGN',
			'line'   => 'پوستر، تایپوگرافی و سیستم‌های بصری؛ جایی که ایده شکل می‌گیرد.',
		),
		array(
			'key'    => 'branding',
			'number' => '۰۲',
			'title'  => 'برندینگ و هویت بصری',
			'en'     => 'BRAND IDENTITY',
			'line'   => 'از نشانه تا نظام برند؛ هویتی که در هر تماس تکرار می‌شود.',
		),
		array(
			'key'    => 'packaging',
			'number' => '۰۳',
			'title'  => 'طراحی بسته‌بندی',
			'en'     => 'PACKAGING DESIGN',
			'line'   => 'از دایلاین تا قفسه؛ بسته‌بندی‌ای که محصول را به انتخاب تبدیل می‌کند.',
		),
		array(
			'key'    => 'launch',
			'number' => '۰۴',
			'title'  => 'لانچ محصول',
			'en'     => 'PRODUCT LAUNCH',
			'line'   => 'تیزر، کمپین و تصویر محصول؛ لحظه‌ای که برند به بازار می‌رسد.',
		),
	);
}

/**
 * Pick the first available image size from a preference list.
 *
 * Not every upload carries every intermediate size, and asking WordPress for
 * a missing one silently returns the original file.
 *
 * @param int      $thumb_id  Attachment ID.
 * @param string[] $preferred Size names, best first.
 * @return string
 */
function fahar_theme_hero_image_size( $thumb_id, array $preferred ) {
	$meta  = wp_get_attachment_metadata( $thumb_id );
	$sizes = is_array( $meta ) && isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array();

	foreach ( $preferred as $name ) {
		if ( 'full' === $name || isset( $sizes[ $name ] ) ) {
			return $name;
		}
	}

	return 'full';
}

/**
 * Resolve one portfolio project into the pieces the hero needs.
 *
 * @param int    $project_id Portfolio post ID.
 * @param string $size       Attachment size for the lead image.
 * @param array  $attr       Extra attributes for the lead image.
 * @return array<string, string>|null
 */
function fahar_theme_hero_project( $project_id, $size, array $attr = array() ) {
	$post = get_post( (int) $project_id );

	if ( ! $post instanceof WP_Post || 'astra-portfolio' !== $post->post_type ) {
		return null;
	}

	$thumb_id = (int) get_post_thumbnail_id( $post->ID );
	$alt      = $thumb_id ? (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : '';
	$alt      = $alt ? $alt : get_the_title( $post );

	return array(
		'id'       => (string) $post->ID,
		'title'    => get_the_title( $post ),
		'url'      => (string) get_permalink( $post ),
		'alt'      => $alt,
		'thumb_id' => (string) $thumb_id,
		'image'    => $thumb_id ? wp_get_attachment_image( $thumb_id, $size, false, array_merge( $attr, array( 'alt' => $alt ) ) ) : '',
	);
}

/**
 * Build a compact plate image.
 *
 * The plates are small, so they use the 150px thumbnail plus any intermediate
 * under 360px. The default srcset would offer the full-size upload, which a
 * retina browser would happily download for a 155px card.
 *
 * @param int    $thumb_id Attachment ID.
 * @param string $alt      Alternative text.
 * @return string
 */
function fahar_theme_hero_plate_markup( $thumb_id, $alt ) {
	$thumb_id = (int) $thumb_id;
	$base     = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'thumbnail' ) : null;

	if ( ! $base ) {
		return '';
	}

	$sources = array( $base[0] . ' ' . (int) $base[1] . 'w' );
	$meta    = wp_get_attachment_metadata( $thumb_id );
	$sizes   = is_array( $meta ) && isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array();

	foreach ( array( 'medium', 'woocommerce_thumbnail' ) as $name ) {
		if ( ! isset( $sizes[ $name ] ) ) {
			continue;
		}

		$candidate = wp_get_attachment_image_src( $thumb_id, $name );

		if ( $candidate && (int) $candidate[1] <= 360 ) {
			$sources[] = $candidate[0] . ' ' . (int) $candidate[1] . 'w';
		}
	}

	return sprintf(
		'<img src="%1$s" srcset="%2$s" sizes="(max-width: 40rem) 93px, 155px" width="%3$d" height="%4$d" alt="%5$s" class="fh-scene__plate-img" loading="lazy" decoding="async">',
		esc_url( $base[0] ),
		esc_attr( implode( ', ', array_unique( $sources ) ) ),
		(int) $base[1],
		(int) $base[2],
		esc_attr( $alt )
	);
}

/**
 * Render the hero.
 *
 * @param array<string, string> $atts Shortcode attributes.
 * @return string
 */
function fahar_theme_hero_render( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'eyebrow'         => 'FROM IDEA TO IMPACT',
			'eyebrow_fa'      => 'استودیو توسعه برند فهار',
			'title_1'         => 'از ایده',
			'title_2'         => 'تا اثرگذاری',
			'lead'            => 'از طراحی گرافیک و خلق هویت برند تا طراحی بسته‌بندی و لانچ محصول؛ همراه شما در مسیر تبدیل ایده به تجربه‌ای متمایز در بازار.',
			'primary_label'   => 'مشاهده نمونه‌کارها',
			'primary_url'     => home_url( '/portfolios/' ),
			'secondary_label' => 'شروع یک همکاری',
			'secondary_url'   => home_url( '/contact/' ),
		),
		$atts,
		'fahar_hero'
	);

	if ( ! wp_style_is( 'fahar-theme-hero', 'enqueued' ) ) {
		fahar_theme_hero_enqueue();
	}

	$scenes   = fahar_theme_hero_scenes();
	$projects = fahar_theme_hero_projects();
	$stats    = array(
		array( '۲۰+', 'سال تجربه' ),
		array( '۸۵۰+', 'پروژه' ),
		array( '۲۸۰+', 'برند' ),
		array( '۶۰۰+', 'بسته‌بندی' ),
	);

	ob_start();
	?>
<section class="fh-hero" data-fh-hero aria-labelledby="fh-hero-title">
	<div class="fh-hero__inner">
		<div class="fh-hero__copy">
			<p class="fh-hero__eyebrow" data-fh-rise style="--fh-delay:.05s">
				<span class="fh-hero__eyebrow-en"><?php echo esc_html( $atts['eyebrow'] ); ?></span>
				<span class="fh-hero__eyebrow-rule" aria-hidden="true"></span>
				<span class="fh-hero__eyebrow-fa"><?php echo esc_html( $atts['eyebrow_fa'] ); ?></span>
			</p>

			<h1 class="fh-hero__title" id="fh-hero-title" data-fh-rise style="--fh-delay:.15s">
				<span class="fh-hero__title-line"><?php echo esc_html( $atts['title_1'] ); ?></span>
				<span class="fh-hero__title-line fh-hero__title-line--accent"><?php echo esc_html( $atts['title_2'] ); ?></span>
			</h1>

			<p class="fh-hero__lead" data-fh-rise style="--fh-delay:.25s"><?php echo esc_html( $atts['lead'] ); ?></p>

			<div class="fh-hero__actions" data-fh-rise style="--fh-delay:.35s">
				<a class="fh-hero__btn fh-hero__btn--primary" href="<?php echo esc_url( $atts['primary_url'] ); ?>">
					<?php echo esc_html( $atts['primary_label'] ); ?>
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</a>
				<a class="fh-hero__btn fh-hero__btn--ghost" href="<?php echo esc_url( $atts['secondary_url'] ); ?>"><?php echo esc_html( $atts['secondary_label'] ); ?></a>
			</div>

			<ul class="fh-hero__stats" data-fh-rise style="--fh-delay:.45s">
				<?php foreach ( $stats as $stat ) : ?>
					<li class="fh-hero__stat">
						<span class="fh-hero__stat-value"><?php echo esc_html( $stat[0] ); ?></span>
						<span class="fh-hero__stat-label"><?php echo esc_html( $stat[1] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="fh-hero__stage" data-fh-stage>
			<div class="fh-hero__scenes">
				<?php
				foreach ( $scenes as $i => $scene ) :
					$ids   = isset( $projects[ $scene['key'] ] ) ? $projects[ $scene['key'] ] : array();
					$lead  = isset( $ids[0] ) ? fahar_theme_hero_project(
						$ids[0],
						fahar_theme_hero_image_size( $ids[0] ? (int) get_post_thumbnail_id( $ids[0] ) : 0, array( 'large', '1536x1536', 'medium_large', 'full' ) ),
						array(
							'class'         => 'fh-scene__img',
							'sizes'         => '(max-width: 48rem) 92vw, 40vw',
							'loading'       => 0 === $i ? 'eager' : 'lazy',
							'decoding'      => 'async',
							'fetchpriority' => 0 === $i ? 'high' : 'auto',
						)
					) : null;
					$plates = array();

					foreach ( array_slice( $ids, 1, 3 ) as $plate_id ) {
						$plate = fahar_theme_hero_project(
							$plate_id,
							fahar_theme_hero_image_size( (int) get_post_thumbnail_id( $plate_id ), array( 'medium', 'thumbnail', 'medium_large', 'full' ) ),
							array(
								'class'    => 'fh-scene__plate-img',
								'sizes'    => '(max-width: 40rem) 26vw, 12vw',
								'loading'  => 'lazy',
								'decoding' => 'async',
							)
						);

						if ( $plate ) {
							$plate['image'] = fahar_theme_hero_plate_markup( (int) $plate['thumb_id'], $plate['alt'] );
							$plates[]       = $plate;
						}
					}

					if ( ! $lead ) {
						continue;
					}
					?>
					<article class="fh-scene<?php echo 0 === $i ? ' is-active' : ''; ?>" id="fh-scene-<?php echo (int) ( $i + 1 ); ?>" data-fh-scene="<?php echo (int) $i; ?>" role="group" aria-roledescription="صحنه" aria-label="<?php echo esc_attr( $scene['title'] ); ?>" aria-hidden="<?php echo 0 === $i ? 'false' : 'true'; ?>">
						<div class="fh-scene__frame">
							<div class="fh-scene__media"><?php echo $lead['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attachment markup. ?></div>
							<span class="fh-scene__overlay" aria-hidden="true"></span>
							<span class="fh-scene__index" aria-hidden="true"><span class="fh-scene__index-no"><?php echo esc_html( $scene['number'] ); ?></span><span class="fh-scene__index-en" dir="ltr"><?php echo esc_html( $scene['en'] ); ?></span></span>
							<div class="fh-scene__meta">
								<h2 class="fh-scene__title"><?php echo esc_html( $scene['title'] ); ?></h2>
								<p class="fh-scene__line"><?php echo esc_html( $scene['line'] ); ?></p>
								<a class="fh-scene__link" href="<?php echo esc_url( $lead['url'] ); ?>" data-fh-project>
									مشاهده پروژه
									<svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
								</a>
							</div>
						</div>

						<?php if ( $plates ) : ?>
							<div class="fh-scene__plates" role="group" aria-label="نمونه‌کارهای این خدمت">
								<?php foreach ( $plates as $plate_index => $plate ) : ?>
									<a class="fh-scene__plate" href="<?php echo esc_url( $plate['url'] ); ?>" style="--fh-plate:<?php echo (int) $plate_index; ?>" aria-label="<?php echo esc_attr( 'مشاهده پروژه ' . $plate['title'] ); ?>">
										<?php echo $plate['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attachment markup. ?>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

	<div class="fh-hero__rail">
		<div class="fh-hero__index" role="group" aria-label="انتخاب صحنه">
			<?php foreach ( $scenes as $i => $scene ) : ?>
				<button type="button" class="fh-hero__tab<?php echo 0 === $i ? ' is-active' : ''; ?>" data-fh-go="<?php echo (int) $i; ?>" aria-controls="fh-scene-<?php echo (int) ( $i + 1 ); ?>" aria-label="نمایش صحنه <?php echo esc_attr( $scene['title'] ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>>
					<span class="fh-hero__tab-no"><?php echo esc_html( $scene['number'] ); ?></span>
					<span class="fh-hero__tab-fa"><?php echo esc_html( $scene['title'] ); ?></span>
					<span class="fh-hero__tab-en"><?php echo esc_html( $scene['en'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="fh-hero__controls">
			<span class="fh-hero__counter" aria-hidden="true"><b data-fh-current>۰۱</b><span aria-hidden="true"> / ۰۴</span></span>
			<span class="fh-hero__progress" aria-hidden="true"><span class="fh-hero__progress-bar" data-fh-progress></span></span>
			<button type="button" class="fh-hero__toggle" data-fh-toggle aria-label="توقف پخش خودکار">
				<svg class="fh-hero__icon-pause" viewBox="0 0 12 12" aria-hidden="true"><rect x="1.5" y="1" width="3" height="10"/><rect x="7.5" y="1" width="3" height="10"/></svg>
				<svg class="fh-hero__icon-play" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 1.2v9.6L10.8 6z"/></svg>
			</button>
		</div>

		<a class="fh-hero__scroll" href="#fh-hero-services">
			<span class="fh-hero__scroll-text">ادامه</span>
			<span class="fh-hero__scroll-line" aria-hidden="true"></span>
			<span class="fh-hero__sr">رفتن به خدمات</span>
		</a>
	</div>

	<noscript>
		<style>
			.fh-scene{position:relative!important;opacity:1!important;visibility:visible!important;clip-path:none!important;aspect-ratio:6/5;margin-block-end:1rem}
			.fh-hero__scenes{aspect-ratio:auto!important;max-block-size:none!important}
		</style>
	</noscript>
</section>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'fahar_hero', 'fahar_theme_hero_render' );
