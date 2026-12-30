<?php
/**
 * Site header: a dynamic liquid-glass bar, its mega panels, the full-width
 * menu drawer and the search sheet.
 *
 * At the very top of a page the header has no box: logo, menu and buttons sit
 * straight on the page. Once the page scrolls, a glass capsule fades in behind
 * them (header.js), and on articles a reading-progress line runs along it.
 * On wide screens Portfolio has its own glass button beside search that opens
 * the studio's portfolio mega menu: categories down one side, the hovered
 * category's newest projects beside them. Wide screens show the menu in the
 * bar, with a mega panel per item that has children. Phones get a three-line
 * menu button (at the start of the bar, with the logo centred and search at
 * the end) that opens a full-width drawer: the services with their pages,
 * then eight portfolio categories as picture cards. Panels live beside the bar, not in it, so
 * their glass blurs the page and not the bar.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_tree      = fahar_theme_get_header_menu_tree();
$fahar_portfolio = fahar_theme_get_header_portfolio_panel();
$fahar_logo      = fahar_theme_get_header_logo( 'desktop' );
$fahar_logo_m    = fahar_theme_get_header_logo( 'mobile' );
$fahar_name      = get_bloginfo( 'name' );
$fahar_icons     = fahar_theme_get_mobile_navigation_icons();

/*
 * Inline glyph from the navigation icon library. Every stroke gets
 * pathLength="1", so CSS can draw it in with one dash value.
 */
$fahar_glyph = static function ( $key, $class = '' ) use ( $fahar_icons ) {
	$key  = isset( $fahar_icons[ $key ] ) ? $key : 'star';
	$body = preg_replace( '/<(path|circle)\b/', '<$1 pathLength="1"', $fahar_icons[ $key ] );

	return '<svg class="fahar-header__glyph fahar-header__glyph--' . esc_attr( $key ) . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $body . '</svg>';
};

$fahar_chevron = '<svg class="fahar-header__chevron" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg>';
$fahar_back    = '<svg class="fahar-header__arrow" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m14 6-6 6 6 6" /></svg>';
$fahar_search  = '<svg class="fahar-header__glyph fahar-header__glyph--search" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle pathLength="1" cx="11" cy="11" r="6.5" /><path pathLength="1" d="m16 16 4.5 4.5" /></svg>';
$fahar_close   = '<svg class="fahar-header__glyph fahar-header__glyph--close" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path pathLength="1" d="M6 6l12 12" /><path pathLength="1" d="M18 6 6 18" /></svg>';

/*
 * The logo: phones and wide screens can each have their own. A <picture>
 * swaps them by width, so each device downloads only the one it shows.
 */
$fahar_brand = static function ( $context ) use ( $fahar_logo, $fahar_logo_m, $fahar_name ) {
	$primary = 'drawer' === $context ? ( $fahar_logo_m ? $fahar_logo_m : $fahar_logo ) : $fahar_logo;
	$inner   = '<span class="fahar-header__name">' . esc_html( $fahar_name ) . '</span>';

	if ( $primary ) {
		$source = '';

		if ( 'header' === $context && $fahar_logo_m && $fahar_logo_m['src'] !== $primary['src'] ) {
			$source = sprintf(
				'<source media="(max-width: 63.999rem)" srcset="%1$s" width="%2$d" height="%3$d">',
				esc_url( $fahar_logo_m['src'] ),
				(int) $fahar_logo_m['width'],
				(int) $fahar_logo_m['height']
			);
		}

		$inner = sprintf(
			'<picture class="fahar-header__picture">%1$s<img class="fahar-header__logo" src="%2$s" width="%3$d" height="%4$d" alt="%5$s" decoding="async"%6$s></picture>',
			$source,
			esc_url( $primary['src'] ),
			(int) $primary['width'],
			(int) $primary['height'],
			esc_attr( $fahar_name ),
			'header' === $context ? ' fetchpriority="high"' : ' loading="lazy"'
		);
	}

	return '<a class="fahar-header__brand" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $inner . '</a>';
};

