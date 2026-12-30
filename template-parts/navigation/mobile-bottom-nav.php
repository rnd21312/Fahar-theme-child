<?php
/**
 * Accessible mobile bottom navigation.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_has_mobile_menu = has_nav_menu( 'fahar-mobile-bottom' );
$fahar_navigation_items = $fahar_has_mobile_menu ? array() : fahar_theme_get_mobile_navigation_items();
$fahar_contact          = fahar_theme_get_contact_details();
$fahar_contact_button   = fahar_theme_get_mobile_navigation_contact_button();

if ( ! $fahar_has_mobile_menu && empty( $fahar_navigation_items ) ) {
	return;
}
?>
<nav class="fahar-mobile-nav<?php echo ! $fahar_has_mobile_menu && count( $fahar_navigation_items ) > 1 ? ' fahar-mobile-nav--lens' : ''; ?>" aria-label="<?php esc_attr_e( 'ناوبری اصلی', 'fahar-theme-child' ); ?>">
	<?php echo $fahar_contact_button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>
	<?php
	/*
	 * With the theme's own tabs the current one is known here, so the lens is
	 * drawn with the page and the bar looks the same before and after its
	 * script runs; between pages it never jumps. An assigned menu leaves the
	 * lens to the script.
	 */
	$fahar_lens_index = -1;
	$fahar_lens_count = count( $fahar_navigation_items );

	foreach ( array_values( $fahar_navigation_items ) as $fahar_lens_position => $fahar_lens_item ) {
		if ( ! empty( $fahar_lens_item['active'] ) ) {
			$fahar_lens_index = $fahar_lens_position;
		}
	}
	?>
	<div class="fahar-mobile-nav__inner fahar-lg"<?php echo ! $fahar_has_mobile_menu && $fahar_lens_count > 1 ? ' style="--fahar-nav-count: ' . (int) $fahar_lens_count . '; --fahar-nav-index: ' . (int) max( 0, $fahar_lens_index ) . '"' : ''; ?>>
		<?php if ( ! $fahar_has_mobile_menu && $fahar_lens_count > 1 ) : ?>
			<span class="fahar-mobile-nav__lens<?php echo $fahar_lens_index >= 0 ? ' fahar-mobile-nav__lens--visible' : ''; ?>" aria-hidden="true"></span>
		<?php endif; ?>
		<?php if ( $fahar_has_mobile_menu ) : ?>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'fahar-mobile-bottom',
					'container'      => false,
					'menu_class'     => 'fahar-mobile-nav__list',
					'fallback_cb'    => false,
					'depth'          => 1,
					'link_before'    => '<span class="fahar-mobile-nav__label">',
					'link_after'     => '</span>',
				)
			);
			?>
		<?php else : ?>
			<ul class="fahar-mobile-nav__list">
				<?php foreach ( $fahar_navigation_items as $fahar_navigation_key => $fahar_navigation_item ) : ?>
					<?php
					$label  = isset( $fahar_navigation_item['label'] ) ? (string) $fahar_navigation_item['label'] : '';
					$url    = isset( $fahar_navigation_item['url'] ) ? (string) $fahar_navigation_item['url'] : '';
					$active = ! empty( $fahar_navigation_item['active'] );
					$icon   = isset( $fahar_navigation_item['icon'] ) ? sanitize_key( $fahar_navigation_item['icon'] ) : '';

					if ( '' === $label || '' === $url ) {
						continue;
					}
					?>
					<li class="fahar-mobile-nav__item<?php echo $active ? ' fahar-mobile-nav__item--lens' : ''; ?>">
						<a class="fahar-mobile-nav__link" href="<?php echo esc_url( $url ); ?>"<?php if ( $active ) : ?> aria-current="page"<?php endif; ?>>
							<?php echo fahar_theme_get_mobile_navigation_icon_markup( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup comes from a fixed internal allowlist. ?>
							<span class="fahar-mobile-nav__label"><?php echo esc_html( $label ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php /* The eye: shown on articles only (body class), where it turns the paper page dark. Wired by mobile-nav.js. */ ?>
	<button type="button" class="fahar-mobile-nav__tone fahar-lg" aria-pressed="false" aria-label="<?php esc_attr_e( 'حالت تاریک', 'fahar-theme-child' ); ?>" data-fahar-tone-toggle>
		<span class="fahar-mobile-nav__icon fahar-eye" aria-hidden="true">
			<svg viewBox="0 0 24 24" focusable="false">
				<path class="fahar-eye__lid" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
				<circle class="fahar-eye__pupil" cx="12" cy="12" r="3" />
				<path class="fahar-eye__slash" d="M4.5 4.5 19.5 19.5" pathLength="1" />
			</svg>
		</span>
	</button>
</nav>
<?php if ( $fahar_contact ) : ?>
	<dialog id="fahar-contact-dialog" class="fahar-contact-dialog fahar-lg fahar-lg--thick fahar-lg--static" aria-labelledby="fahar-contact-dialog-title" closedby="any">
		<div class="fahar-contact-dialog__header">
			<h2 id="fahar-contact-dialog-title" class="fahar-contact-dialog__title"><?php esc_html_e( 'تماس با فهار', 'fahar-theme-child' ); ?></h2>
			<button type="button" class="fahar-contact-dialog__close" commandfor="fahar-contact-dialog" command="close" aria-label="<?php esc_attr_e( 'بستن', 'fahar-theme-child' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" /></svg>
			</button>
		</div>
		<ul class="fahar-contact-dialog__list">
			<?php if ( '' !== $fahar_contact['tel'] ) : ?>
				<li class="fahar-contact-dialog__item fahar-contact-dialog__item--call">
					<a class="fahar-contact-dialog__row" href="<?php echo esc_url( $fahar_contact['tel'], array( 'tel' ) ); ?>">
						<span class="fahar-contact-dialog__icon fahar-contact-dialog__icon--phone" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 3h3l2 5-2.4 1.5a11 11 0 0 0 5.9 5.9L15 13l5 2v3a2 2 0 0 1-2.2 2A16 16 0 0 1 3 5.2 2 2 0 0 1 5 3z" /></svg></span>
						<span class="fahar-contact-dialog__value" dir="ltr"><?php echo esc_html( $fahar_contact['display'] ); ?></span>
					</a>
				</li>
				<li class="fahar-contact-dialog__item fahar-contact-dialog__item--number">
					<div class="fahar-contact-dialog__row">
						<span class="fahar-contact-dialog__icon fahar-contact-dialog__icon--phone" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 3h3l2 5-2.4 1.5a11 11 0 0 0 5.9 5.9L15 13l5 2v3a2 2 0 0 1-2.2 2A16 16 0 0 1 3 5.2 2 2 0 0 1 5 3z" /></svg></span>
						<span class="fahar-contact-dialog__value" dir="ltr"><?php echo esc_html( $fahar_contact['display'] ); ?></span>
						<button type="button" class="fahar-contact-dialog__copy" data-fahar-copy="<?php echo esc_attr( $fahar_contact['display'] ); ?>" data-fahar-copied="<?php esc_attr_e( 'کپی شد', 'fahar-theme-child' ); ?>" hidden><?php esc_html_e( 'کپی', 'fahar-theme-child' ); ?></button>
					</div>
				</li>
			<?php endif; ?>
			<?php if ( '' !== $fahar_contact['whatsapp'] ) : ?>
				<li class="fahar-contact-dialog__item">
					<a class="fahar-contact-dialog__row" href="<?php echo esc_url( $fahar_contact['whatsapp'] ); ?>" target="_blank" rel="noopener">
						<span class="fahar-contact-dialog__icon fahar-contact-dialog__icon--whatsapp" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 3.2a8.8 8.8 0 0 0-7.6 13.2L3.2 20.8l4.5-1.2A8.8 8.8 0 1 0 12 3.2z" /><path d="M9 8.2c.2-.4.5-.4.8-.4h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.5.6c-.1.1-.1.3 0 .5a6.2 6.2 0 0 0 2.8 2.5c.2.1.4.1.5-.1l.6-.7c.2-.2.4-.2.6-.1l1.6.8c.2.1.3.3.3.5-.1.8-.7 1.5-1.5 1.7-.6.1-1.4.1-2.4-.3a9 9 0 0 1-4.2-3.7c-.6-1-.8-1.9-.7-2.6.1-.5.3-.9.5-1.3z" /></svg></span>
						<span class="fahar-contact-dialog__value"><?php esc_html_e( 'واتس‌اپ', 'fahar-theme-child' ); ?></span>
					</a>
				</li>
			<?php endif; ?>
		</ul>
	</dialog>
<?php endif; ?>
<?php unset( $fahar_lens_index, $fahar_lens_count, $fahar_lens_position, $fahar_lens_item, $fahar_contact, $fahar_contact_button, $fahar_has_mobile_menu, $fahar_navigation_items, $fahar_navigation_key, $fahar_navigation_item, $label, $url, $active, $icon ); ?>
