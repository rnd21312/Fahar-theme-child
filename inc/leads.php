<?php
/**
 * Consultation requests: a small form, saved in the dashboard only.
 *
 * `[fahar_lead_form]` prints the form. It posts to admin-post.php, so it
 * works without JavaScript and on cached pages; there is no nonce, because
 * cached pages would serve stale ones, so a hidden honeypot field and a
 * per-visitor hourly limit keep bots out. Each request becomes a private
 * «درخواست مشاوره» entry with the page it was sent from. Nothing is emailed.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the request type: visible in the dashboard, never on the site.
 *
 * @return void
 */
function fahar_theme_register_lead_post_type() {
	register_post_type(
		'fahar_lead',
		array(
			'labels'              => array(
				'name'               => __( 'درخواست‌های مشاوره', 'fahar-theme-child' ),
				'singular_name'      => __( 'درخواست مشاوره', 'fahar-theme-child' ),
				'menu_name'          => __( 'درخواست‌ها', 'fahar-theme-child' ),
				'all_items'          => __( 'همه درخواست‌ها', 'fahar-theme-child' ),
				'edit_item'          => __( 'جزئیات درخواست', 'fahar-theme-child' ),
				'search_items'       => __( 'جستجوی درخواست‌ها', 'fahar-theme-child' ),
				'not_found'          => __( 'درخواستی پیدا نشد.', 'fahar-theme-child' ),
				'not_found_in_trash' => __( 'در زباله‌دان درخواستی نیست.', 'fahar-theme-child' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'show_in_nav_menus'   => false,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-phone',
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
			'rewrite'             => false,
			'query_var'           => false,
		)
	);
}
add_action( 'init', 'fahar_theme_register_lead_post_type' );

/**
 * Field names of the form, also the meta keys of a saved request.
 *
 * @return array<string, string>
 */
function fahar_theme_get_lead_fields() {
	return array(
		'name'    => __( 'نام', 'fahar-theme-child' ),
		'phone'   => __( 'شماره تماس', 'fahar-theme-child' ),
		'message' => __( 'توضیحات', 'fahar-theme-child' ),
	);
}

/**
 * Return the current page URL without the form's own status argument.
 *
 * @return string
 */
function fahar_theme_get_lead_return_url() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated below.
	$url  = remove_query_arg( array( 'fahar_lead', 'fahar_preview' ), home_url( (string) $path ) );

	return wp_validate_redirect( esc_url_raw( $url ), home_url( '/' ) );
}

/**
 * Print the consultation form.
 *
 * @param array<string, string>|string $atts Shortcode attributes: `title`, `text`, `button`.
 * @return string
 */
function fahar_theme_lead_form_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'title'  => '',
			'text'   => '',
			'button' => __( 'ثبت درخواست مشاوره', 'fahar-theme-child' ),
		),
		$atts,
		'fahar_lead_form'
	);

	if ( function_exists( 'fahar_theme_enqueue_style_asset' ) ) {
		fahar_theme_enqueue_style_asset( 'lead-form' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag.
	$status  = isset( $_GET['fahar_lead'] ) ? sanitize_key( wp_unslash( $_GET['fahar_lead'] ) ) : '';
	$contact = function_exists( 'fahar_theme_get_contact_details' ) ? fahar_theme_get_contact_details() : array();
	$uid     = wp_unique_id( 'fahar-lead-' );
	$page_id = (int) get_queried_object_id();
	$notices = array(
		'sent'    => array( 'is-ok', __( 'درخواست شما ثبت شد. کارشناسان ما به زودی با شما تماس می‌گیرند.', 'fahar-theme-child' ) ),
		'phone'   => array( 'is-error', __( 'شماره تماس درست نیست. شماره را با ۰۹ شروع کنید، مثل ۰۹۱۲۱۲۳۴۵۶۷.', 'fahar-theme-child' ) ),
		'limit'   => array( 'is-error', __( 'درخواست‌های زیادی از این دستگاه ارسال شده. یک ساعت دیگر دوباره تلاش کنید یا تماس بگیرید.', 'fahar-theme-child' ) ),
		'error'   => array( 'is-error', __( 'درخواست ثبت نشد. دوباره تلاش کنید یا تماس بگیرید.', 'fahar-theme-child' ) ),
	);

	ob_start();
	?>
	<div class="fahar-lead" id="fahar-lead">
		<?php if ( '' !== $atts['title'] ) : ?>
			<p class="fahar-lead__title"><?php echo esc_html( $atts['title'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $atts['text'] ) : ?>
			<p class="fahar-lead__text"><?php echo esc_html( $atts['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( isset( $notices[ $status ] ) ) : ?>
			<p class="fahar-lead__notice <?php echo esc_attr( $notices[ $status ][0] ); ?>" role="status"><?php echo esc_html( $notices[ $status ][1] ); ?></p>
		<?php endif; ?>
		<?php if ( 'sent' !== $status ) : ?>
			<form class="fahar-lead__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fahar_lead">
				<input type="hidden" name="fahar_return" value="<?php echo esc_attr( fahar_theme_get_lead_return_url() ); ?>">
				<input type="hidden" name="fahar_page" value="<?php echo esc_attr( (string) $page_id ); ?>">
				<div class="fahar-lead__trap" aria-hidden="true">
					<label for="<?php echo esc_attr( $uid ); ?>-website">Website</label>
					<input type="text" id="<?php echo esc_attr( $uid ); ?>-website" name="fahar_website" value="" tabindex="-1" autocomplete="off">
				</div>
				<div class="fahar-lead__row">
					<label class="fahar-lead__field" for="<?php echo esc_attr( $uid ); ?>-name">
						<span class="fahar-lead__label"><?php esc_html_e( 'نام شما', 'fahar-theme-child' ); ?></span>
						<input class="fahar-lead__input" type="text" id="<?php echo esc_attr( $uid ); ?>-name" name="fahar_name" autocomplete="name" maxlength="80">
					</label>
					<label class="fahar-lead__field" for="<?php echo esc_attr( $uid ); ?>-phone">
						<span class="fahar-lead__label"><?php esc_html_e( 'شماره تماس', 'fahar-theme-child' ); ?> <span class="fahar-lead__req" aria-hidden="true">*</span></span>
						<input class="fahar-lead__input" type="tel" id="<?php echo esc_attr( $uid ); ?>-phone" name="fahar_phone" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="09xx xxx xxxx" maxlength="20" required>
					</label>
				</div>
				<label class="fahar-lead__field" for="<?php echo esc_attr( $uid ); ?>-message">
					<span class="fahar-lead__label"><?php esc_html_e( 'درباره پروژه (اختیاری)', 'fahar-theme-child' ); ?></span>
					<textarea class="fahar-lead__input fahar-lead__input--area" id="<?php echo esc_attr( $uid ); ?>-message" name="fahar_message" rows="3" maxlength="1000"></textarea>
				</label>
				<div class="fahar-lead__actions">
					<button class="fahar-lead__submit" type="submit"><?php echo esc_html( $atts['button'] ); ?></button>
					<?php if ( ! empty( $contact['tel'] ) ) : ?>
						<a class="fahar-lead__call" href="<?php echo esc_url( $contact['tel'], array( 'tel' ) ); ?>"><?php esc_html_e( 'یا تماس مستقیم:', 'fahar-theme-child' ); ?> <span dir="ltr"><?php echo esc_html( $contact['display'] ); ?></span></a>
					<?php endif; ?>
				</div>
			</form>
		<?php endif; ?>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'fahar_lead_form', 'fahar_theme_lead_form_shortcode' );

/**
 * Save a submitted request and send the visitor back to the page.
 *
 * @return void
 */
function fahar_theme_handle_lead_submission() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Public form on cached pages; honeypot and rate limit instead.
	$return = isset( $_POST['fahar_return'] ) ? esc_url_raw( wp_unslash( $_POST['fahar_return'] ) ) : '';
	$return = wp_validate_redirect( $return, home_url( '/' ) );
	$back   = static function ( $status ) use ( $return ) {
		wp_safe_redirect( add_query_arg( 'fahar_lead', $status, $return ) . '#fahar-lead', 303 );
		exit;
	};

	// A filled honeypot is a bot: pretend it worked.
	if ( ! empty( $_POST['fahar_website'] ) ) {
		$back( 'sent' );
	}

	$phone = isset( $_POST['fahar_phone'] ) && function_exists( 'fahar_theme_sanitize_phone_number' )
		? fahar_theme_sanitize_phone_number( sanitize_text_field( wp_unslash( $_POST['fahar_phone'] ) ) )
		: '';
	$digits = ltrim( $phone, '+' );

	if ( strlen( $digits ) < 10 || strlen( $digits ) > 14 ) {
		$back( 'phone' );
	}

	$ip_raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key    = 'fahar_lead_rl_' . md5( wp_salt( 'nonce' ) . $ip_raw );
	$count  = (int) get_transient( $key );

	if ( $count >= 5 ) {
		$back( 'limit' );
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$name    = isset( $_POST['fahar_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['fahar_name'] ) ), 0, 80 ) : '';
	$message = isset( $_POST['fahar_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['fahar_message'] ) ), 0, 1000 ) : '';
	$page_id = isset( $_POST['fahar_page'] ) ? absint( $_POST['fahar_page'] ) : 0;
	// phpcs:enable

	$page_title = $page_id && get_post( $page_id ) ? get_the_title( $page_id ) : '';
	$title      = trim( ( '' !== $name ? $name . ' — ' : '' ) . $phone );

	$lead_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'fahar_lead',
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_content' => $message,
				'meta_input'   => array(
					'_fahar_lead_name'       => $name,
					'_fahar_lead_phone'      => $phone,
					'_fahar_lead_page_id'    => $page_id,
					'_fahar_lead_page_title' => $page_title,
					'_fahar_lead_page_url'   => $return,
				),
			)
		),
		true
	);

	$back( is_wp_error( $lead_id ) || ! $lead_id ? 'error' : 'sent' );
}
add_action( 'admin_post_nopriv_fahar_lead', 'fahar_theme_handle_lead_submission' );
add_action( 'admin_post_fahar_lead', 'fahar_theme_handle_lead_submission' );

/**
 * Dashboard list columns: who, how to reach them, from which page.
 *
 * @param array<string, string> $columns Columns.
 * @return array<string, string>
 */
function fahar_theme_lead_columns( $columns ) {
	return array(
		'cb'               => isset( $columns['cb'] ) ? $columns['cb'] : '',
		'title'            => __( 'درخواست', 'fahar-theme-child' ),
		'fahar_lead_phone' => __( 'شماره تماس', 'fahar-theme-child' ),
		'fahar_lead_page'  => __( 'از صفحه', 'fahar-theme-child' ),
		'fahar_lead_text'  => __( 'توضیحات', 'fahar-theme-child' ),
		'date'             => __( 'تاریخ', 'fahar-theme-child' ),
	);
}
add_filter( 'manage_fahar_lead_posts_columns', 'fahar_theme_lead_columns' );

/**
 * Print one dashboard list cell.
 *
 * @param string $column  Column key.
 * @param int    $post_id Request ID.
 * @return void
 */
function fahar_theme_lead_column_content( $column, $post_id ) {
	if ( 'fahar_lead_phone' === $column ) {
		$phone = (string) get_post_meta( $post_id, '_fahar_lead_phone', true );

		if ( '' !== $phone ) {
			printf( '<a href="%s" dir="ltr">%s</a>', esc_url( 'tel:' . $phone, array( 'tel' ) ), esc_html( $phone ) );
		}
	} elseif ( 'fahar_lead_page' === $column ) {
		$url   = (string) get_post_meta( $post_id, '_fahar_lead_page_url', true );
		$title = (string) get_post_meta( $post_id, '_fahar_lead_page_title', true );

		if ( '' !== $url ) {
			printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( '' !== $title ? $title : $url ) );
		}
	} elseif ( 'fahar_lead_text' === $column ) {
		echo esc_html( wp_trim_words( (string) get_post_field( 'post_content', $post_id ), 20 ) );
	}
}
add_action( 'manage_fahar_lead_posts_custom_column', 'fahar_theme_lead_column_content', 10, 2 );

/**
 * Show the full request on its edit screen.
 *
 * @return void
 */
function fahar_theme_lead_meta_box() {
	add_meta_box(
		'fahar-lead-details',
		__( 'جزئیات درخواست', 'fahar-theme-child' ),
		static function ( $post ) {
			$rows = array(
				__( 'نام', 'fahar-theme-child' )        => (string) get_post_meta( $post->ID, '_fahar_lead_name', true ),
				__( 'شماره تماس', 'fahar-theme-child' ) => (string) get_post_meta( $post->ID, '_fahar_lead_phone', true ),
				__( 'از صفحه', 'fahar-theme-child' )    => (string) get_post_meta( $post->ID, '_fahar_lead_page_url', true ),
				__( 'توضیحات', 'fahar-theme-child' )    => (string) $post->post_content,
			);

			echo '<table class="form-table"><tbody>';

			foreach ( $rows as $label => $value ) {
				printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( $value ) ) );
			}

			echo '</tbody></table>';
		},
		'fahar_lead',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_fahar_lead', 'fahar_theme_lead_meta_box' );