/*
 * A landing card's picture: its page's featured image, loaded when the panel
 * first opens (header.js), shimmering until then. Without one, a gold glyph.
 */
$fahar_card_media = static function ( $node ) use ( $fahar_glyph ) {
	$src = ! empty( $node['image'] ) ? wp_get_attachment_image_url( (int) $node['image'], 'medium' ) : '';

	if ( ! $src ) {
		return '<span class="fahar-header__card-media fahar-header__card-media--glyph">' . $fahar_glyph( $node['icon'] ) . '</span>';
	}

	return '<span class="fahar-header__card-media fahar-skeleton" data-fahar-skeleton><img class="fahar-header__card-image" data-src="' . esc_url( $src ) . '" alt="" width="300" height="200" decoding="async"></span>';
};

$fahar_panels = array();

foreach ( $fahar_tree as $fahar_node ) {
	if ( $fahar_node['children'] ) {
		$fahar_panels[] = $fahar_node;
	}
}

$fahar_has_tiles = $fahar_portfolio && $fahar_portfolio['categories'];
?>
<?php /* Pages load at the top: the bar starts open to the page so the first paint matches what the script would set. */ ?>
<header class="fahar-header fahar-header--top" data-fahar-header>
	<div class="fahar-header__scrim" data-fahar-scrim aria-hidden="true"></div>
	<div class="fahar-header__bar" data-fahar-spotlight-host>
		<span class="fahar-header__glass fahar-lg fahar-lg--static fahar-lg--textured fahar-lg--spotlight" aria-hidden="true">
			<?php /* Shown on articles only (body.single-post); it stays in the markup so the header can stay between pages. */ ?>
			<span class="fahar-header__reading" data-fahar-reading></span>
		</span>

		<?php echo $fahar_brand( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>

		<?php if ( $fahar_tree ) : ?>
			<nav class="fahar-header__nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'fahar-theme-child' ); ?>">
				<ul class="fahar-header__menu">
					<?php foreach ( $fahar_tree as $fahar_index => $fahar_node ) : ?>
						<li class="fahar-header__item<?php echo $fahar_node['current'] ? ' fahar-header__item--current' : ''; ?>" style="--fahar-i: <?php echo (int) $fahar_index; ?>">
							<a class="fahar-header__link" href="<?php echo esc_url( $fahar_node['url'] ); ?>"<?php echo $fahar_node['target'] ? ' target="' . esc_attr( $fahar_node['target'] ) . '"' : ''; ?><?php echo $fahar_node['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $fahar_node['title'] ); ?></a>
							<?php if ( $fahar_node['children'] ) : ?>
								<button type="button" class="fahar-header__toggle" aria-expanded="false" aria-controls="fahar-header-panel-<?php echo (int) $fahar_node['id']; ?>" data-fahar-panel-toggle>
									<span class="fahar-screen-reader-text">
										<?php
										/* translators: %s: menu item title. */
										printf( esc_html__( 'زیرمنوی %s', 'fahar-theme-child' ), esc_html( $fahar_node['title'] ) );
										?>
									</span>
									<?php echo $fahar_chevron; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
								</button>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<div class="fahar-header__actions">
			<?php /* Shown on Explore and the blog feed only (body.fahar-header-switchable). The header leaves to the right, so the arrow points right. */ ?>
			<button type="button" class="fahar-header__action fahar-header__switch fahar-lg fahar-lg--clear" data-fahar-header-switch>
				<span class="fahar-screen-reader-text"><?php esc_html_e( 'بازگشت به نوار جستجو و دسته‌بندی‌ها', 'fahar-theme-child' ); ?></span>
				<svg class="fahar-header__glyph" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14" /><path d="m13 6 6 6-6 6" /></svg>
			</button>
			<?php if ( $fahar_portfolio ) : ?>
				<div class="fahar-header__portfolio fahar-lg fahar-lg--clear fahar-lg--flat fahar-lg--static fahar-header__item" style="--fahar-i: <?php echo (int) count( $fahar_tree ); ?>">
					<a class="fahar-header__portfolio-link" href="<?php echo esc_url( $fahar_portfolio['url'] ); ?>">
						<?php echo $fahar_glyph( 'grid', 'fahar-header__glyph--portfolio' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed allowlist. ?>
						<span class="fahar-header__portfolio-label"><?php echo esc_html( $fahar_portfolio['title'] ); ?></span>
					</a>
					<?php if ( $fahar_has_tiles ) : ?>
						<button type="button" class="fahar-header__toggle fahar-header__portfolio-toggle" aria-expanded="false" aria-controls="fahar-header-panel-portfolio" data-fahar-panel-toggle>
							<span class="fahar-screen-reader-text">
								<?php
								/* translators: %s: menu item title. */
								printf( esc_html__( 'زیرمنوی %s', 'fahar-theme-child' ), esc_html( $fahar_portfolio['title'] ) );
								?>
							</span>
							<?php echo $fahar_chevron; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
						</button>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<button type="button" class="fahar-header__action fahar-header__search-button fahar-lg fahar-lg--clear fahar-lg--flat" aria-haspopup="dialog" aria-controls="fahar-search-sheet" commandfor="fahar-search-sheet" command="show-modal" data-fahar-sheet-open>
				<span class="fahar-screen-reader-text"><?php esc_html_e( 'جستجو', 'fahar-theme-child' ); ?></span>
				<?php echo $fahar_search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
			</button>

			<button type="button" class="fahar-header__action fahar-header__menu-button fahar-lg fahar-lg--clear fahar-lg--flat" aria-haspopup="dialog" aria-controls="fahar-menu-sheet" aria-expanded="false" commandfor="fahar-menu-sheet" command="show-modal" data-fahar-sheet-open>
				<span class="fahar-screen-reader-text"><?php esc_html_e( 'منو', 'fahar-theme-child' ); ?></span>
				<span class="fahar-header__burger" aria-hidden="true"><span></span><span></span><span></span></span>
			</button>
		</div>
	</div>

	<?php if ( $fahar_panels || $fahar_has_tiles ) : ?>
		<div class="fahar-header__panels">
			<?php foreach ( $fahar_panels as $fahar_node ) : ?>
				<div id="fahar-header-panel-<?php echo (int) $fahar_node['id']; ?>" class="fahar-header__panel fahar-header__panel--links fahar-lg fahar-lg--thick fahar-lg--static fahar-lg--textured fahar-lg--spotlight" data-fahar-panel inert>
					<ul class="fahar-header__panel-links">
						<li style="--fahar-i: 0">
							<a class="fahar-header__panel-link fahar-header__panel-link--main" href="<?php echo esc_url( $fahar_node['url'] ); ?>"<?php echo $fahar_node['current'] ? ' aria-current="page"' : ''; ?>>
								<?php echo $fahar_card_media( $fahar_node ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>
								<span class="fahar-header__panel-link-title"><?php echo esc_html( $fahar_node['title'] ); ?></span>
								<?php if ( $fahar_node['description'] ) : ?>
									<span class="fahar-header__panel-link-text"><?php echo esc_html( $fahar_node['description'] ); ?></span>
								<?php endif; ?>
								<?php echo $fahar_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
							</a>
						</li>
						<?php foreach ( $fahar_node['children'] as $fahar_child_index => $fahar_child ) : ?>
							<li style="--fahar-i: <?php echo (int) $fahar_child_index + 1; ?>">
								<a class="fahar-header__panel-link" href="<?php echo esc_url( $fahar_child['url'] ); ?>"<?php echo $fahar_child['current'] ? ' aria-current="page"' : ''; ?>>
									<?php echo $fahar_card_media( $fahar_child ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>
									<span class="fahar-header__panel-link-title"><?php echo esc_html( $fahar_child['title'] ); ?></span>
									<?php if ( $fahar_child['description'] ) : ?>
										<span class="fahar-header__panel-link-text"><?php echo esc_html( $fahar_child['description'] ); ?></span>
									<?php endif; ?>
									<?php echo $fahar_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<?php if ( $fahar_has_tiles ) : ?>
				<div id="fahar-header-panel-portfolio" class="fahar-header__panel fahar-header__panel--portfolio fahar-lg fahar-lg--thick fahar-lg--static fahar-lg--textured fahar-lg--spotlight" data-fahar-panel data-fahar-portfolio-panel inert>
					<ul class="fahar-header__cats" aria-label="<?php esc_attr_e( 'دسته‌بندی نمونه‌کارها', 'fahar-theme-child' ); ?>">
						<?php foreach ( $fahar_portfolio['categories'] as $fahar_tile_index => $fahar_tile ) : ?>
							<li style="--fahar-i: <?php echo (int) $fahar_tile_index; ?>">
								<a class="fahar-header__cat<?php echo 0 === $fahar_tile_index ? ' fahar-header__cat--active' : ''; ?>" href="<?php echo esc_url( $fahar_tile['url'] ); ?>" data-fahar-cat="<?php echo (int) $fahar_tile_index; ?>">
									<span class="fahar-header__cat-label"><?php echo esc_html( $fahar_tile['name'] ); ?></span>
									<?php echo $fahar_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
					<div class="fahar-header__works">
						<?php foreach ( $fahar_portfolio['categories'] as $fahar_tile_index => $fahar_tile ) : ?>
							<section class="fahar-header__works-panel" data-fahar-works="<?php echo (int) $fahar_tile_index; ?>"<?php echo 0 === $fahar_tile_index ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr( $fahar_tile['name'] ); ?>">
								<?php if ( $fahar_tile_index > 0 ) : ?><template data-fahar-works-template><?php endif; ?>
								<div class="fahar-header__works-head">
									<p class="fahar-header__works-title"><?php echo esc_html( $fahar_tile['name'] ); ?></p>
									<a class="fahar-header__panel-all" href="<?php echo esc_url( $fahar_tile['url'] ); ?>">
										<?php esc_html_e( 'مشاهده نمونه‌کارهای بیشتر', 'fahar-theme-child' ); ?>
										<?php echo $fahar_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
									</a>
								</div>
								<?php if ( $fahar_tile['items'] ) : ?>
									<ul class="fahar-header__works-grid">
										<?php foreach ( $fahar_tile['items'] as $fahar_work_index => $fahar_work ) : ?>
											<?php $fahar_work_src = $fahar_work['image'] ? wp_get_attachment_image_url( (int) $fahar_work['image'], 'medium' ) : ''; ?>
											<li style="--fahar-i: <?php echo (int) $fahar_work_index; ?>">
												<a class="fahar-header__work" href="<?php echo esc_url( $fahar_work['url'] ); ?>">
													<span class="fahar-header__work-media fahar-skeleton" data-fahar-skeleton>
														<?php if ( $fahar_work_src ) : ?>
															<img class="fahar-header__work-image" data-src="<?php echo esc_url( $fahar_work_src ); ?>" alt="" width="200" height="200" decoding="async">
														<?php endif; ?>
													</span>
													<span class="fahar-header__work-title"><?php echo esc_html( $fahar_work['title'] ); ?></span>
												</a>
											</li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<?php if ( $fahar_tile_index > 0 ) : ?></template><?php endif; ?>
							</section>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</header>

<dialog id="fahar-menu-sheet" class="fahar-drawer fahar-lg fahar-lg--thick fahar-lg--static fahar-lg--scroll" aria-label="<?php esc_attr_e( 'منو', 'fahar-theme-child' ); ?>" closedby="any">
	<div class="fahar-drawer__top">
		<button type="button" class="fahar-drawer__close fahar-lg" autofocus commandfor="fahar-menu-sheet" command="close" data-fahar-sheet-close>
			<span class="fahar-screen-reader-text"><?php esc_html_e( 'بستن منو', 'fahar-theme-child' ); ?></span>
			<?php echo $fahar_close; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
		</button>
		<?php echo $fahar_brand( 'drawer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>
	</div>

	<?php if ( $fahar_tree ) : ?>
		<nav class="fahar-drawer__section" aria-labelledby="fahar-drawer-services" style="--fahar-i: 0">
			<h2 id="fahar-drawer-services" class="fahar-drawer__heading"><span><?php esc_html_e( 'خدمات استودیو فهار', 'fahar-theme-child' ); ?></span></h2>
			<ul class="fahar-drawer__services">
				<?php foreach ( $fahar_tree as $fahar_node ) : ?>
					<li class="fahar-drawer__service">
						<a class="fahar-drawer__service-head" href="<?php echo esc_url( $fahar_node['url'] ); ?>"<?php echo $fahar_node['current'] ? ' aria-current="page"' : ''; ?>>
							<span class="fahar-drawer__icon"><?php echo $fahar_glyph( $fahar_node['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed allowlist. ?></span>
							<span class="fahar-drawer__label"><?php echo esc_html( $fahar_node['title'] ); ?></span>
						</a>
						<?php if ( $fahar_node['children'] ) : ?>
							<ul class="fahar-drawer__sub">
								<?php foreach ( $fahar_node['children'] as $fahar_child ) : ?>
									<li><a class="fahar-drawer__sublink" href="<?php echo esc_url( $fahar_child['url'] ); ?>"<?php echo $fahar_child['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $fahar_child['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>

	<?php if ( $fahar_has_tiles ) : ?>
		<section class="fahar-drawer__section" aria-labelledby="fahar-drawer-portfolio-title" style="--fahar-i: 1">
			<h2 id="fahar-drawer-portfolio-title" class="fahar-drawer__heading">
				<span><?php esc_html_e( 'نمونه‌کارهای فهار', 'fahar-theme-child' ); ?></span>
				<a class="fahar-drawer__all" href="<?php echo esc_url( $fahar_portfolio['url'] ); ?>"><?php esc_html_e( 'همه', 'fahar-theme-child' ); ?><?php echo $fahar_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></a>
			</h2>
			<ul class="fahar-drawer__cats">
				<?php foreach ( array_slice( $fahar_portfolio['categories'], 0, 8 ) as $fahar_tile_index => $fahar_tile ) : ?>
					<?php $fahar_tile_src = $fahar_tile['image'] ? wp_get_attachment_image_url( (int) $fahar_tile['image'], 'medium' ) : ''; ?>
					<li style="--fahar-i: <?php echo (int) $fahar_tile_index; ?>">
						<a class="fahar-drawer__cat" href="<?php echo esc_url( $fahar_tile['url'] ); ?>">
							<span class="fahar-drawer__cat-media fahar-skeleton" data-fahar-skeleton>
								<?php if ( $fahar_tile_src ) : ?>
									<img class="fahar-drawer__cat-image" data-src="<?php echo esc_url( $fahar_tile_src ); ?>" alt="" width="300" height="225" decoding="async">
								<?php endif; ?>
							</span>
							<span class="fahar-drawer__cat-name fahar-lg fahar-lg--static fahar-lg--flat fahar-lg--no-refract"><?php echo esc_html( $fahar_tile['name'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</dialog>

<dialog id="fahar-search-sheet" class="fahar-header-search" aria-label="<?php esc_attr_e( 'جستجو', 'fahar-theme-child' ); ?>" closedby="any"
	data-fahar-portfolio-endpoint="<?php echo esc_url( rest_url( 'fahar/v1/portfolio-suggestions' ) ); ?>"
	data-fahar-empty="<?php esc_attr_e( 'نتیجه‌ای پیدا نشد.', 'fahar-theme-child' ); ?>"
	data-fahar-error="<?php esc_attr_e( 'جستجو انجام نشد. دوباره تلاش کنید.', 'fahar-theme-child' ); ?>"
	data-fahar-portfolio-label="<?php esc_attr_e( 'نمونه‌کارها', 'fahar-theme-child' ); ?>">
	<form class="fahar-header-search__form fahar-lg fahar-lg--thick fahar-lg--static" role="search" method="get" action="<?php echo esc_url( fahar_theme_get_header_search_action() ); ?>">
		<button type="button" class="fahar-header-search__back" commandfor="fahar-search-sheet" command="close" data-fahar-sheet-close>
			<span class="fahar-screen-reader-text"><?php esc_html_e( 'بستن جستجو', 'fahar-theme-child' ); ?></span>
			<svg class="fahar-header__glyph" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m10 6 6 6-6 6" /></svg>
		</button>
		<?php echo $fahar_search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
		<label class="fahar-screen-reader-text" for="fahar-header-search-input"><?php esc_html_e( 'جستجو در نمونه‌کارها', 'fahar-theme-child' ); ?></label>
		<input id="fahar-header-search-input" class="fahar-header-search__input" type="search" name="portfolio_search" placeholder="<?php esc_attr_e( 'جستجو در نمونه‌کارها…', 'fahar-theme-child' ); ?>" autocomplete="off" enterkeyhint="search" data-fahar-header-search-input>
		<button type="button" class="fahar-header-search__clear" data-fahar-search-clear hidden>
			<span class="fahar-screen-reader-text"><?php esc_html_e( 'پاک کردن متن جستجو', 'fahar-theme-child' ); ?></span>
			<?php echo $fahar_close; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
		</button>
	</form>
	<div class="fahar-header-search__results fahar-lg fahar-lg--thick fahar-lg--static fahar-lg--textured fahar-lg--scroll" data-fahar-header-search-results aria-live="polite"></div>
	<nav class="fahar-header-search__shortcuts fahar-lg fahar-lg--thick fahar-lg--static" aria-label="<?php esc_attr_e( 'دسته‌های نمونه‌کارها', 'fahar-theme-child' ); ?>">
		<a class="fahar-header-search__shortcut" href="<?php echo esc_url( home_url( '/portfolio-categories/%d8%aa%db%8c%d8%b2%d8%b1-%d8%aa%d8%a8%d9%84%db%8c%d8%ba%d8%a7%d8%aa%db%8c/' ) ); ?>">تیزر تبلیغاتی</a>
		<a class="fahar-header-search__shortcut" href="<?php echo esc_url( home_url( '/portfolio-categories/%d8%aa%db%8c%d8%b2%d8%b1-%d8%b5%d9%86%d8%b9%d8%aa%db%8c/' ) ); ?>">تیزر صنعتی</a>
		<a class="fahar-header-search__shortcut" href="<?php echo esc_url( home_url( '/portfolio-categories/%d8%b9%da%a9%d8%a7%d8%b3%db%8c-%d8%aa%d8%a8%d9%84%db%8c%d8%ba%d8%a7%d8%aa%db%8c/' ) ); ?>">عکاسی تبلیغاتی و صنعتی</a>
		<a class="fahar-header-search__shortcut" href="<?php echo esc_url( home_url( '/portfolio-categories/%d9%86%d9%85%d9%88%d9%86%d9%87-%da%a9%d8%a7%d8%b1-%d8%a8%d8%b3%d8%aa%d9%87-%d8%a8%d9%86%d8%af%db%8c-%d9%85%d8%ad%d8%b5%d9%88%d9%84/' ) ); ?>">طراحی بسته بندی</a>
		<a class="fahar-header-search__shortcut" href="<?php echo esc_url( home_url( '/portfolio-categories/%d9%86%d9%85%d9%88%d9%86%d9%87-%da%a9%d8%a7%d8%b1-%d9%84%db%8c%d8%a8%d9%84/' ) ); ?>">طراحی لیبل</a>
		<a class="fahar-header-search__shortcut" href="<?php echo esc_url( home_url( '/portfolio-categories/%d9%86%d9%85%d9%88%d9%86%d9%87-%da%a9%d8%a7%d8%b1-%d8%b3%d8%a7%db%8c%d8%aa/' ) ); ?>">طراحی سایت</a>
	</nav>
</dialog>
<?php
unset( $fahar_tree, $fahar_portfolio, $fahar_tile_src, $fahar_logo_m, $fahar_work, $fahar_work_index, $fahar_work_src, $fahar_logo, $fahar_name, $fahar_icons, $fahar_glyph, $fahar_chevron, $fahar_back, $fahar_search, $fahar_close, $fahar_brand, $fahar_panels, $fahar_card_media, $fahar_has_tiles, $fahar_node, $fahar_index, $fahar_child, $fahar_child_index, $fahar_tile, $fahar_tile_index );
