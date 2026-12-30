<?php
/**
 * Native case study fields: client, year, challenge, strategy, gallery.
 *
 * Stored as plain post meta with a custom meta box so the admin experience
 * has no dependency on a fields plugin.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the verified case study meta key map.
 *
 * @return string[]
 */
function fahar_theme_get_case_study_meta_keys() {
	return array(
		'client_name' => '_fahar_cs_client_name',
		'year'        => '_fahar_cs_year',
		'challenge'   => '_fahar_cs_challenge',
		'strategy'    => '_fahar_cs_strategy',
		'gallery'     => '_fahar_cs_gallery',
		'featured'    => '_fahar_cs_featured',
	);
}

/**
 * Read one verified case study field for a portfolio post.
 *
 * @param int|WP_Post|null $post  Post ID, post object, or current post.
 * @param string           $field client_name, year, challenge, strategy, gallery, or featured.
 * @return string|int[]|bool
 */
function fahar_theme_get_case_study_field( $post, $field ) {
	$post      = fahar_theme_normalize_portfolio_post( $post );
	$meta_keys = fahar_theme_get_case_study_meta_keys();
	$field     = sanitize_key( (string) $field );

	if ( ! $post || ! isset( $meta_keys[ $field ] ) ) {
		return 'gallery' === $field ? array() : ( 'featured' === $field ? false : '' );
	}

	$value = get_post_meta( $post->ID, $meta_keys[ $field ], true );

	if ( 'gallery' === $field ) {
		$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );

		return array_values(
			array_filter(
				$ids,
				static function ( $attachment_id ) {
					return (bool) fahar_theme_normalize_image_attachment_id( $attachment_id );
				}
			)
		);
	}

	if ( 'featured' === $field ) {
		return '1' === (string) $value;
	}

	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * Register the case study meta box on the portfolio edit screen.
 *
 * @return void
 */
