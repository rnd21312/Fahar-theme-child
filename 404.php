<?php
/**
 * Not found.
 *
 * The theme's own view once «فوتر و ۴۰۴» is switched to the theme (or with
 * `?fahar_preview=theme`); until then the Elementor 404 template keeps
 * rendering, as it did through the parent theme's index.php.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( fahar_theme_use_theme_404() || ! fahar_theme_render_elementor_location( 'single' ) ) :
	$fahar_404_services  = function_exists( 'fahar_theme_get_header_menu_tree' ) ? array_slice( fahar_theme_get_header_menu_tree(), 0, 6 ) : array();
	$fahar_404_portfolio = function_exists( 'fahar_theme_get_portfolio_url' ) ? fahar_theme_get_portfolio_url() : '';
	?>
	<main id="content" class="fahar-404">
		<div class="fahar-404__inner">
			<?php echo wp_get_attachment_image( 2858, 'full', false, array( 'class' => 'fahar-404__art', 'alt' => '', 'loading' => 'eager', 'decoding' => 'async' ) ); ?>
			<h1 class="fahar-404__title"><?php esc_html_e( 'صفحه مورد نظر پیدا نشد!', 'fahar-theme-child' ); ?></h1>
			<p class="fahar-404__text"><?php esc_html_e( 'نشانی این صفحه ممکن است تغییر کرده یا حذف شده باشد. از یکی از راه‌های زیر ادامه دهید.', 'fahar-theme-child' ); ?></p>
			<div class="fahar-404__actions">
				<a class="fahar-button fahar-button--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'بازگشت به برگه نخست', 'fahar-theme-child' ); ?></a>
				<?php if ( $fahar_404_portfolio ) : ?>
					<a class="fahar-button fahar-button--secondary" href="<?php echo esc_url( $fahar_404_portfolio ); ?>"><?php esc_html_e( 'مشاهده نمونه‌کارها', 'fahar-theme-child' ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $fahar_404_services ) : ?>
				<nav class="fahar-404__services" aria-label="<?php esc_attr_e( 'خدمات استودیو فهار', 'fahar-theme-child' ); ?>">
					<ul>
						<?php foreach ( $fahar_404_services as $fahar_404_item ) : ?>
							<li><a class="fahar-chip" href="<?php echo esc_url( $fahar_404_item['url'] ); ?>"><span class="fahar-chip__label"><?php echo esc_html( $fahar_404_item['title'] ); ?></span></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		</div>
	</main>
	<?php
	unset( $fahar_404_services, $fahar_404_portfolio, $fahar_404_item );
endif;

get_footer();
