<?php
/**
 * The theme's site footer.
 *
 * Same content as the Elementor footer it replaces: the studio's line, two
 * link lists, contact details and social profiles. It sits inside the page
 * view (#fahar-view), so it is swapped with the content between pages.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_footer_bg      = wp_get_attachment_image_url( 77957, 'full' );
$fahar_footer_contact = function_exists( 'fahar_theme_get_contact_details' ) ? fahar_theme_get_contact_details() : array();
$fahar_footer_tel     = ! empty( $fahar_footer_contact['tel'] ) ? $fahar_footer_contact['tel'] : 'tel:+989123128430';
$fahar_footer_phone   = ! empty( $fahar_footer_contact['display'] ) ? $fahar_footer_contact['display'] : '0912 312 8430';
$fahar_footer_style   = $fahar_footer_bg ? "--fahar-footer-bg:url('" . esc_url( $fahar_footer_bg ) . "')" : '';
?>
<footer class="fahar-footer"<?php echo $fahar_footer_style ? ' style="' . esc_attr( $fahar_footer_style ) . '"' : ''; ?>>
	<div class="fahar-footer__inner">
		<div class="fahar-footer__brand">
			<p class="fahar-footer__eyebrow" lang="en" dir="ltr">FAHAR STUDIO</p>
			<a class="fahar-footer__name" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'استودیو توسعه برند فهار', 'fahar-theme-child' ); ?></a>
			<p class="fahar-footer__about"><?php esc_html_e( 'استودیـو فهـار مفتخر است که با بیش از ۲۰ سال تجربه در زمینه طراحی گرافیک، توانسته اعتماد صدها برند معتبر را به خود جلب نموده و طراحی بیش از 600 پروژه موفق را در کارنامه خود به ثبت برساند. تعدد و مشتری پسند بودن نمونه کارهای موجود در این سایت، نشانگر کم و کیف این ادعاست. جهت مشاهده نمونه کارها و سفارش خدمات با ما در ارتباط باشید.', 'fahar-theme-child' ); ?></p>
			<div class="fahar-footer__logos">
				<a class="fahar-footer__logo-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php echo wp_get_attachment_image( 50067, 'medium', false, array( 'class' => 'fahar-footer__logo', 'alt' => __( 'لوگوی استودیو توسعه برند فهار', 'fahar-theme-child' ), 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
				</a>
				<?php echo wp_get_attachment_image( 50075, 'medium', false, array( 'class' => 'fahar-footer__logo fahar-footer__logo--type', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
			</div>
		</div>

		<nav class="fahar-footer__col" aria-labelledby="fahar-footer-services-title">
			<p class="fahar-footer__title" id="fahar-footer-services-title"><?php esc_html_e( 'خدمات اصلی', 'fahar-theme-child' ); ?></p>
			<?php fahar_theme_render_footer_links( 'fahar-footer-services' ); ?>
		</nav>

		<nav class="fahar-footer__col" aria-labelledby="fahar-footer-links-title">
			<p class="fahar-footer__title" id="fahar-footer-links-title"><?php esc_html_e( 'دسترسی سریع', 'fahar-theme-child' ); ?></p>
			<?php fahar_theme_render_footer_links( 'fahar-footer-links' ); ?>
		</nav>

		<div class="fahar-footer__col fahar-footer__col--contact">
			<p class="fahar-footer__title"><?php esc_html_e( 'تماس با ما', 'fahar-theme-child' ); ?></p>
			<address class="fahar-footer__contact">
				<p><span class="fahar-footer__label"><?php esc_html_e( 'آدرس:', 'fahar-theme-child' ); ?></span> <?php esc_html_e( 'تهران، شریعتی، ظفر', 'fahar-theme-child' ); ?></p>
				<p><span class="fahar-footer__label"><?php esc_html_e( 'همراه:', 'fahar-theme-child' ); ?></span> <a href="<?php echo esc_url( $fahar_footer_tel, array( 'tel' ) ); ?>" dir="ltr"><?php echo esc_html( $fahar_footer_phone ); ?></a></p>
				<p><span class="fahar-footer__label"><?php esc_html_e( 'ایمیل:', 'fahar-theme-child' ); ?></span> <a href="<?php echo esc_url( 'mailto:info@fahar.ir', array( 'mailto' ) ); ?>" dir="ltr">info[at]fahar.ir</a></p>
			</address>
		</div>
	</div>

	<div class="fahar-footer__bottom">
		<ul class="fahar-footer__social">
			<?php foreach ( fahar_theme_get_footer_social_links() as $fahar_footer_social ) : ?>
				<?php $fahar_footer_icon = wp_get_attachment_url( (int) $fahar_footer_social['icon'] ); ?>
				<li>
					<a href="<?php echo esc_url( $fahar_footer_social['url'] ); ?>" aria-label="<?php echo esc_attr( $fahar_footer_social['label'] ); ?>">
						<?php if ( $fahar_footer_icon ) : ?>
							<img src="<?php echo esc_url( $fahar_footer_icon ); ?>" width="32" height="32" alt="" loading="lazy" decoding="async">
						<?php else : ?>
							<?php echo esc_html( $fahar_footer_social['label'] ); ?>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="fahar-footer__legal"><?php esc_html_e( 'تمام حقوق مادی و معنوی این سایت متعلق به', 'fahar-theme-child' ); ?> <span class="fahar-footer__accent"><?php esc_html_e( 'استودیو توسعه برند فهار', 'fahar-theme-child' ); ?></span> <?php esc_html_e( 'می‌باشد.', 'fahar-theme-child' ); ?></p>
	</div>
</footer>
<?php
unset( $fahar_footer_bg, $fahar_footer_contact, $fahar_footer_tel, $fahar_footer_phone, $fahar_footer_style, $fahar_footer_social, $fahar_footer_icon );