function fahar_theme_register_case_study_meta_box() {
	$post_type = fahar_theme_get_portfolio_post_type();

	if ( ! $post_type ) {
		return;
	}

	add_meta_box(
		'fahar-case-study',
		__( 'کیس استادی فهار', 'fahar-theme-child' ),
		'fahar_theme_render_case_study_meta_box',
		$post_type,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'fahar_theme_register_case_study_meta_box' );

/**
 * Render the case study meta box fields.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function fahar_theme_render_case_study_meta_box( $post ) {
	wp_nonce_field( 'fahar_case_study_save', 'fahar_case_study_nonce' );

	$client_name = fahar_theme_get_case_study_field( $post, 'client_name' );
	$year        = fahar_theme_get_case_study_field( $post, 'year' );
	$challenge   = fahar_theme_get_case_study_field( $post, 'challenge' );
	$strategy    = fahar_theme_get_case_study_field( $post, 'strategy' );
	$gallery_ids = fahar_theme_get_case_study_field( $post, 'gallery' );
	$featured    = fahar_theme_get_case_study_field( $post, 'featured' );
	?>
	<p>
		<label for="fahar-cs-client-name"><strong><?php esc_html_e( 'نام کارفرما', 'fahar-theme-child' ); ?></strong></label><br>
		<input type="text" id="fahar-cs-client-name" name="fahar_cs_client_name" class="widefat" value="<?php echo esc_attr( $client_name ); ?>">
	</p>
	<p>
		<label for="fahar-cs-year"><strong><?php esc_html_e( 'سال اجرا', 'fahar-theme-child' ); ?></strong></label><br>
		<input type="text" id="fahar-cs-year" name="fahar_cs_year" class="widefat" inputmode="numeric" maxlength="4" value="<?php echo esc_attr( $year ); ?>">
	</p>
	<p>
		<label for="fahar-cs-challenge"><strong><?php esc_html_e( 'چالش (مسئله کسب‌وکار)', 'fahar-theme-child' ); ?></strong></label><br>
		<textarea id="fahar-cs-challenge" name="fahar_cs_challenge" class="widefat" rows="4"><?php echo esc_textarea( $challenge ); ?></textarea>
	</p>
	<p>
		<label for="fahar-cs-strategy"><strong><?php esc_html_e( 'استراتژی (رویکرد طراحی)', 'fahar-theme-child' ); ?></strong></label><br>
		<textarea id="fahar-cs-strategy" name="fahar_cs_strategy" class="widefat" rows="4"><?php echo esc_textarea( $strategy ); ?></textarea>
	</p>
	<p>
		<label><strong><?php esc_html_e( 'گالری نتیجه نهایی', 'fahar-theme-child' ); ?></strong></label><br>
		<input type="hidden" id="fahar-cs-gallery-input" name="fahar_cs_gallery" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
		<span id="fahar-cs-gallery-preview" class="fahar-cs-gallery-preview">
			<?php foreach ( $gallery_ids as $gallery_id ) : ?>
				<span class="fahar-cs-gallery-preview__item" data-attachment-id="<?php echo esc_attr( $gallery_id ); ?>">
					<?php echo wp_get_attachment_image( $gallery_id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup from a verified attachment ID. ?>
					<button type="button" class="button-link fahar-cs-gallery-preview__remove" aria-label="<?php esc_attr_e( 'حذف تصویر', 'fahar-theme-child' ); ?>">&times;</button>
				</span>
			<?php endforeach; ?>
		</span><br>
		<button type="button" class="button" id="fahar-cs-gallery-button"><?php esc_html_e( 'انتخاب تصاویر', 'fahar-theme-child' ); ?></button>
	</p>
	<p>
		<label for="fahar-cs-featured">
			<input type="checkbox" id="fahar-cs-featured" name="fahar_cs_featured" value="1" <?php checked( $featured ); ?>>
			<strong><?php esc_html_e( 'پروژه ویژه (کارت بلندتر در گرید)', 'fahar-theme-child' ); ?></strong>
		</label>
	</p>
	<?php
}

/**
 * Save the case study meta box fields.
 *
 * @param int $post_id Saved post ID.
 * @return void
 */
function fahar_theme_save_case_study_meta_box( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if (
		! isset( $_POST['fahar_case_study_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fahar_case_study_nonce'] ) ), 'fahar_case_study_save' )
	) {
		return;
	}

	if ( ! fahar_theme_is_portfolio_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$meta_keys = fahar_theme_get_case_study_meta_keys();

	$text_fields = array( 'client_name' => 'client_name', 'year' => 'year' );

	foreach ( $text_fields as $post_key => $field ) {
		$value = isset( $_POST[ 'fahar_cs_' . $post_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'fahar_cs_' . $post_key ] ) ) : '';

		if ( 'year' === $field ) {
			$value = preg_match( '/^\d{4}$/', $value ) ? $value : '';
		}

		if ( '' === $value ) {
			delete_post_meta( $post_id, $meta_keys[ $field ] );
		} else {
			update_post_meta( $post_id, $meta_keys[ $field ], $value );
		}
	}

	foreach ( array( 'challenge', 'strategy' ) as $field ) {
		$value = isset( $_POST[ 'fahar_cs_' . $field ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ 'fahar_cs_' . $field ] ) ) : '';

		if ( '' === $value ) {
			delete_post_meta( $post_id, $meta_keys[ $field ] );
		} else {
			update_post_meta( $post_id, $meta_keys[ $field ], $value );
		}
	}

	$gallery_raw = isset( $_POST['fahar_cs_gallery'] ) ? sanitize_text_field( wp_unslash( $_POST['fahar_cs_gallery'] ) ) : '';
	$gallery_ids = array_filter( array_map( 'absint', explode( ',', $gallery_raw ) ) );
	$gallery_ids = array_values( array_filter( $gallery_ids, 'fahar_theme_normalize_image_attachment_id' ) );

	if ( $gallery_ids ) {
		update_post_meta( $post_id, $meta_keys['gallery'], implode( ',', $gallery_ids ) );
	} else {
		delete_post_meta( $post_id, $meta_keys['gallery'] );
	}

	if ( isset( $_POST['fahar_cs_featured'] ) ) {
		update_post_meta( $post_id, $meta_keys['featured'], '1' );
	} else {
		delete_post_meta( $post_id, $meta_keys['featured'] );
	}
}
add_action( 'save_post', 'fahar_theme_save_case_study_meta_box' );

/**
 * Enqueue the media picker script on the portfolio edit screen only.
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function fahar_theme_enqueue_case_study_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || fahar_theme_get_portfolio_post_type() !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script(
		'fahar-theme-case-study-admin',
		fahar_theme_asset_uri( 'assets/js/admin/case-study-meta-box.js' ),
		array( 'jquery' ),
		fahar_theme_asset_version( 'assets/js/admin/case-study-meta-box.js' ),
		true
	);
	wp_enqueue_style(
		'fahar-theme-case-study-admin',
		fahar_theme_asset_uri( 'assets/css/admin/case-study-meta-box.css' ),
		array(),
		fahar_theme_asset_version( 'assets/css/admin/case-study-meta-box.css' )
	);
	wp_localize_script(
		'fahar-theme-case-study-admin',
		'faharCaseStudyMediaL10n',
		array(
			'title'  => __( 'انتخاب تصاویر گالری', 'fahar-theme-child' ),
			'button' => __( 'افزودن به گالری', 'fahar-theme-child' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'fahar_theme_enqueue_case_study_admin_assets' );
