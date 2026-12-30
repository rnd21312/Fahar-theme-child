<?php
/**
 * Customizer control: a drag-and-drop list of carousel categories.
 *
 * Each row carries a handle that reorders the category, a thumbnail button
 * that picks its carousel image from the media library, and a checkbox that
 * shows or hides it. The whole list is saved as one JSON value (see
 * fahar_theme_sanitize_carousel_term_order()).
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sortable, toggleable category list.
 */
class Fahar_Theme_Term_Order_Control extends WP_Customize_Control {

	/**
	 * Control type; pairs with the JS control constructor of the same name.
	 *
	 * @var string
	 */
	public $type = 'fahar_term_order';

	/**
	 * Carousel context: `portfolio` or `blog`.
	 *
	 * @var string
	 */
	public $context = 'portfolio';

	/**
	 * Render the list.
	 *
	 * @return void
	 */
	public function render_content() {
		$rows     = fahar_theme_get_carousel_term_rows( $this->context, $this->value() );
		$contexts = fahar_theme_get_carousel_contexts();
		$auto     = isset( $contexts[ $this->context ]['image'] ) && is_callable( $contexts[ $this->context ]['image'] ) ? $contexts[ $this->context ]['image'] : null;
		?>
		<?php if ( $this->label ) : ?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		<?php endif; ?>
		<?php if ( $this->description ) : ?>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
		<?php endif; ?>

		<?php if ( ! $rows ) : ?>
			<p><?php esc_html_e( 'هنوز دسته‌بندی‌ای با محتوا وجود ندارد.', 'fahar-theme-child' ); ?></p>
			<?php return; ?>
		<?php endif; ?>

		<ul class="fahar-term-order" data-fahar-term-order>
			<?php foreach ( $rows as $row ) : ?>
				<?php
				// The automatic image shows, dimmed, until the admin picks one.
				$auto_id    = $auto ? absint( call_user_func( $auto, $row['term'], false ) ) : 0;
				$auto_src   = $auto_id ? (string) wp_get_attachment_image_url( $auto_id, 'thumbnail' ) : '';
				$custom_src = $row['image'] ? (string) wp_get_attachment_image_url( $row['image'], 'thumbnail' ) : '';
				$thumb_src  = $custom_src ? $custom_src : $auto_src;
				?>
				<li
					class="fahar-term-order__item<?php echo $row['enabled'] ? '' : ' is-disabled'; ?><?php echo $custom_src ? ' has-image' : ''; ?>"
					data-term-id="<?php echo esc_attr( $row['term']->term_id ); ?>"
					data-image-id="<?php echo esc_attr( $custom_src ? $row['image'] : 0 ); ?>"
					data-auto-src="<?php echo esc_url( $auto_src ); ?>"
				>
					<span class="fahar-term-order__handle dashicons dashicons-menu" aria-hidden="true"></span>
					<span class="fahar-term-order__thumb">
						<button type="button" class="fahar-term-order__pick" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category name. */ __( 'انتخاب تصویر برای %s', 'fahar-theme-child' ), $row['term']->name ) ); ?>">
							<img src="<?php echo esc_url( $thumb_src ); ?>" alt=""<?php echo $thumb_src ? '' : ' hidden'; ?>>
							<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
						</button>
						<button type="button" class="fahar-term-order__clear" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category name. */ __( 'حذف تصویر %s', 'fahar-theme-child' ), $row['term']->name ) ); ?>">
							<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						</button>
					</span>
					<label class="fahar-term-order__label">
						<input type="checkbox" class="fahar-term-order__toggle" <?php checked( $row['enabled'] ); ?>>
						<span class="fahar-term-order__name"><?php echo esc_html( $row['term']->name ); ?></span>
						<span class="fahar-term-order__count">(<?php echo esc_html( number_format_i18n( $row['term']->count ) ); ?>)</span>
					</label>
					<button type="button" class="button-link fahar-term-order__move" data-direction="up" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category name. */ __( 'انتقال %s به بالا', 'fahar-theme-child' ), $row['term']->name ) ); ?>">
						<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
					</button>
					<button type="button" class="button-link fahar-term-order__move" data-direction="down" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category name. */ __( 'انتقال %s به پایین', 'fahar-theme-child' ), $row['term']->name ) ); ?>">
						<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
