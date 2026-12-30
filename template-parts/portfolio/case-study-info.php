<?php
/**
 * Case study info panel: client, industry, services, year.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_cs_post = isset( $args['post'] ) ? fahar_theme_normalize_portfolio_post( $args['post'] ) : null;

if ( ! $fahar_cs_post instanceof WP_Post ) {
	return;
}

$fahar_cs_client   = fahar_theme_get_case_study_field( $fahar_cs_post, 'client_name' );
$fahar_cs_year     = fahar_theme_get_case_study_field( $fahar_cs_post, 'year' );
$fahar_cs_industry = fahar_theme_get_case_study_terms( $fahar_cs_post, 'industry' );
$fahar_cs_services = fahar_theme_get_case_study_terms( $fahar_cs_post, 'service' );

$fahar_cs_rows = array();

if ( $fahar_cs_client ) {
	$fahar_cs_rows[] = array( 'term' => __( 'کارفرما', 'fahar-theme-child' ), 'value' => $fahar_cs_client );
}

if ( $fahar_cs_industry ) {
	$fahar_cs_rows[] = array(
		'term'  => __( 'صنعت', 'fahar-theme-child' ),
		'value' => implode( '، ', wp_list_pluck( $fahar_cs_industry, 'name' ) ),
	);
}

if ( $fahar_cs_services ) {
	$fahar_cs_rows[] = array(
		'term'  => __( 'خدمات', 'fahar-theme-child' ),
		'value' => implode( '، ', wp_list_pluck( $fahar_cs_services, 'name' ) ),
	);
}

if ( $fahar_cs_year ) {
	$fahar_cs_rows[] = array( 'term' => __( 'سال اجرا', 'fahar-theme-child' ), 'value' => $fahar_cs_year );
}

if ( ! $fahar_cs_rows ) {
	return;
}
?>
<dl class="fahar-case-study-info">
	<?php foreach ( $fahar_cs_rows as $fahar_cs_row ) : ?>
		<div>
			<dt class="fahar-case-study-info__term"><?php echo esc_html( $fahar_cs_row['term'] ); ?></dt>
			<dd class="fahar-case-study-info__value"><?php echo esc_html( $fahar_cs_row['value'] ); ?></dd>

		</div>
	<?php endforeach; ?>
</dl>
<?php
unset( $fahar_cs_post, $fahar_cs_client, $fahar_cs_year, $fahar_cs_industry, $fahar_cs_services, $fahar_cs_rows, $fahar_cs_row );
